<?php

use App\Providers\RouteServiceProvider;
use App\Models\BonusLedger;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserLedger;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertSee('name="ref_by" value=""', false)
        ->assertSee('name="password" value="" minlength="6"', false);
});

test('registration accepts a six-character password', function () {
    $this->post('/register', [
        'phone' => '90123456',
        'phone_code' => '+228',
        'password' => 'abc123',
    ])->assertRedirect(RouteServiceProvider::HOME);

    $this->assertAuthenticated();
});

test('registration rejects passwords shorter than six characters', function () {
    $this->from('/register')->post('/register', [
        'phone' => '90123456',
        'phone_code' => '+228',
        'password' => 'abc12',
    ])->assertRedirect('/register')->assertSessionHasErrors(['password']);

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['phone' => '90123456']);
});

test('registration link pre-fills only its supplied invitation code', function () {
    User::factory()->create(['ref_id' => 'INVITER001']);

    $this->get('/register?shareCode=INVITER001')
        ->assertStatus(200)
        ->assertSee('name="ref_by" value="INVITER001"', false);
});

test('registration refuses text in phone numbers', function (string $phone) {
    $this->from('/register')->post('/register', [
        'phone_code' => '+237',
        'phone' => $phone,
        'password' => 'abc123',
    ])->assertRedirect('/register')->assertSessionHasErrors('phone');
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['phone' => $phone]);
})->with(['abcdefghi', '68712text', '6.87123456e8', '+237687123456']);

test('new users receive the FCFA signup bonus and it is recorded', function () {
    User::factory()->create(['ref_id' => 'INVITER001']);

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
        'balance' => 800,
        'register_bonus' => 800,
    ]);

    $user = User::query()->where('phone', '90123456')->firstOrFail();
    expect($user->ref_by)->toBe('INVITER001')
        ->and((float) BonusLedger::query()->where('user_id', $user->id)->value('amount'))->toBe(800.0)
        ->and(BonusLedger::query()->where('user_id', $user->id)->value('bonus_code'))->toBe('REGISTRATION')
        ->and((float) UserLedger::query()->where('user_id', $user->id)->where('reason', 'registration_bonus')->value('credit'))->toBe(800.0);
});

test('new users receive the signup bonus configured by the administrator', function () {
    User::factory()->create(['ref_id' => 'INVITER001']);

    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    $setting->registration_bonus = 2250;
    $setting->save();

    $this->post('/register', [
        'phone' => '91112223',
        'phone_code' => '+228',
        'ref_by' => 'INVITER001',
        'password' => 'StrongPassword123',
    ])->assertRedirect(RouteServiceProvider::HOME);

    $user = User::query()->where('phone', '91112223')->firstOrFail();
    expect((float) $user->balance)->toBe(2250.0)
        ->and((float) $user->register_bonus)->toBe(2250.0)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->where('reason', 'registration_bonus')->value('credit'))->toBe(2250.0);
});

test('registration succeeds without an invitation code', function () {
    $response = $this->post('/register', [
        'phone' => '92223334',
        'phone_code' => '+228',
        'password' => 'StrongPassword123',
    ]);

    $response->assertRedirect(RouteServiceProvider::HOME);
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'phone' => '92223334',
        'ref_by' => '',
        'type' => 'user',
    ]);
});

test('registration rejects an invitation code that does not belong to a user', function () {
    $response = $this->from('/register')->post('/register', [
        'phone' => '93334445',
        'phone_code' => '+228',
        'ref_by' => 'NOTAREALCODE',
        'password' => 'StrongPassword123',
    ]);

    $response->assertRedirect('/register')
        ->assertSessionHasErrors(['ref_by']);
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['phone' => '93334445']);
});

test('registration accepts documented local phone formats', function (string $phoneCode, string $phone) {
    $this->post('/register', [
        'phone' => $phone,
        'phone_code' => $phoneCode,
        'password' => 'StrongPassword123',
    ])->assertRedirect(RouteServiceProvider::HOME);

    $this->assertAuthenticated();
})->with([
    'Togo' => ['+228', '90123456'],
    'Bénin' => ['+229', '0198765432'],
    'Côte d’Ivoire' => ['+225', '0701234567'],
    'Cameroun with nine digits' => ['+237', '612345678'],
    'Cameroun with ten digits' => ['+237', '0671234567'],
]);

test('registration refuses phone numbers outside the selected country format without naming a provider', function (
    string $phoneCode,
    string $phone,
    string $expectedMessage
) {
    $this->from('/register')->post('/register', [
        'phone' => $phone,
        'phone_code' => $phoneCode,
        'password' => 'StrongPassword123',
    ])->assertRedirect('/register')->assertSessionHasErrors(['phone']);

    $this->assertGuest();
    $this->get('/register')
        ->assertOk()
        ->assertSee($expectedMessage)
        ->assertDontSee('PPayPros');
})->with([
    'Togo number too short' => [
        '+228',
        '9012345',
        'Le numéro du Togo doit contenir exactement 8 chiffres.',
    ],
    'Bénin number with wrong prefix' => [
        '+229',
        '0212345678',
        'Le numéro du Bénin doit contenir 10 chiffres et commencer par 01.',
    ],
    'Côte d’Ivoire number without leading zero' => [
        '+225',
        '1234567890',
        'Le numéro de Côte d’Ivoire doit contenir 10 chiffres et commencer par 0.',
    ],
    'Cameroun nine digits with leading zero' => [
        '+237',
        '012345678',
        'Le numéro du Cameroun doit contenir 9 chiffres sans zéro initial, ou 10 chiffres commençant par 0.',
    ],
    'Cameroun ten digits without leading zero' => [
        '+237',
        '6123456789',
        'Le numéro du Cameroun doit contenir 9 chiffres sans zéro initial, ou 10 chiffres commençant par 0.',
    ],
]);
