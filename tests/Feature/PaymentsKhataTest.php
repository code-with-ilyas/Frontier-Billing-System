<?php

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Services\CustomerLedgerService;

function khataUser(): User
{
    return User::factory()->create();
}

function khataCustomer(float $opening = 0, string $name = 'Muhammad Ramzan'): Customer
{
    return Customer::create([
        'customer_name' => $name,
        'description' => 'Test customer',
        'starting_date' => '2026-11-01',
        'opening_balance' => $opening,
    ]);
}

function khataBill(Customer $customer, float $total, string $date): Bill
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

function khataPayment(Customer $customer, float $amount, string $date, string $method = 'cash'): Payment
{
    $payment = Payment::create([
        'receipt_no' => 'TMP-'.uniqid(),
        'customer_id' => $customer->id,
        'amount' => $amount,
        'payment_date' => $date,
        'method' => $method,
    ]);
    $payment->update(['receipt_no' => Payment::formatReceiptNo($payment->id)]);

    return $payment->fresh();
}

function ledger(): CustomerLedgerService
{
    return app(CustomerLedgerService::class);
}

test('baqaya = opening balance + bills - payments', function () {
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataBill($customer, 71000, '2026-12-03');
    khataPayment($customer, 50000, '2026-11-15');
    khataPayment($customer, 30000, '2026-12-12', 'bank');

    $summary = ledger()->summary($customer);

    expect($summary['total_bills'])->toBe(139500.0)
        ->and($summary['total_payments'])->toBe(80000.0)
        ->and($summary['baqaya'])->toBe(84500.0)
        ->and($summary['advance'])->toBe(0.0)
        ->and($summary['last_payment']->receipt_no)->toBe('RCV-0002');
});

test('FIFO: payment clears opening balance first, then oldest bill', function () {
    $customer = khataCustomer(opening: 25000);
    $bill1 = khataBill($customer, 68500, '2026-11-05');
    $bill2 = khataBill($customer, 71000, '2026-12-03');
    khataPayment($customer, 50000, '2026-11-15');

    $allocations = ledger()->allocations($customer);

    // 50,000 covers opening 25,000 fully + 25,000 of the first bill.
    expect($allocations['opening']['remaining'])->toBe(0.0)
        ->and($allocations['bills'][$bill1->id]['paid'])->toBe(25000.0)
        ->and($allocations['bills'][$bill1->id]['remaining'])->toBe(43500.0)
        ->and($allocations['bills'][$bill1->id]['status'])->toBe('Partial')
        ->and($allocations['bills'][$bill2->id]['paid'])->toBe(0.0)
        ->and($allocations['bills'][$bill2->id]['status'])->toBe('Unpaid')
        ->and($allocations['advance'])->toBe(0.0);
});

test('FIFO: full payment marks oldest bill Paid, next stays Partial', function () {
    $customer = khataCustomer();
    $bill1 = khataBill($customer, 10000, '2026-11-05');
    $bill2 = khataBill($customer, 20000, '2026-12-03');
    khataPayment($customer, 15000, '2026-12-10');

    $allocations = ledger()->allocations($customer);

    expect($allocations['bills'][$bill1->id]['status'])->toBe('Paid')
        ->and($allocations['bills'][$bill2->id]['status'])->toBe('Partial')
        ->and($allocations['bills'][$bill2->id]['remaining'])->toBe(15000.0);
});

test('overpayment becomes advance and the next bill consumes it', function () {
    $customer = khataCustomer();
    khataBill($customer, 10000, '2026-11-05');
    khataPayment($customer, 25000, '2026-11-10');

    $summary = ledger()->summary($customer);
    expect($summary['baqaya'])->toBe(-15000.0)
        ->and($summary['advance'])->toBe(15000.0);

    $bill2 = khataBill($customer, 20000, '2026-12-01');

    $allocations = ledger()->allocations($customer);
    expect($allocations['bills'][$bill2->id]['paid'])->toBe(15000.0)
        ->and($allocations['bills'][$bill2->id]['remaining'])->toBe(5000.0)
        ->and($allocations['advance'])->toBe(0.0)
        ->and(ledger()->baqaya($customer))->toBe(5000.0);
});

