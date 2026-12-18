<?php

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Services\CustomerLedgerService;
use Illuminate\Support\Carbon;

function b2User(): User
{
    return User::factory()->create();
}

function b2Customer(array $attrs = []): Customer
{
    return Customer::create(array_merge([
        'customer_name' => 'Muhammad Ramzan',
        'phone' => '0300-1234567',
        'description' => 'Test customer',
        'starting_date' => now()->subDays(200)->toDateString(),
        'opening_balance' => 0,
    ], $attrs));
}

function b2Bill(Customer $customer, float $total, int $daysAgo): Bill
{
    $bill = Bill::create([
        'bill_no' => 'TMP-'.uniqid(),
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_number' => 'LEA-4521',
        'bill_date' => now()->subDays($daysAgo)->toDateString(),
        'total_amount' => $total,
    ]);
    $bill->update(['bill_no' => Bill::formatBillNo($bill->id)]);

    return $bill->fresh();
}

function b2Payment(Customer $customer, float $amount, int $daysAgo, string $method = 'cash'): Payment
{
    $payment = Payment::create([
        'receipt_no' => 'TMP-'.uniqid(),
        'customer_id' => $customer->id,
        'amount' => $amount,
        'payment_date' => now()->subDays($daysAgo)->toDateString(),
        'method' => $method,
    ]);
    $payment->update(['receipt_no' => Payment::formatReceiptNo($payment->id)]);

    return $payment->fresh();
}

function b2Ledger(): CustomerLedgerService
{
    return app(CustomerLedgerService::class);
}

// ------------------------------------------------------------------
// Aging computation
// ------------------------------------------------------------------

test('aging buckets unpaid bills by age and FIFO shrinks the oldest bucket first', function () {
    $customer = b2Customer();
    b2Bill($customer, 10000, 10);   // Current
    b2Bill($customer, 20000, 45);   // 31-60
    b2Bill($customer, 30000, 75);   // 61-90
    b2Bill($customer, 40000, 120);  // Over 90
    b2Payment($customer, 25000, 5); // clears 25,000 of the OLDEST (120-day) bill

    $aging = b2Ledger()->aging($customer);

    expect($aging['current'])->toBe(10000.0)
        ->and($aging['days_31_60'])->toBe(20000.0)
        ->and($aging['days_61_90'])->toBe(30000.0)
        ->and($aging['over_90'])->toBe(15000.0)
        ->and($aging['outstanding'])->toBe(75000.0)
        ->and($aging['advance'])->toBe(0.0)
        ->and($aging['current'] + $aging['days_31_60'] + $aging['days_61_90'] + $aging['over_90'])
        ->toBe($aging['outstanding']);
});

test('bucket boundaries: 30 days is Current, 31-60, 61-90, 91+ is Over 90', function () {
    $customer = b2Customer();
    b2Bill($customer, 1000, 30);
    b2Bill($customer, 2000, 31);
    b2Bill($customer, 3000, 60);
    b2Bill($customer, 4000, 61);
    b2Bill($customer, 5000, 90);
    b2Bill($customer, 6000, 91);

    $aging = b2Ledger()->aging($customer);

    expect($aging['current'])->toBe(1000.0)
        ->and($aging['days_31_60'])->toBe(5000.0)
        ->and($aging['days_61_90'])->toBe(9000.0)
        ->and($aging['over_90'])->toBe(6000.0);
});

test('opening balance ages from starting_date; unknown starting date is Over 90', function () {
    $old = b2Customer(['opening_balance' => 12000, 'starting_date' => now()->subDays(100)->toDateString()]);
    expect(b2Ledger()->aging($old)['over_90'])->toBe(12000.0);

    $recent = b2Customer(['opening_balance' => 12000, 'starting_date' => now()->subDays(5)->toDateString(), 'customer_name' => 'Recent Customer']);
    expect(b2Ledger()->aging($recent)['current'])->toBe(12000.0);

    // In-memory customer without a starting date (column is NOT NULL
    // in the DB, but the service must still age safely).
    $unknown = new Customer(['customer_name' => 'Unknown Start', 'opening_balance' => 7000]);
    $unknown->setRelation('bills', collect());
    $unknown->setRelation('payments', collect());
    expect(b2Ledger()->aging($unknown)['over_90'])->toBe(7000.0);
});

