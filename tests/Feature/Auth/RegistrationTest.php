<?php

// Public registration is closed: accounts are created by the admin
// seeder only, so the register routes must not exist.

test('registration screen is not available', function () {
    $response = $this->get('/register');

    $response->assertNotFound();
});

test('guests cannot register an account', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertNotFound();
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
