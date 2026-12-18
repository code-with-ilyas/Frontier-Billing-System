<?php

use App\Models\Bill;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Head;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;

function pcAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function pcOperator(): User
{
    return User::factory()->create(['role' => 'operator']);
}

function pcCustomer(string $name = 'Muhammad Ramzan', array $extra = []): Customer
{
    return Customer::create(array_merge([
        'customer_name' => $name,
        'description' => 'Test customer',
        'starting_date' => '2026-11-01',
        'opening_balance' => 0,
        'phone' => '03001234567',
    ], $extra));
}

function pcHeadProduct(): array
{
    $head = Head::create(['head_name' => 'Fuel']);
    $product = Product::create([
        'head_id' => $head->id,
        'product_name' => 'Diesel',
        'manufacture' => 'PSO',
        'units' => 100,
        'price' => 300,
    ]);

    return [$head, $product];
}

function pcSalePayload(Customer $customer, Head $head, Product $product, array $itemOverrides = []): array
{
    return [
        'form_token' => 'pc-token',
        'entry_date' => '18/12/2026',
        'bill_month' => 'December',
        'bill_year' => 2026,
        'sale_items' => [array_merge([
            'issue_date' => '18/12/2026',
            'customer_id' => $customer->id,
            'customer_name' => $customer->customer_name,
            'head_id' => $head->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'rate' => 300,
        ], $itemOverrides)],
    ];
}

function pcPostSale($test, User $user, array $payload)
{
    return $test->actingAs($user)
        ->withSession(['sale_form_tokens' => ['pc-token', 'pc-token-2']])
        ->post('/sales', $payload);
}

function pcBill(Customer $customer, float $total, string $date): Bill
{
    $bill = Bill::create([
        'bill_no' => 'TMP-'.uniqid(),
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_number' => 'LEA-4521',
        'bill_date' => $date,
        'total_amount' => $total,
    ]);
    $bill->update(['bill_no' => Bill::formatBillNo($bill->id)]);

    return $bill->fresh();
}

function pcPayment(Customer $customer, float $amount, string $date): Payment
{
    $payment = Payment::create([
        'receipt_no' => 'TMP-'.uniqid(),
        'customer_id' => $customer->id,
        'amount' => $amount,
        'payment_date' => $date,
        'method' => 'cash',
    ]);
    $payment->update(['receipt_no' => Payment::formatReceiptNo($payment->id)]);

    return $payment->fresh();
}

/*
|--------------------------------------------------------------------------
| Part 1 — Roles
|--------------------------------------------------------------------------
*/

test('operator can create a sale and receive a payment', function () {
    $operator = pcOperator();
    $customer = pcCustomer();
    [$head, $product] = pcHeadProduct();

    pcPostSale($this, $operator, pcSalePayload($customer, $head, $product))
        ->assertRedirect();

    expect(Bill::count())->toBe(1)
        ->and(Sale::count())->toBe(1);

    $this->actingAs($operator)->post('/payments', [
        'customer_id' => $customer->id,
        'amount' => 500,
        'payment_date' => '2026-12-18',
        'method' => 'cash',
    ])->assertRedirect();

    expect(Payment::count())->toBe(1);
});

test('operator can create customers and vehicles but cannot set opening balance', function () {
    $operator = pcOperator();

    $this->actingAs($operator)->post('/customers', [
        'customer_name' => 'Operator Customer',
        'description' => 'Added by operator',
        'starting_date' => '2026-12-01',
        'opening_balance' => 99999,
    ])->assertRedirect();

    $customer = Customer::where('customer_name', 'Operator Customer')->firstOrFail();
    expect((float) $customer->opening_balance)->toBe(0.0);

    $this->actingAs($operator)->post('/vehicles', [
        'customer_id' => $customer->id,
        'vehicle_number' => 'LEA-9999',
    ])->assertRedirect();

    expect(Vehicle::where('vehicle_number', 'LEA-9999')->exists())->toBeTrue();
});

test('operator is blocked with 403 from deletes and master-data edits', function () {
    $operator = pcOperator();
    $customer = pcCustomer();
    [$head, $product] = pcHeadProduct();
    $vehicle = Vehicle::create(['customer_id' => $customer->id, 'customer_name' => $customer->customer_name, 'vehicle_number' => 'LEA-1111']);
    pcPostSale($this, $operator, pcSalePayload($customer, $head, $product));
    $sale = Sale::firstOrFail();
    $payment = pcPayment($customer, 100, '2026-12-18');

    $this->actingAs($operator)->delete("/customers/{$customer->id}")->assertForbidden();
    $this->actingAs($operator)->get("/customers/{$customer->id}/edit")->assertForbidden();
    $this->actingAs($operator)->delete("/products/{$product->id}")->assertForbidden();
    $this->actingAs($operator)->post('/products', ['head_id' => $head->id, 'product_name' => 'X', 'manufacture' => 'Y', 'units' => 1, 'price' => 1])->assertForbidden();
    $this->actingAs($operator)->delete("/heads/{$head->id}")->assertForbidden();
    $this->actingAs($operator)->post('/heads/store', ['head_name' => 'New Head'])->assertForbidden();
    $this->actingAs($operator)->delete("/vehicles/{$vehicle->id}")->assertForbidden();
    $this->actingAs($operator)->delete("/sales/{$sale->id}")->assertForbidden();
    $this->actingAs($operator)->get("/payments/{$payment->id}/edit")->assertForbidden();
    $this->actingAs($operator)->delete("/payments/{$payment->id}")->assertForbidden();
    $this->actingAs($operator)->get('/settings')->assertForbidden();
    $this->actingAs($operator)->get('/users')->assertForbidden();

    expect(Customer::count())->toBe(1)
        ->and(Product::count())->toBe(1)
        ->and(Sale::count())->toBe(1)
        ->and(Payment::count())->toBe(1);
});