test('ledger running balance matches the mockup khata', function () {
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    khataBill($customer, 71000, '2026-12-03');
    khataPayment($customer, 30000, '2026-12-12', 'bank');

    $entries = ledger()->ledger($customer);

    expect(collect($entries)->pluck('balance')->all())
        ->toBe([25000.0, 93500.0, 43500.0, 114500.0, 84500.0])
        ->and($entries[0]['type'])->toBe('opening')
        ->and($entries[2]['type'])->toBe('payment');
});

test('bill print figures match khata (mockup 03 numbers)', function () {
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    $bill2 = khataBill($customer, 71000, '2026-12-03');
    khataPayment($customer, 30000, '2026-12-12', 'bank');

    $figures = ledger()->billPrintFigures($bill2);

    expect($figures['previous_balance'])->toBe(43500.0)
        ->and($figures['bill_total'])->toBe(71000.0)
        ->and($figures['total_payable'])->toBe(114500.0)
        ->and($figures['jama_after'])->toBe(30000.0)
        ->and($figures['remaining_through_bill'])->toBe(84500.0)
        ->and($figures['current_baqaya'])->toBe(84500.0)
        ->and($figures['is_latest_bill'])->toBeTrue()
        // FIFO: the 30,000 went to the older bill, not this one.
        ->and($figures['allocated_to_bill'])->toBe(0.0)
        ->and($figures['bill_status'])->toBe('Unpaid');
});

test('bill print figures for an older bill show remaining-through and current separately', function () {
    $customer = khataCustomer(opening: 25000);
    $bill1 = khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    khataBill($customer, 71000, '2026-12-03');

    $figures = ledger()->billPrintFigures($bill1);

    expect($figures['previous_balance'])->toBe(25000.0)
        ->and($figures['total_payable'])->toBe(93500.0)
        ->and($figures['jama_after'])->toBe(50000.0)
        ->and($figures['remaining_through_bill'])->toBe(43500.0)
        ->and($figures['current_baqaya'])->toBe(114500.0)
        ->and($figures['is_latest_bill'])->toBeFalse()
        ->and($figures['allocated_to_bill'])->toBe(25000.0)
        ->and($figures['bill_status'])->toBe('Partial');
});

test('range figures foot against the ledger', function () {
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    khataBill($customer, 71000, '2026-12-03');
    khataPayment($customer, 30000, '2026-12-12', 'bank');

    $figures = ledger()->rangeFigures($customer, '2026-12-01', '2026-12-31');

    expect($figures['previous_balance'])->toBe(43500.0)
        ->and($figures['period_total'])->toBe(71000.0)
        ->and($figures['total_payable'])->toBe(114500.0)
        ->and($figures['jama_in_range'])->toBe(30000.0)
        ->and($figures['balance_at_end'])->toBe(84500.0)
        ->and($figures['current_baqaya'])->toBe(84500.0);
});

test('payment store assigns sequential RCV receipt numbers and redirects to receipt', function () {
    $user = khataUser();
    $customer = khataCustomer();

    $this->actingAs($user)->post(route('payments.store'), [
        'customer_id' => $customer->id,
        'amount' => 5000,
        'payment_date' => '2026-12-18',
        'method' => 'cash',
        'note' => 'Pehli qist',
    ])->assertRedirect(route('payments.show', 1));

    $this->actingAs($user)->post(route('payments.store'), [
        'customer_id' => $customer->id,
        'amount' => 3000,
        'payment_date' => '2026-12-18',
        'method' => 'bank',
    ])->assertRedirect(route('payments.show', 2));

    expect(Payment::pluck('receipt_no')->all())->toBe(['RCV-0001', 'RCV-0002'])
        ->and(Payment::first()->created_by)->toBe($user->id);
});

