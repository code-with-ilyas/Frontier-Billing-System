<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('user can upload a profile photo and it is stored as a square avatar', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post('/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('photo.png', 600, 400),
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();
    $this->assertNotNull($user->avatar);
    Storage::disk('public')->assertExists($user->avatar);

    $info = getimagesize(Storage::disk('public')->path($user->avatar));
    $this->assertSame(256, $info[0]);
    $this->assertSame(256, $info[1]);
    $this->assertStringContainsString('/storage/'.$user->avatar, $user->avatarUrl());
});

test('profile photo appears on the profile page and in the topbar', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/profile/avatar', [
        'avatar' => UploadedFile::fake()->image('photo.jpg', 300, 300),
    ]);

    $user->refresh();

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee($user->avatarUrl(), false)
        ->assertSee('Profile Photo');

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('user-avatar-img', false);
});

test('replacing the profile photo deletes the old file', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/profile/avatar', [
        'avatar' => UploadedFile::fake()->image('first.png', 300, 300),
    ]);
    $first = $user->refresh()->avatar;

    // Travel a second forward so the timestamped filename differs.
    $this->travel(2)->seconds();

    $this->actingAs($user)->post('/profile/avatar', [
        'avatar' => UploadedFile::fake()->image('second.png', 300, 300),
    ]);

    $second = $user->refresh()->avatar;
    $this->assertNotSame($first, $second);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

test('user can remove the profile photo and falls back to initials', function () {
    Storage::fake('public');
    $user = User::factory()->create(['name' => 'Muhammad Ilyas']);

    $this->actingAs($user)->post('/profile/avatar', [
        'avatar' => UploadedFile::fake()->image('photo.png', 300, 300),
    ]);
    $path = $user->refresh()->avatar;

    $response = $this->actingAs($user)->delete('/profile/avatar');

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNull($user->refresh()->avatar);
    Storage::disk('public')->assertMissing($path);

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('>MI<', false);
});

test('profile photo upload rejects non-images and oversized files', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->post('/profile/avatar', [
            'avatar' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrorsIn('avatar', 'avatar')
        ->assertRedirect('/profile');

    $this->actingAs($user)
        ->from('/profile')
        ->post('/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('big.jpg', 800, 800)->size(3000),
        ])
        ->assertSessionHasErrorsIn('avatar', 'avatar')
        ->assertRedirect('/profile');

    $this->assertNull($user->refresh()->avatar);
});

test('guests cannot upload or remove a profile photo', function () {
    $this->post('/profile/avatar', [
        'avatar' => UploadedFile::fake()->image('photo.png', 100, 100),
    ])->assertRedirect('/login');

    $this->delete('/profile/avatar')->assertRedirect('/login');
});

test('deleting the account also deletes the profile photo file', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    User::factory()->create(); // second admin so the last-admin guard allows deletion

    $this->actingAs($user)->post('/profile/avatar', [
        'avatar' => UploadedFile::fake()->image('photo.png', 300, 300),
    ]);
    $path = $user->refresh()->avatar;

    $this->actingAs($user)->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertNull($user->fresh());
    Storage::disk('public')->assertMissing($path);
});
