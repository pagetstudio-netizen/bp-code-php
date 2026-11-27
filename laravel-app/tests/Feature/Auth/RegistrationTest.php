<?php

use App\Providers\RouteServiceProvider;
use App\Models\BonusLedger;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserLedger;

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

test('new users receive the default signup bonus and it is recorded', function () {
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
        'balance' => 1.3333,
        'register_bonus' => 1.3333,
    ]);

    $user = User::query()->where('phone', '90123456')->firstOrFail();
    expect((float) BonusLedger::query()->where('user_id', $user->id)->value('amount'))->toBe(1.3333)
        ->and(BonusLedger::query()->where('user_id', $user->id)->value('bonus_code'))->toBe('REGISTRATION')
        ->and((float) UserLedger::query()->where('user_id', $user->id)->where('reason', 'registration_bonus')->value('credit'))->toBe(1.3333);
});

test('new users receive the signup bonus configured by the administrator', function () {
    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    $setting->registration_bonus = 2.25;
    $setting->save();

    $this->post('/register', [
        'phone' => '91112223',
        'phone_code' => '+228',
        'ref_by' => 'INVITER001',
        'password' => 'StrongPassword123',
    ])->assertRedirect(RouteServiceProvider::HOME);

    $user = User::query()->where('phone', '91112223')->firstOrFail();
    expect((float) $user->balance)->toBe(2.25)
        ->and((float) $user->register_bonus)->toBe(2.25)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->where('reason', 'registration_bonus')->value('credit'))->toBe(2.25);
});
