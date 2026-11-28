<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('personal details show the signed-in user phone and make email optional', function () {
    $user = User::factory()->create([
        'phone_code' => '+228',
        'phone' => '90123456',
        'email' => 'account@example.invalid',
    ]);

    $this->actingAs($user)
        ->get(route('user.personal-details'))
        ->assertOk()
        ->assertSee('+228 90123456')
        ->assertDontSee('9078333621')
        ->assertSee('/public/site/img/user/profile-avatar.png', false)
        ->assertSee('E-mail (facultatif)')
        ->assertSee('type="email" name="email"', false)
        ->assertDontSee('lay-verify="required"', false);
});

test('saving personal details without email succeeds and does not change the phone', function () {
    $user = User::factory()->create([
        'phone_code' => '+228',
        'phone' => '90123456',
        'email' => 'generated@users.invalid',
    ]);

    $this->actingAs($user)
        ->post(route('user.personal-details-submit'), [
            'phone' => '99999999',
            'email' => '',
        ])
        ->assertRedirect(route('user.personal-details'))
        ->assertSessionHas('success');

    expect($user->fresh()->phone)->toBe('90123456')
        ->and($user->fresh()->email)->toBe('generated@users.invalid');
});

test('a user can add a unique email from personal details', function () {
    $user = User::factory()->create([
        'email' => 'generated@users.invalid',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->post(route('user.personal-details-submit'), [
            'email' => ' New.Address@Example.com ',
        ])
        ->assertRedirect(route('user.personal-details'))
        ->assertSessionHas('success');

    expect($user->fresh()->email)->toBe('new.address@example.com')
        ->and($user->fresh()->email_verified_at)->toBeNull();
});

test('personal details reject an invalid or already-used email', function () {
    $user = User::factory()->create(['email' => 'generated@users.invalid']);
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($user)
        ->post(route('user.personal-details-submit'), ['email' => 'not-an-email'])
        ->assertSessionHasErrors('email');

    $this->actingAs($user)
        ->post(route('user.personal-details-submit'), ['email' => 'taken@example.com'])
        ->assertSessionHasErrors('email');
});