test('advance customer has zero buckets and zero outstanding', function () {
    $customer = b2Customer();
    b2Bill($customer, 5000, 10);
    b2Payment($customer, 8000, 2);

    $aging = b2Ledger()->aging($customer);

    expect($aging['outstanding'])->toBe(0.0)
        ->and($aging['advance'])->toBe(3000.0)
        ->and($aging['current'])->toBe(0.0)
        ->and($aging['days_31_60'])->toBe(0.0)
        ->and($aging['days_61_90'])->toBe(0.0)
        ->and($aging['over_90'])->toBe(0.0);
});

// ------------------------------------------------------------------
// WhatsApp normalization + reminder link
// ------------------------------------------------------------------

test('whatsapp number normalization handles Pakistani formats', function () {
    $cases = [
        '0300-1234567' => '923001234567',
        '03001234567' => '923001234567',
        '+92 300 1234567' => '923001234567',
        '923001234567' => '923001234567',
        '3001234567' => '923001234567',
        '+92-321-9876543' => '923219876543',
    ];

    foreach ($cases as $input => $expected) {
        $customer = new Customer(['customer_name' => 'X', 'phone' => $input]);
        expect($customer->whatsappNumber())->toBe($expected, "input: {$input}");
    }

    expect((new Customer(['phone' => '']))->whatsappNumber())->toBeNull()
        ->and((new Customer(['phone' => null]))->whatsappNumber())->toBeNull()
        ->and((new Customer(['phone' => '12345']))->whatsappNumber())->toBeNull()
        ->and((new Customer(['phone' => '042-35781234']))->whatsappNumber())->toBeNull(); // landline, not a mobile
});

test('whatsapp reminder url carries the normalized number and the amount', function () {
    $customer = b2Customer(['phone' => '0300-1234567']);

    $url = $customer->whatsappReminderUrl(84500.0);

    expect($url)->toStartWith('https://wa.me/923001234567?text=')
        ->and(urldecode($url))->toContain('Muhammad Ramzan')
        ->and(urldecode($url))->toContain('Rs 84,500')
        ->and(urldecode($url))->toContain(\App\Models\CompanySetting::current()->business_name);

    // No link when nothing is owed or no usable number exists.
    expect($customer->whatsappReminderUrl(0))->toBeNull()
        ->and(b2Customer(['phone' => null, 'customer_name' => 'No Phone'])->whatsappReminderUrl(5000))->toBeNull();
});

// ------------------------------------------------------------------
// Report page
// ------------------------------------------------------------------

test('report shows cards, aging buckets, totals that foot, sorted by outstanding desc', function () {
    $user = b2User();

    $ramzan = b2Customer(); // 75,000 outstanding (see aging test data)
    b2Bill($ramzan, 10000, 10);
    b2Bill($ramzan, 20000, 45);
    b2Bill($ramzan, 30000, 75);
    b2Bill($ramzan, 40000, 120);
    b2Payment($ramzan, 25000, 5);

    $haji = b2Customer(['customer_name' => 'Haji Sons', 'phone' => '0321-9876543']);
    b2Bill($haji, 5000, 3);

    $response = $this->actingAs($user)->get(route('reports.outstanding'));

    $response->assertOk()
        ->assertSee('Total Outstanding')
        ->assertSee('Rs 80,000.00')   // 75,000 + 5,000
        ->assertSee('Rs 25,000.00')   // received this month
        ->assertSee('Rs 15,000.00')   // over 90
        ->assertSee('Muhammad Ramzan')
        ->assertSee('Haji Sons')
        ->assertSee('TOTAL');

    $rows = $response->viewData('rows');
    expect($rows->first()['customer']->customer_name)->toBe('Muhammad Ramzan'); // highest first

    $totals = $response->viewData('totals');
    expect($totals['outstanding'])->toBe(80000.0)
        ->and($totals['current'] + $totals['days_31_60'] + $totals['days_61_90'] + $totals['over_90'])
        ->toBe($totals['outstanding']);
});