test('admin keeps full access including settings and user management', function () {
    $admin = pcAdmin();

    $this->actingAs($admin)->get('/settings')->assertOk();
    $this->actingAs($admin)->get('/users')->assertOk();

    $this->actingAs($admin)->post('/users', [
        'name' => 'Counter Staff',
        'email' => 'staff@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'operator',
    ])->assertRedirect(route('users.index'));

    expect(User::where('email', 'staff@example.com')->first()->role)->toBe('operator');
});

test('the last admin cannot be deleted or demoted, and self-delete is blocked', function () {
    $admin = pcAdmin();
    $operator = pcOperator();

    // Self-delete blocked
    $this->actingAs($admin)->delete("/users/{$admin->id}")->assertRedirect();
    expect(User::find($admin->id))->not->toBeNull();

    // Demote last admin blocked
    $this->actingAs($admin)->put("/users/{$admin->id}", [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => 'operator',
    ])->assertRedirect();
    expect($admin->fresh()->role)->toBe('admin');

    // With a second admin, demotion works
    $admin2 = pcAdmin();
    $this->actingAs($admin)->put("/users/{$admin2->id}", [
        'name' => $admin2->name,
        'email' => $admin2->email,
        'role' => 'operator',
    ])->assertRedirect(route('users.index'));
    expect($admin2->fresh()->role)->toBe('operator');

    // Deleting a normal user works
    $this->actingAs($admin)->delete("/users/{$operator->id}")->assertRedirect(route('users.index'));
    expect(User::find($operator->id))->toBeNull();
});

test('operator list pages hide delete buttons while admin sees them', function () {
    $admin = pcAdmin();
    $operator = pcOperator();
    $customer = pcCustomer();
    $payment = pcPayment($customer, 100, '2026-12-18');

    $this->actingAs($operator)->get('/customers')->assertOk()
        ->assertDontSee('action="'.route('customers.destroy', $customer->id).'"', false);
    $this->actingAs($admin)->get('/customers')->assertOk()
        ->assertSee('action="'.route('customers.destroy', $customer->id).'"', false);

    $this->actingAs($operator)->get('/payments')->assertOk()
        ->assertDontSee('action="'.route('payments.destroy', $payment->id).'"', false);
    $this->actingAs($operator)->get('/products')->assertOk()->assertDontSee('Add Product');
});

/*
|--------------------------------------------------------------------------
| Part 2 — Company Settings
|--------------------------------------------------------------------------
*/

test('changing the business name reflects on the bill print and WhatsApp reminder', function () {
    $admin = pcAdmin();
    $customer = pcCustomer();
    $bill = pcBill($customer, 1000, '2026-12-01');

    $this->actingAs($admin)->put('/settings', [
        'business_name' => 'AL-NOOR PETROLEUM',
        'address' => 'Main GT Road, Lahore',
        'phone' => '0300-1112223',
        'email' => 'info@alnoor.example',
        'bill_footer' => 'JazakAllah for your business',
    ])->assertRedirect(route('settings.edit'));

    $this->actingAs($admin)->get("/bills/{$bill->id}")
        ->assertOk()
        ->assertSee('AL-NOOR PETROLEUM')
        ->assertSee('Main GT Road, Lahore')
        ->assertSee('JazakAllah for your business');

    expect(urldecode($customer->whatsappReminderUrl(1000.0)))->toContain('AL-NOOR PETROLEUM');
    expect(CompanySetting::current()->business_name)->toBe('AL-NOOR PETROLEUM');
});

/*
|--------------------------------------------------------------------------
| Part 3 — CSV export
|--------------------------------------------------------------------------
*/