test('payment validation rejects zero and negative amounts', function () {
    $user = khataUser();
    $customer = khataCustomer();

    foreach ([0, -500, ''] as $amount) {
        $this->actingAs($user)->post(route('payments.store'), [
            'customer_id' => $customer->id,
            'amount' => $amount,
            'payment_date' => '2026-12-18',
            'method' => 'cash',
        ])->assertSessionHasErrors('amount');
    }

    expect(Payment::count())->toBe(0);
});

test('payment edit and delete recompute the khata', function () {
    $user = khataUser();
    $customer = khataCustomer(opening: 10000);
    khataBill($customer, 20000, '2026-11-05');
    $payment = khataPayment($customer, 12000, '2026-11-10');

    expect(ledger()->baqaya($customer))->toBe(18000.0);

    $this->actingAs($user)->put(route('payments.update', $payment), [
        'customer_id' => $customer->id,
        'amount' => 30000,
        'payment_date' => '2026-11-10',
        'method' => 'cheque',
    ])->assertRedirect(route('payments.show', $payment));

    expect(ledger()->baqaya($customer))->toBe(0.0);

    $this->actingAs($user)->delete(route('payments.destroy', $payment))
        ->assertRedirect(route('customers.khata', $customer));

    expect(Payment::count())->toBe(0)
        ->and(ledger()->baqaya($customer))->toBe(30000.0);
});

test('overpayment through the form becomes advance on the receipt', function () {
    $user = khataUser();
    $customer = khataCustomer();
    khataBill($customer, 10000, '2026-11-05');

    $this->actingAs($user)->post(route('payments.store'), [
        'customer_id' => $customer->id,
        'amount' => 15000,
        'payment_date' => '2026-12-18',
        'method' => 'cash',
    ]);

    $this->actingAs($user)->get(route('payments.show', Payment::first()))
        ->assertOk()
        ->assertSee('Advance')
        ->assertSee('5,000.00');
});

test('khata page shows running balance, statuses and totals', function () {
    $user = khataUser();
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');

    $this->actingAs($user)->get(route('customers.khata', $customer))
        ->assertOk()
        ->assertSee('Muhammad Ramzan — Ledger')
        ->assertSee('INV-0001')
        ->assertSee('RCV-0001')
        ->assertSee('43,500.00')
        ->assertSee('Partial');
});

test('khata date filter keeps true running balances with carry-forward row', function () {
    $user = khataUser();
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    khataBill($customer, 71000, '2026-12-03');

    $this->actingAs($user)->get(route('customers.khata', [$customer, 'from_date' => '2026-12-01', 'to_date' => '2026-12-31']))
        ->assertOk()
        ->assertSee('Previous balance (before filter)')
        ->assertSee('INV-0002')
        ->assertDontSee('RECEIVED')
        ->assertSee('114,500.00');
});

test('bill print shows the baqaya block with khata figures', function () {
    $user = khataUser();
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    $bill2 = khataBill($customer, 71000, '2026-12-03');
    khataPayment($customer, 30000, '2026-12-12', 'bank');

    $this->actingAs($user)->get(route('bills.show', $bill2))
        ->assertOk()
        ->assertSee('BALANCE SUMMARY')
        ->assertSee('Previous Balance')
        ->assertSee('43,500.00')
        ->assertSee('Total Payable')
        ->assertSee('114,500.00')
        ->assertSee('Balance Due')
        ->assertSee('84,500.00');
});

test('monthly customer bill print shows range baqaya block', function () {
    $user = khataUser();
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');
    khataPayment($customer, 50000, '2026-11-15');
    $bill2 = khataBill($customer, 71000, '2026-12-03');
    \App\Models\Sale::create([
        'bill_id' => $bill2->id,
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_number' => 'LEA-4521',
        'entry_date' => '2026-12-03',
        'bill_month' => 'December',
        'bill_year' => '2026',
        'issue_date' => '2026-12-03',
        'quantity' => 1,
        'rate' => 71000,
    ]);
    khataPayment($customer, 30000, '2026-12-12', 'bank');

    $this->actingAs($user)->get(route('sales.report', [
        'customer_id' => $customer->id,
        'from_date' => '2026-12-01',
        'to_date' => '2026-12-31',
    ]))
        ->assertOk()
        ->assertSee('BALANCE SUMMARY')
        ->assertSee('43,500.00')
        ->assertSee('84,500.00');
});