test('advance and clear customers are hidden by default and shown with the toggle off', function () {
    $user = b2User();

    $due = b2Customer(['customer_name' => 'Due Customer']);
    b2Bill($due, 9000, 4);

    $advance = b2Customer(['customer_name' => 'Advance Customer']);
    b2Bill($advance, 5000, 4);
    b2Payment($advance, 8000, 1);

    $this->actingAs($user)->get(route('reports.outstanding'))
        ->assertOk()
        ->assertSee('Due Customer')
        ->assertDontSee('Advance Customer');

    $this->actingAs($user)->get(route('reports.outstanding', ['with_balance' => 0]))
        ->assertOk()
        ->assertSee('Advance Customer')
        ->assertSee('Advance 3,000.00');
});

test('report search filters by customer name and pagination caps at 15', function () {
    $user = b2User();

    foreach (range(1, 16) as $i) {
        $c = b2Customer(['customer_name' => "Customer {$i}"]);
        b2Bill($c, 1000 + $i, 2);
    }
    $special = b2Customer(['customer_name' => 'Shahbaz Transport']);
    b2Bill($special, 50000, 2);

    $response = $this->actingAs($user)->get(route('reports.outstanding'));
    $rows = $response->viewData('rows');
    expect($rows->total())->toBe(17)
        ->and($rows->count())->toBe(15)
        ->and($rows->first()['customer']->customer_name)->toBe('Shahbaz Transport');

    $this->actingAs($user)->get(route('reports.outstanding', ['search' => 'shahbaz']))
        ->assertOk()
        ->assertSee('Shahbaz Transport')
        ->assertDontSee('Customer 3');
});

test('report whatsapp button: link with phone, disabled hint without phone', function () {
    $user = b2User();

    $withPhone = b2Customer(['customer_name' => 'Phone Customer', 'phone' => '0300-1234567']);
    b2Bill($withPhone, 84500, 6);

    $noPhone = b2Customer(['customer_name' => 'NoPhone Customer', 'phone' => null]);
    b2Bill($noPhone, 12000, 6);

    $response = $this->actingAs($user)->get(route('reports.outstanding'));

    $response->assertOk()
        ->assertSee('https://wa.me/923001234567?text=', false)
        ->assertSee('Rs%2084%2C500', false)
        ->assertSee('title="Add phone number"', false);
});

// ------------------------------------------------------------------
// CSV export + print
// ------------------------------------------------------------------

