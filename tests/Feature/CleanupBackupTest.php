<?php

use App\Models\Customer;
use App\Models\Head;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BackupService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

function cbAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function cbOperator(): User
{
    return User::factory()->create(['role' => 'operator']);
}

function cbCustomer(string $name = 'Backup Customer'): Customer
{
    return Customer::create([
        'customer_name' => $name,
        'description' => 'Cleanup backup test',
        'starting_date' => '2026-11-01',
        'opening_balance' => 0,
        'phone' => '03001234567',
    ]);
}

beforeEach(function () {
    $this->backupDir = storage_path('framework/testing/backups-'.uniqid());
    config(['backup.path' => $this->backupDir]);
    File::ensureDirectoryExists($this->backupDir);

    $this->publicTestFile = storage_path('app/public/avatars/cleanup-backup-test.txt');
    File::ensureDirectoryExists(dirname($this->publicTestFile));
    File::put($this->publicTestFile, 'avatar-bytes');
});

afterEach(function () {
    File::deleteDirectory($this->backupDir);
    File::delete($this->publicTestFile);
});

/*
|--------------------------------------------------------------------------
| Backup creation
|--------------------------------------------------------------------------
*/

test('backup creates a valid zip with database dump, env and public files', function () {
    cbCustomer('Zip Contents Customer');

    $result = app(BackupService::class)->create();

    expect(File::exists($result['path']))->toBeTrue()
        ->and($result['size'])->toBeGreaterThan(0);

    $zip = new ZipArchive;
    expect($zip->open($result['path']))->toBeTrue();

    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }

    expect($names)->toContain('database.sql')
        ->toContain('.env')
        ->toContain('backup-info.json')
        ->toContain('public/avatars/cleanup-backup-test.txt');

    $dump = $zip->getFromName('database.sql');
    expect($dump)->toContain('INSERT INTO `customers`')
        ->toContain('Zip Contents Customer');

    $zip->close();
});

test('backup dump escapes tricky strings and restores them intact', function () {
    $tricky = "O'Brien; DROP TABLE users; -- \"quoted\" \\ backslash\nsecond line";
    cbCustomer($tricky);

    $service = app(BackupService::class);
    $result = $service->create();

    Customer::query()->delete();
    expect(Customer::count())->toBe(0);

    $service->restore($result['filename']);

    expect(Customer::first()->customer_name)->toBe($tricky);
});

test('restore round-trip brings back deleted data and public files', function () {
    $customer = cbCustomer('Round Trip Customer');
    $service = app(BackupService::class);
    $result = $service->create();

    // Simulate data loss
    Customer::query()->delete();
    File::delete($this->publicTestFile);
    expect(Customer::count())->toBe(0)
        ->and(File::exists($this->publicTestFile))->toBeFalse();

    $service->restore($result['filename']);

    expect(Customer::where('customer_name', 'Round Trip Customer')->exists())->toBeTrue()
        ->and(File::exists($this->publicTestFile))->toBeTrue()
        ->and(File::get($this->publicTestFile))->toBe('avatar-bytes');
});

test('restore does not overwrite env unless forced', function () {
    $service = app(BackupService::class);
    $result = $service->create();

    $envBefore = File::get(base_path('.env'));
    File::append(base_path('.env'), "\n# restore-test-marker\n");

    try {
        $service->restore($result['filename'], forceEnv: false);
        expect(File::get(base_path('.env')))->toContain('# restore-test-marker');

        $service->restore($result['filename'], forceEnv: true);
        expect(File::get(base_path('.env')))->toBe($envBefore);
    } finally {
        File::put(base_path('.env'), $envBefore);
    }
});

test('retention keeps only the newest seven backups', function () {
    $service = app(BackupService::class);

    $created = [];
    for ($i = 0; $i < 9; $i++) {
        $created[] = $service->create()['filename'];
    }

    $remaining = array_column($service->list(), 'filename');

    expect($remaining)->toHaveCount(7)
        ->and($remaining)->toContain($created[8])
        ->and($remaining)->not->toContain($created[0])
        ->and($remaining)->not->toContain($created[1]);
});

test('backup:run command creates a backup and prints its name', function () {
    $this->artisan('backup:run')
        ->expectsOutputToContain('Backup created: backup-')
        ->assertSuccessful();

    expect(app(BackupService::class)->list())->toHaveCount(1);
});

test('backup:restore command restores with --force and rejects unknown files', function () {
    cbCustomer('Command Restore Customer');
    $result = app(BackupService::class)->create();

    Customer::query()->delete();

    $this->artisan('backup:restore', ['filename' => $result['filename'], '--force' => true])
        ->assertSuccessful();

    expect(Customer::where('customer_name', 'Command Restore Customer')->exists())->toBeTrue();

    $this->artisan('backup:restore', ['filename' => 'backup-nope.zip', '--force' => true])
        ->assertFailed();
});

/*
|--------------------------------------------------------------------------
| Backups page access + flow
|--------------------------------------------------------------------------
*/

test('admin can view backups page, create, download and delete a backup', function () {
    $admin = cbAdmin();

    $this->actingAs($admin)->get(route('backups.index'))
        ->assertOk()
        ->assertSee('No backups yet')
        ->assertSee('Keep backups private');

    $this->actingAs($admin)->post(route('backups.store'))
        ->assertRedirect(route('backups.index'))
        ->assertSessionHas('success');

    $backups = app(BackupService::class)->list();
    expect($backups)->toHaveCount(1);
    $filename = $backups[0]['filename'];

    $this->actingAs($admin)->get(route('backups.download', $filename))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename='.$filename);

    $this->actingAs($admin)->delete(route('backups.destroy', $filename))
        ->assertRedirect(route('backups.index'));

    expect(app(BackupService::class)->list())->toBeEmpty();
});

