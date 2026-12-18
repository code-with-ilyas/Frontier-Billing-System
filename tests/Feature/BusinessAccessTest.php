<?php

use App\Models\Customer;
use App\Models\User;

// Every business screen requires login. Guests must be redirected to
// the login page and must never be able to read or change business
// data (previously these routes were reachable without any login).

test('guests are redirected to login from business screens', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with([
    '/customers',
    '/products',
    '/sales',
    '/vehicles',
    '/dashboard',
    '/saved-bills',
    '/vehicle-bills',
]);

test('guests cannot delete a customer', function () {
    $customer = Customer::create([
        'customer_name' => 'Al-Madina Store',
        'description' => 'Test customer',
        'starting_date' => '2026-01-01',
    ]);

    $this->delete("/customers/{$customer->id}")
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('customers', ['id' => $customer->id]);
});

test('guests cannot create a customer', function () {
    $this->post('/customers', [
        'customer_name' => 'Intruder Store',
    ])->assertRedirect(route('login'));

    $this->assertDatabaseMissing('customers', ['customer_name' => 'Intruder Store']);
});

test('authenticated users can reach the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk();
});

test('authenticated users can reach business screens', function (string $url) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get($url)
        ->assertOk();
})->with([
    '/customers',
    '/sales',
]);

test('login screen can be rendered', function () {
    $this->get('/login')->assertOk();
});
