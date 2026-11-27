<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('home deposit and withdrawal buttons do not repeat the account balance', function () {
    $user = User::factory()->create(['balance' => 123.45]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('href="/user/recharge"', false)
        ->assertSee('href="/withdraw"', false)
        ->assertSee('Recharge')
        ->assertSee('Fund your account')
        ->assertSee('Withdrawal')
        ->assertSee('Request a payout')
        ->assertDontSee(price((float) $user->balance));
});
