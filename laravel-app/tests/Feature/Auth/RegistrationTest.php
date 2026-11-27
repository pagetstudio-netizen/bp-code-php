<?php

use App\Providers\RouteServiceProvider;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertSee('name="ref_by" value=""', false);
});

test('registration link pre-fills only its supplied invitation code', function () {
    $this->get('/register?shareCode=INVITER001')
        ->assertStatus(200)
        ->assertSee('name="ref_by" value="INVITER001"', false);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'phone' => '90123456',
        'phone_code' => '+228',
        'ref_by' => 'INVITER001',
        'password' => 'StrongPassword123',
        'balance' => 500000,
        'type' => 'super_admin',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
    $this->assertDatabaseHas('users', [
        'phone' => '90123456',
        'type' => 'user',
        'balance' => 0,
    ]);
});
