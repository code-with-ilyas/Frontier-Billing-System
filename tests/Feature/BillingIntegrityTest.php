<?php

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Head;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;

function billingUser(): User
{
    return User::factory()->create();
}

function makeCustomer(string $name = 'Al-Madina Store'): Customer
{
    return Customer::create([
        'customer_name' => $name,
        'description' => 'Test customer',
        'starting_date' => '2026-01-01',
    ]);
}

function makeHeadProduct(string $headName = 'Fuel', string $productName = 'Diesel', float $price = 250): array
{
    $head = Head::create(['head_name' => $headName]);
    $product = Product::create([
        'head_id' => $head->id,
        'product_name' => $productName,
        'manufacture' => 'PSO',
        'units' => 100,
        'price' => $price,
    ]);

    return [$head, $product];
}

function makeVehicle(Customer $customer, string $number = 'LEA-4521'): Vehicle
{
    return Vehicle::create([
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_number' => $number,
    ]);
}

function salePayload(Customer $customer, Head $head, Product $product, ?Vehicle $vehicle = null, array $itemOverrides = [], array $overrides = []): array
{
    $item = array_merge([
        'issue_date' => '18/12/2026',
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_id' => $vehicle?->id,
        'vehicle_number' => $vehicle?->vehicle_number,
        'head_id' => $head->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'rate' => 100,
    ], $itemOverrides);

    return array_merge([
        'form_token' => 'test-token',
        'entry_date' => '18/12/2026',
        'bill_month' => 'December',
        'bill_year' => 2026,
        'sale_items' => [$item],
    ], $overrides);
}

function postSale($test, User $user, array $payload)
{
    return $test->actingAs($user)
        ->withSession(['sale_form_tokens' => ['test-token', 'test-token-2']])
        ->post('/sales', $payload);
}

test('saving a sale creates one bill with a sequential INV number grouping its lines', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();
    $product2 = Product::create([
        'head_id' => $head->id,
        'product_name' => 'Petrol',
        'manufacture' => 'PSO',
        'units' => 50,
        'price' => 260,
    ]);
    $vehicle = makeVehicle($customer);

    $payload = salePayload($customer, $head, $product, $vehicle);
    $payload['sale_items'][] = [
        'issue_date' => '18/12/2026',
        'customer_id' => $customer->id,
        'customer_name' => $customer->customer_name,
        'vehicle_id' => $vehicle->id,
        'vehicle_number' => $vehicle->vehicle_number,
        'head_id' => $head->id,
        'product_id' => $product2->id,
        'quantity' => 3,
        'rate' => 50,
    ];

    $response = postSale($this, $user, $payload);

    $bill = Bill::first();
    $response->assertRedirect(route('bills.show', $bill));

    expect($bill->bill_no)->toBe('INV-0001')
        ->and((float) $bill->total_amount)->toBe(350.0)
        ->and($bill->customer_id)->toBe($customer->id)
        ->and($bill->vehicle_number)->toBe('LEA-4521')
        ->and(Sale::count())->toBe(2)
        ->and(Sale::where('bill_id', $bill->id)->count())->toBe(2)
        ->and(Sale::first()->customer_id)->toBe($customer->id)
        ->and(Sale::first()->vehicle_id)->toBe($vehicle->id);

    // A second bill gets the next sequential number.
    $payload2 = salePayload($customer, $head, $product, $vehicle, [], ['form_token' => 'test-token-2']);
    postSale($this, $user, $payload2)->assertRedirect(route('bills.show', Bill::latest('id')->first()));

    expect(Bill::latest('id')->first()->bill_no)->toBe('INV-0002');
});

test('bill view and saved bills reprint with the same stored bill number', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();

    postSale($this, $user, salePayload($customer, $head, $product));

    $bill = Bill::first();

    $this->actingAs($user)->get(route('bills.show', $bill))
        ->assertOk()
        ->assertSee('INV-0001')
        ->assertSee('Al-Madina Store');

    $this->actingAs($user)->get(route('bills.show', $bill))
        ->assertOk()
        ->assertSee('INV-0001');

    $this->actingAs($user)->get('/saved-bills?search=INV-0001')
        ->assertOk()
        ->assertSee('INV-0001');

    // Monthly customer report shows the stored bill number too.
    $this->actingAs($user)->get('/sales/report?customer_id='.$customer->id)
        ->assertOk()
        ->assertSee('INV-0001');
});