test('operator and guest cannot access backups', function () {
    $result = app(BackupService::class)->create();

    $this->actingAs(cbOperator())->get(route('backups.index'))->assertForbidden();
    $this->actingAs(cbOperator())->post(route('backups.store'))->assertForbidden();
    $this->actingAs(cbOperator())->get(route('backups.download', $result['filename']))->assertForbidden();
    $this->actingAs(cbOperator())->delete(route('backups.destroy', $result['filename']))->assertForbidden();

    auth()->logout();
    $this->get(route('backups.index'))->assertRedirect(route('login'));
    $this->get(route('backups.download', $result['filename']))->assertRedirect(route('login'));
});

test('backup download rejects path traversal', function () {
    $this->actingAs(cbAdmin())
        ->get('/backups/..%2F..%2F.env/download')
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| Vehicle delete guard
|--------------------------------------------------------------------------
*/

function cbVehicleWithSale(bool $legacyStringOnly = false): Vehicle
{
    $customer = cbCustomer('Vehicle Owner');
    $vehicle = Vehicle::create([
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_number' => 'LEA-4521',
    ]);
    $head = Head::create(['head_name' => 'Fuel']);
    $product = Product::create([
        'head_id' => $head->id,
        'product_name' => 'Diesel',
        'manufacture' => 'PSO',
        'units' => 100,
        'price' => 300,
    ]);

    Sale::create([
        'entry_date' => '2026-12-18',
        'bill_month' => 'December',
        'bill_year' => 2026,
        'issue_date' => '2026-12-18',
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_id' => $legacyStringOnly ? null : $vehicle->id,
        'vehicle_number' => $vehicle->vehicle_number,
        'head_id' => $head->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'rate' => 300,
    ]);

    return $vehicle;
}

test('vehicle with sales cannot be deleted', function () {
    $vehicle = cbVehicleWithSale();

    $this->actingAs(cbAdmin())
        ->delete(route('vehicles.destroy', $vehicle))
        ->assertRedirect(route('vehicles.index'))
        ->assertSessionHas('error', 'This vehicle has sales and cannot be deleted.');

    expect(Vehicle::find($vehicle->id))->not->toBeNull();
});

test('vehicle referenced only by legacy number snapshot cannot be deleted', function () {
    $vehicle = cbVehicleWithSale(legacyStringOnly: true);

    $this->actingAs(cbAdmin())
        ->delete(route('vehicles.destroy', $vehicle))
        ->assertSessionHas('error');

    expect(Vehicle::find($vehicle->id))->not->toBeNull();
});

test('vehicle without sales can be deleted and its button is enabled', function () {
    $customer = cbCustomer('No Sales Owner');
    $vehicle = Vehicle::create([
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_number' => 'LEA-9999',
    ]);

    $this->actingAs(cbAdmin())->get(route('vehicles.index'))
        ->assertOk()
        ->assertSee('LEA-9999');

    $this->actingAs(cbAdmin())
        ->delete(route('vehicles.destroy', $vehicle))
        ->assertRedirect(route('vehicles.index'))
        ->assertSessionHas('success');

    expect(Vehicle::find($vehicle->id))->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Payments stat cards live refresh
|--------------------------------------------------------------------------
*/

test('payments stat cards live inside the live-results region with filtered totals', function () {
    $admin = cbAdmin();
    $ramzan = cbCustomer('Muhammad Ramzan');
    $shahbaz = cbCustomer('Shahbaz Ahmad');

    Payment::create([
        'receipt_no' => 'RCV-0001', 'customer_id' => $ramzan->id, 'amount' => 30000,
        'payment_date' => '2026-12-18', 'method' => 'cash', 'created_by' => $admin->id,
    ]);
    Payment::create([
        'receipt_no' => 'RCV-0002', 'customer_id' => $shahbaz->id, 'amount' => 12500,
        'payment_date' => '2026-12-18', 'method' => 'bank', 'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->get(route('payments.index', ['search' => 'Ramzan']));
    $response->assertOk();

    $html = $response->getContent();
    $resultsPos = strpos($html, 'id="paymentsResults"');
    $cardsPos = strpos($html, 'Total Received (filtered)');

    // Cards must be inside the swapped region so live filtering refreshes them
    expect($resultsPos)->not->toBeFalse()
        ->and($cardsPos)->toBeGreaterThan($resultsPos)
        ->and($html)->toContain('Rs 30,000.00')
        ->and($html)->not->toContain('Rs 42,500.00');
});

/*
|--------------------------------------------------------------------------
| Dead code removed
|--------------------------------------------------------------------------
*/

test('dead code is gone: no ReportController route, no welcome view, no Homecontroller', function () {
    $actions = collect(Route::getRoutes())->map(fn ($r) => $r->getActionName())->implode(' ');

    expect($actions)->not->toContain('Controllers\\ReportController@')
        ->and($actions)->not->toContain('Homecontroller')
        ->and(class_exists(\App\Http\Controllers\ReportController::class))->toBeFalse()
        ->and(class_exists(\App\Http\Controllers\Homecontroller::class))->toBeFalse()
        ->and(view()->exists('welcome'))->toBeFalse()
        ->and(view()->exists('layouts.app'))->toBeFalse()
        ->and(view()->exists('layouts.navigation'))->toBeFalse();
});