test('customers list shows baqaya, advance and clear states', function () {
    $user = khataUser();
    $due = khataCustomer(opening: 5000, name: 'Due Customer');
    $advance = khataCustomer(name: 'Advance Customer');
    khataPayment($advance, 2000, '2026-12-01');
    khataCustomer(name: 'Clear Customer');

    $this->actingAs($user)->get(route('customers.index'))
        ->assertOk()
        ->assertSee('Rs 5,000.00')
        ->assertSee('Advance Rs 2,000.00')
        ->assertSee('Clear');
});

test('opening balance can be set on customer create and edit', function () {
    $user = khataUser();

    $this->actingAs($user)->post(route('customers.store'), [
        'customer_name' => 'Purana Customer',
        'starting_date' => '2026-01-01',
        'opening_balance' => 7500,
    ])->assertRedirect(route('customers.create'));

    $customer = Customer::where('customer_name', 'Purana Customer')->first();
    expect((float) $customer->opening_balance)->toBe(7500.0)
        ->and(ledger()->baqaya($customer))->toBe(7500.0);

    $this->actingAs($user)->put(route('customers.update', $customer), [
        'customer_name' => 'Purana Customer',
        'starting_date' => '2026-01-01',
        'opening_balance' => 0,
    ])->assertRedirect(route('customers.index'));

    expect(ledger()->baqaya($customer->fresh()))->toBe(0.0);
});

test('customer with payments cannot be deleted', function () {
    $user = khataUser();
    $customer = khataCustomer();
    khataPayment($customer, 1000, '2026-12-01');

    $this->actingAs($user)->delete(route('customers.destroy', $customer))
        ->assertRedirect(route('customers.index'))
        ->assertSessionHas('error');

    expect(Customer::count())->toBe(1);
});

test('payments list searches and totals', function () {
    $user = khataUser();
    $customer = khataCustomer();
    khataPayment($customer, 5000, '2026-12-01');
    khataPayment($customer, 3000, '2026-12-05', 'bank');

    $this->actingAs($user)->get(route('payments.index'))
        ->assertOk()
        ->assertSee('RCV-0001')
        ->assertSee('RCV-0002')
        ->assertSee('8,000.00');

    $this->actingAs($user)->get(route('payments.index', ['search' => 'RCV-0002']))
        ->assertOk()
        ->assertSee('RCV-0002')
        ->assertDontSee('RCV-0001');
});

test('guests cannot access payments or khata', function () {
    $customer = khataCustomer();
    $payment = khataPayment($customer, 1000, '2026-12-01');

    $this->get(route('payments.index'))->assertRedirect(route('login'));
    $this->get(route('payments.create'))->assertRedirect(route('login'));
    $this->get(route('payments.show', $payment))->assertRedirect(route('login'));
    $this->get(route('payments.edit', $payment))->assertRedirect(route('login'));
    $this->get(route('customers.khata', $customer))->assertRedirect(route('login'));
    $this->get(route('customers.khata.print', $customer))->assertRedirect(route('login'));
    $this->post(route('payments.store'), [
        'customer_id' => $customer->id,
        'amount' => 100,
        'payment_date' => '2026-12-18',
        'method' => 'cash',
    ])->assertRedirect(route('login'));

    expect(Payment::count())->toBe(1);
});

test('khata print renders a clean statement', function () {
    $user = khataUser();
    $customer = khataCustomer(opening: 25000);
    khataBill($customer, 68500, '2026-11-05');

    $this->actingAs($user)->get(route('customers.khata.print', $customer))
        ->assertOk()
        ->assertSee('FRONTIER TRADERS')
        ->assertSee('CUSTOMER LEDGER')
        ->assertSee('93,500.00');
});
