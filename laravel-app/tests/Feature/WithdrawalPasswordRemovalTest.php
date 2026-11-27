<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('account, bank and withdrawal pages do not offer a transaction password', function () {
    $user = User::factory()->create([
        'phone_code' => '+228',
        'realname' => 'Client Test',
        'gateway_method' => 'tg_flooz',
        'gateway_address' => '90123456',
    ]);

    $this->actingAs($user)
        ->get(route('profile'))
        ->assertOk()
        ->assertDontSee('Trade Password')
        ->assertDontSee('/setting');

    $this->get(route('user.bank'))
        ->assertOk()
        ->assertDontSee('trade_password')
        ->assertDontSee('Mot de passe de transaction');

    $this->get(route('user.withdraw'))
        ->assertOk()
        ->assertDontSee('trade_password')
        ->assertDontSee('Mot de passe de transaction');

    $this->get(route('setting'))->assertRedirect(route('profile'));

    expect(\Illuminate\Support\Facades\Route::has('user.trade-password.update'))->toBeFalse();
});

test('users can save a withdrawal account without a transaction password', function () {
    $user = User::factory()->create(['phone_code' => '+228']);

    $this->actingAs($user)
        ->post(route('user.bank_setup_confirm'), [
            'realname' => 'Client Test',
            'gateway_method' => 'tg_flooz',
            'gateway_address' => '90123456',
        ])
        ->assertRedirect(route('user.bank'))
        ->assertSessionHas('success', 'Moyen de retrait enregistré.');

    expect($user->fresh()->realname)->toBe('Client Test')
        ->and($user->fresh()->gateway_method)->toBe('tg_flooz')
        ->and($user->fresh()->gateway_address)->toBe('90123456');
});