test('a bad date returns a validation error and saves nothing', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();

    $payload = salePayload($customer, $head, $product, null, ['issue_date' => '32/13/2026']);

    postSale($this, $user, $payload)
        ->assertSessionHasErrors('sale_items.0.issue_date');

    expect(Sale::count())->toBe(0)
        ->and(Bill::count())->toBe(0);
});

test('double submitting the same form does not duplicate lines', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();
    $payload = salePayload($customer, $head, $product);

    postSale($this, $user, $payload)->assertRedirect(route('bills.show', Bill::first()));

    // Same payload + same one-time token again (double click / repost).
    $this->actingAs($user)->post('/sales', $payload)
        ->assertRedirect(route('bills.show', Bill::first()));

    expect(Bill::count())->toBe(1)
        ->and(Sale::count())->toBe(1);
});

test('a product from another head is rejected', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();
    [$otherHead] = makeHeadProduct('Lubricants', 'Engine Oil');

    $payload = salePayload($customer, $otherHead, $product);

    postSale($this, $user, $payload)
        ->assertSessionHasErrors('sale_items.0.product_id');

    expect(Sale::count())->toBe(0)
        ->and(Bill::count())->toBe(0);
});

test('a customer without a vehicle can be billed', function () {
    $user = billingUser();
    $customer = makeCustomer('No Vehicle Customer');
    [$head, $product] = makeHeadProduct();

    $this->actingAs($user)->get('/sales/create')
        ->assertOk()
        ->assertSee('No Vehicle Customer');

    postSale($this, $user, salePayload($customer, $head, $product))
        ->assertRedirect(route('bills.show', Bill::first()));

    expect(Bill::first()->vehicle_number)->toBeNull()
        ->and(Sale::first()->customer_id)->toBe($customer->id);
});

test('vehicle bill respects the date range on the server', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $productIn] = makeHeadProduct('Fuel', 'December Diesel');
    $productOut = Product::create([
        'head_id' => $head->id,
        'product_name' => 'November Petrol',
        'manufacture' => 'PSO',
        'units' => 10,
        'price' => 260,
    ]);
    $vehicle = makeVehicle($customer);

    foreach ([[$productIn, '2026-12-10'], [$productOut, '2026-11-05']] as [$product, $date]) {
        $bill = Bill::create([
            'bill_no' => 'TMP-'.uniqid(),
            'customer_id' => $customer->id,
            'customer_name' => $customer->customer_name,
            'vehicle_number' => $vehicle->vehicle_number,
            'bill_date' => $date,
            'total_amount' => 100,
            'created_by' => $user->id,
        ]);
        $bill->update(['bill_no' => Bill::formatBillNo($bill->id)]);

        Sale::create([
            'bill_id' => $bill->id,
            'entry_date' => $date,
            'bill_month' => 'December',
            'bill_year' => '2026',
            'issue_date' => $date,
            'customer_id' => $customer->id,
            'customer_name' => $customer->customer_name,
            'head_id' => $head->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'rate' => 100,
            'vehicle_id' => $vehicle->id,
            'vehicle_number' => $vehicle->vehicle_number,
        ]);
    }

    $this->actingAs($user)
        ->get('/vehicle-bills?vehicle_number=LEA-4521&from_date=2026-12-01&to_date=2026-12-31')
        ->assertOk()
        ->assertSee('December Diesel')
        ->assertDontSee('November Petrol');
});

