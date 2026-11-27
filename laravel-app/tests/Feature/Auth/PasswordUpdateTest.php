<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'StrongPassword123',
            'password' => 'AnotherStrongPassword456',
            'password_confirmation' => 'AnotherStrongPassword456',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertTrue(Hash::check('AnotherStrongPassword456', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'AnotherStrongPassword456',
            'password_confirmation' => 'AnotherStrongPassword456',
        ]);

    $response
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/profile');
});