test('csv export has headers, data rows and a footing totals row', function () {
    $user = b2User();

    $ramzan = b2Customer();
    b2Bill($ramzan, 40000, 120);
    b2Bill($ramzan, 10000, 10);
    b2Payment($ramzan, 25000, 5);

    $response = $this->actingAs($user)->get(route('reports.outstanding.export'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('Content-Disposition', 'attachment; filename=outstanding-report-'.now()->format('Y-m-d').'.csv');

    $csv = $response->streamedContent();
    $lines = array_values(array_filter(explode("\n", trim($csv))));
    $header = str_getcsv($lines[0]);
    $firstRow = str_getcsv($lines[1]);
    $totalRow = str_getcsv(end($lines));

    expect($header)->toBe(['Customer', 'Phone', 'Total Billed', 'Total Received', 'Outstanding', 'Current', '31-60', '61-90', 'Over 90', 'Last Payment'])
        ->and($firstRow[0])->toBe('Muhammad Ramzan')
        ->and($firstRow[1])->toBe('0300-1234567')
        ->and($firstRow[4])->toBe('25000.00')  // outstanding
        ->and($firstRow[5])->toBe('10000.00')  // current bucket
        ->and($firstRow[8])->toBe('15000.00')  // over-90 bucket
        ->and($firstRow[9])->toBe(now()->subDays(5)->toDateString());

    expect($totalRow[0])->toBe('TOTAL')
        ->and($totalRow[2])->toBe('50000.00')  // total billed
        ->and($totalRow[4])->toBe('25000.00')  // outstanding total
        ->and((float) $totalRow[5] + (float) $totalRow[6] + (float) $totalRow[7] + (float) $totalRow[8])
        ->toBe((float) $totalRow[4]); // buckets foot to the outstanding total
});

test('print view shows the report with totals and company heading', function () {
    $user = b2User();
    $customer = b2Customer();
    b2Bill($customer, 60000, 100);

    $this->actingAs($user)->get(route('reports.outstanding.print'))
        ->assertOk()
        ->assertSee('FRONTIER TRADERS')
        ->assertSee('OUTSTANDING REPORT')
        ->assertSee('Muhammad Ramzan')
        ->assertSee('60,000.00')
        ->assertSee('TOTAL');
});

// ------------------------------------------------------------------
// Dashboard cards + guest protection
// ------------------------------------------------------------------

test('dashboard balance cards match the ledger service figures', function () {
    $user = b2User();

    $ramzan = b2Customer();
    b2Bill($ramzan, 40000, 120);
    b2Bill($ramzan, 10000, 10);
    b2Payment($ramzan, 25000, 0); // received today → this month

    $cards = b2Ledger()->portfolioTotals(Customer::with(['bills', 'payments'])->get());

    expect($cards['total_outstanding'])->toBe(25000.0)
        ->and($cards['received_this_month'])->toBe(25000.0)
        ->and($cards['over_90'])->toBe(15000.0)
        ->and($cards['over_90_customers'])->toBe(1);

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('Total Outstanding')
        ->assertSee('Rs 25,000.00')
        ->assertSee('Received This Month')
        ->assertSee('Over 90 Days')
        ->assertSee('Rs 15,000.00')
        ->assertSee('1 customer with 90+ day old balance');
});

test('guests cannot reach the report, export or print', function () {
    $this->get(route('reports.outstanding'))->assertRedirect(route('login'));
    $this->get(route('reports.outstanding.export'))->assertRedirect(route('login'));
    $this->get(route('reports.outstanding.print'))->assertRedirect(route('login'));
});

// ------------------------------------------------------------------
// Customer phone
// ------------------------------------------------------------------

test('phone is saved on customer create and update and shown on detail and ledger', function () {
    $user = b2User();

    $this->actingAs($user)->post(route('customers.store'), [
        'customer_name' => 'Phone Test',
        'phone' => '0300-1234567',
        'starting_date' => now()->subDays(30)->toDateString(),
        'opening_balance' => 0,
    ])->assertRedirect(route('customers.create'));

    $customer = Customer::where('customer_name', 'Phone Test')->firstOrFail();
    expect($customer->phone)->toBe('0300-1234567');

    $this->actingAs($user)->put(route('customers.update', $customer), [
        'customer_name' => 'Phone Test',
        'phone' => '+92 321 9876543',
        'starting_date' => $customer->starting_date,
        'opening_balance' => 0,
    ])->assertRedirect(route('customers.index'));

    expect($customer->fresh()->phone)->toBe('+92 321 9876543');

    b2Bill($customer, 7000, 3);

    $this->actingAs($user)->get(route('customers.show', $customer))
        ->assertOk()
        ->assertSee('+92 321 9876543');

    $this->actingAs($user)->get(route('customers.khata', $customer))
        ->assertOk()
        ->assertSee('+92 321 9876543')
        ->assertSee('https://wa.me/923219876543?text=', false)
        ->assertSee('WhatsApp Reminder');
});

test('ledger whatsapp button is disabled with a hint when the customer has no phone', function () {
    $user = b2User();
    $customer = b2Customer(['phone' => null]);
    b2Bill($customer, 9000, 3);

    $this->actingAs($user)->get(route('customers.khata', $customer))
        ->assertOk()
        ->assertSee('title="Add phone number"', false)
        ->assertDontSee('https://wa.me/', false);
});