test('products, heads and customers with sales cannot be deleted', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();
    $vehicle = makeVehicle($customer);

    postSale($this, $user, salePayload($customer, $head, $product, $vehicle));

    $this->actingAs($user)->delete("/products/{$product->id}")
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('products', ['id' => $product->id]);

    $this->actingAs($user)->delete("/heads/{$head->id}")
        ->assertRedirect(route('heads.report'))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('heads', ['id' => $head->id]);

    $this->actingAs($user)->delete("/customers/{$customer->id}")
        ->assertRedirect(route('customers.index'))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('customers', ['id' => $customer->id]);

    // Without sales, deletion still works.
    $freeProduct = Product::create([
        'head_id' => $head->id,
        'product_name' => 'Free Product',
        'manufacture' => 'PSO',
        'units' => 1,
        'price' => 10,
    ]);
    $this->actingAs($user)->delete("/products/{$freeProduct->id}")
        ->assertRedirect(route('products.index'));
    $this->assertDatabaseMissing('products', ['id' => $freeProduct->id]);
});

test('dashboard shows real stats and recent bills', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();

    $payload = salePayload($customer, $head, $product, null, [
        'issue_date' => now()->format('d/m/Y'),
        'quantity' => 4,
        'rate' => 100,
    ], [
        'entry_date' => now()->format('d/m/Y'),
        'bill_month' => now()->format('F'),
        'bill_year' => (int) now()->format('Y'),
    ]);

    postSale($this, $user, $payload);

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee("Today's Sales", false)
        ->assertSee('Rs 400.00')
        ->assertSee("Today's Bills", false)
        ->assertSee('Total Customers')
        ->assertSee("This Month's Sales", false)
        ->assertSee('INV-0001');
});

test('previously broken pages render and head update works', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();
    $vehicle = makeVehicle($customer);

    $this->actingAs($user)->get("/products/{$product->id}")
        ->assertOk()
        ->assertSee('Diesel');

    $this->actingAs($user)->get("/vehicles/{$vehicle->id}")
        ->assertOk()
        ->assertSee('LEA-4521');

    $this->actingAs($user)->get("/heads/{$head->id}/edit")
        ->assertOk()
        ->assertSee('Fuel');

    $this->actingAs($user)->put("/heads/{$head->id}", ['head_name' => 'Fuel Updated'])
        ->assertRedirect(route('heads.report'));
    expect($head->fresh()->head_name)->toBe('Fuel Updated');

    // AJAX partials exist and server-side search finds products by name.
    $productsResponse = $this->actingAs($user)
        ->get('/products?search=Diesel', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertJsonStructure(['table', 'pagination']);
    expect($productsResponse->json('table'))->toContain('Diesel');

    $headsResponse = $this->actingAs($user)
        ->get('/heads/report?search=Diesel', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertJsonStructure(['table', 'pagination']);
    expect($headsResponse->json('table'))->toContain('Diesel');
});

test('lists paginate at 15 per page', function () {
    $user = billingUser();
    [$head] = makeHeadProduct();

    foreach (range(1, 16) as $i) {
        Product::create([
            'head_id' => $head->id,
            'product_name' => "Product {$i}",
            'manufacture' => 'PSO',
            'units' => 1,
            'price' => 10,
        ]);
        makeCustomer("Customer {$i}");
    }

    $products = $this->actingAs($user)->get('/products')->assertOk()->viewData('products');
    expect($products->perPage())->toBe(15)->and($products->count())->toBe(15);

    $customers = $this->actingAs($user)->get('/customers')->assertOk()->viewData('customers');
    expect($customers->perPage())->toBe(15)->and($customers->count())->toBe(15);
});

test('editing a sale line keeps its bill total in sync', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();

    postSale($this, $user, salePayload($customer, $head, $product));
    $sale = Sale::first();

    $this->actingAs($user)->put("/sales/{$sale->id}", [
        'entry_date' => '18/12/2026',
        'bill_month' => 'December',
        'bill_year' => 2026,
        'issue_date' => '18/12/2026',
        'customer_id' => $customer->id,
        'head_id' => $head->id,
        'product_id' => $product->id,
        'quantity' => 3,
        'rate' => 100,
    ])->assertRedirect(route('sales.index'));

    expect((float) Bill::first()->total_amount)->toBe(300.0);
});

