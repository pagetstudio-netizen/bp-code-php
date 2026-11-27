<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Hash;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this->post('/login', [
        'phone_code' => $user->phone_code,
        'phone' => $user->phone,
        'password' => 'StrongPassword123',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $this->post('/login', [
        'phone_code' => $user->phone_code,
        'phone' => $user->phone,
        'password' => 'WrongPassword123',
    ]);

    $this->assertGuest();
});

test('users can log out through the post logout route', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect('/login');
    $this->assertGuest();
});
