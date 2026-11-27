<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/confirm-password');

    $response->assertStatus(200);
});

test('password can be confirmed', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this->actingAs($user)->post('/confirm-password', [
        'password' => 'StrongPassword123',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
});

test('password is not confirmed with invalid password', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this->actingAs($user)->post('/confirm-password', [
        'password' => 'WrongPassword123',
    ]);

    $response->assertSessionHasErrors();
});