test('sales report CSV carries headers, filtered rows and a total', function () {
    $admin = pcAdmin();
    $customer = pcCustomer();
    $other = pcCustomer('Other Customer');
    [$head, $product] = pcHeadProduct();
    pcPostSale($this, $admin, pcSalePayload($customer, $head, $product));
    pcPostSale($this, $admin, pcSalePayload($other, $head, $product, ['quantity' => 1]));

    $response = $this->actingAs($admin)->get('/sales/report/export?customer_id='.$customer->id);
    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Date,"Bill No",Customer,Vehicle,Head,Product,Qty,Rate,Amount')
        ->and($csv)->toContain('Muhammad Ramzan')
        ->and($csv)->not->toContain('Other Customer')
        ->and($csv)->toContain('TOTAL')
        ->and($csv)->toContain('600.00');
});

test('saved bills CSV carries FIFO status and total, and guests are blocked', function () {
    $admin = pcAdmin();
    $customer = pcCustomer();
    $paid = pcBill($customer, 1000, '2026-12-01');
    $partial = pcBill($customer, 2000, '2026-12-02');
    $unpaid = pcBill($customer, 500, '2026-12-03');
    pcPayment($customer, 1500, '2026-12-10');

    $this->get('/saved-bills/export')->assertRedirect('/login');

    $response = $this->actingAs($admin)->get('/saved-bills/export');
    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('"Bill No",Date,Customer,Vehicle,Total,Status')
        ->and($csv)->toContain($paid->bill_no.',2026-12-01')
        ->and($csv)->toContain('Paid')
        ->and($csv)->toContain('Partial')
        ->and($csv)->toContain('Unpaid')
        ->and($csv)->toContain('3500.00');
});

/*
|--------------------------------------------------------------------------
| Part 4 — Print auto-close
|--------------------------------------------------------------------------
*/

test('print views carry the auto-close script and fallback bar', function () {
    $admin = pcAdmin();
    $customer = pcCustomer();
    $bill = pcBill($customer, 1000, '2026-12-01');
    $payment = pcPayment($customer, 400, '2026-12-05');

    foreach ([
        "/bills/{$bill->id}?print=1",
        "/payments/{$payment->id}?print=1",
        "/customers/{$customer->id}/khata/print",
        '/reports/outstanding/print',
        '/sales/report?customer_id='.$customer->id.'&print=1',
        '/vehicle-bills?vehicle_number=LEA-4521&print=1',
    ] as $url) {
        $this->actingAs($admin)->get($url)
            ->assertOk()
            ->assertSee('afterprint', false)
            ->assertSee('Printing finished', false)
            ->assertSee('print-fallback-bar', false);
    }
});

test('print buttons open in a new tab', function () {
    $admin = pcAdmin();
    $customer = pcCustomer();
    $bill = pcBill($customer, 1000, '2026-12-01');
    $payment = pcPayment($customer, 400, '2026-12-05');

    $this->actingAs($admin)->get("/bills/{$bill->id}")
        ->assertSee('?print=1', false)
        ->assertSee('target="_blank"', false);

    $this->actingAs($admin)->get("/payments/{$payment->id}")
        ->assertSee('?print=1', false)
        ->assertSee('target="_blank"', false);

    $this->actingAs($admin)->get('/saved-bills')
        ->assertSee('target="_blank"', false);
});

/*
|--------------------------------------------------------------------------
| Part 5 — Topbar dropdown + sidebar
|--------------------------------------------------------------------------
*/

test('sidebar has no Account group and the dropdown starts with Home', function () {
    $admin = pcAdmin();

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('<span class="nav-label">Account</span>', false)
        ->assertSee('<i class="fas fa-house"></i> Home', false)
        ->assertSee('Company Settings')
        ->assertSee('Manage Users');

    $operator = pcOperator();
    $this->actingAs($operator)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Company Settings')
        ->assertDontSee('Manage Users');
});

/*
|--------------------------------------------------------------------------
| Part 6 — Live search
|--------------------------------------------------------------------------
*/

test('live search endpoints return filtered results without filter buttons', function () {
    $admin = pcAdmin();
    pcCustomer('Zafar Iqbal');
    pcCustomer('Bilal Ahmed');

    // Customers AJAX search
    $this->actingAs($admin)->get('/customers?search=Zafar', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertSee('Zafar Iqbal')
        ->assertDontSee('Bilal Ahmed');

    // Payments date filter returns only in-range receipts
    $customer = Customer::where('customer_name', 'Zafar Iqbal')->firstOrFail();
    $inRange = pcPayment($customer, 111, '2026-12-10');
    $outRange = pcPayment($customer, 222, '2026-11-10');

    $this->actingAs($admin)->get('/payments?from_date=2026-12-01&to_date=2026-12-31')
        ->assertOk()
        ->assertSee($inRange->receipt_no)
        ->assertDontSee($outRange->receipt_no);

    // No Filter/Apply submit buttons on key pages
    foreach (['/payments', '/saved-bills', '/reports/outstanding', '/sales/report', '/vehicle-bills', "/customers/{$customer->id}/khata"] as $url) {
        $this->actingAs($admin)->get($url)
            ->assertOk()
            ->assertDontSee('Apply Date Filter')
            ->assertDontSee('>Filter<', false)
            ->assertDontSee('>Apply<', false);
    }
});