test('vehicle creation links the customer by id and legacy names resolve on sale save', function () {
    $user = billingUser();
    $customer = makeCustomer('Legacy Name Store');
    [$head, $product] = makeHeadProduct();

    $this->actingAs($user)->post('/vehicles', [
        'customer_id' => $customer->id,
        'vehicle_number' => 'LEG-777',
    ])->assertRedirect(route('vehicles.create'));

    $vehicle = Vehicle::where('vehicle_number', 'LEG-777')->first();
    expect($vehicle->customer_id)->toBe($customer->id)
        ->and($vehicle->customer_name)->toBe('Legacy Name Store');

    // A sale posted with only the legacy customer name still links by ID.
    $payload = salePayload($customer, $head, $product, null, [
        'customer_id' => null,
        'customer_name' => '  legacy name store ',
    ]);

    postSale($this, $user, $payload)->assertRedirect(route('bills.show', Bill::first()));
    expect(Sale::first()->customer_id)->toBe($customer->id);
});

test('migration backfill links legacy name-only sales and groups them into bills', function () {
    $customer = makeCustomer('Backfill Traders');
    [$head, $product] = makeHeadProduct();

    // Legacy rows as they existed before Phase A2: names only, no
    // customer/vehicle/bill links.
    $vehicleId = \Illuminate\Support\Facades\DB::table('vehicles')->insertGetId([
        'customer_name' => 'backfill traders ',
        'vehicle_number' => 'BKF-100',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ([['quantity' => 2, 'rate' => 100], ['quantity' => 3, 'rate' => 50]] as $line) {
        \Illuminate\Support\Facades\DB::table('sales')->insert([
            'entry_date' => '2026-12-10',
            'bill_month' => 'December',
            'bill_year' => '2026',
            'issue_date' => '2026-12-10',
            'customer_name' => ' Backfill Traders',
            'head_id' => $head->id,
            'product_id' => $product->id,
            'quantity' => $line['quantity'],
            'rate' => $line['rate'],
            'vehicle_number' => 'bkf-100',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // An unmatched legacy sale keeps its snapshot and a null link.
    \Illuminate\Support\Facades\DB::table('sales')->insert([
        'entry_date' => '2026-12-11',
        'bill_month' => 'December',
        'bill_year' => '2026',
        'issue_date' => '2026-12-11',
        'customer_name' => 'Ghost Customer',
        'head_id' => $head->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'rate' => 10,
        'vehicle_number' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_18_000002_create_bills_and_link_sales_vehicles.php');
    $reflection = new ReflectionClass($migration);

    foreach (['backfillCustomerLinks', 'backfillVehicleLinks', 'backfillLegacyBills'] as $method) {
        $backfill = $reflection->getMethod($method);
        $backfill->setAccessible(true);
        $backfill->invoke($migration);
    }

    $linked = Sale::where('customer_name', ' Backfill Traders')->get();
    expect($linked)->toHaveCount(2)
        ->and($linked->every(fn (Sale $sale) => $sale->customer_id === $customer->id))->toBeTrue()
        ->and($linked->every(fn (Sale $sale) => $sale->vehicle_id === $vehicleId))->toBeTrue()
        ->and($linked->pluck('bill_id')->unique())->toHaveCount(1);

    $bill = Bill::find($linked->first()->bill_id);
    expect($bill->bill_no)->toBe('INV-'.str_pad((string) $bill->id, 4, '0', STR_PAD_LEFT))
        ->and((float) $bill->total_amount)->toBe(350.0)
        ->and($bill->customer_id)->toBe($customer->id);

    expect(Vehicle::find($vehicleId)->customer_id)->toBe($customer->id);

    $ghost = Sale::where('customer_name', 'Ghost Customer')->first();
    expect($ghost->customer_id)->toBeNull()
        ->and($ghost->bill_id)->not->toBeNull();
});

test('zero quantity and negative rate are rejected and save nothing', function () {
    $user = billingUser();
    $customer = makeCustomer();
    [$head, $product] = makeHeadProduct();

    postSale($this, $user, salePayload($customer, $head, $product, null, ['quantity' => 0]))
        ->assertSessionHasErrors('sale_items.0.quantity');

    postSale($this, $user, salePayload($customer, $head, $product, null, ['rate' => -5]))
        ->assertSessionHasErrors('sale_items.0.rate');

    expect(Sale::count())->toBe(0)
        ->and(Bill::count())->toBe(0);
});
