<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('recharge page separates FCFA and defaults to the configured minimum', function () {
    $minimum = (int) config('currency.minimum_recharge_fcfa', 3000);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('user.recharge'));

    $response->assertOk()
        ->assertSee('class="recharge-currency">FCFA</span>', false)
        ->assertSee('value="' . $minimum . '"', false)
        ->assertSee('min="' . $minimum . '"', false)
        ->assertSee('onclick="getAmount(this, ' . $minimum . ')"', false);
});

test('Togo PPayPros channel is enabled when all three credentials are available', function () {
    $user = User::factory()->create(['phone_code' => '+228']);
    $togo = config('ppaypros.countries.TG');
    $togo['mch_no'] = 'test-merchant';
    $togo['app_id'] = 'test-app';
    $togo['private_key'] = 'test-private-key';
    config(['ppaypros.countries.TG' => $togo]);

    $response = $this->actingAs($user)
        ->get(route('user.recharge'))
        ->assertOk()
        ->assertSee('Paiement mobile')
        ->assertDontSee('PPayPros')
        ->assertDontSee('fournisseur');

    preg_match(
        '/<input\b(?=[^>]*name="payment_method")(?=[^>]*value="ppaypros:TG")[^>]*>/s',
        $response->getContent(),
        $togoRadio
    );

    expect($togoRadio)->not->toBeEmpty()
        ->and(str_contains($togoRadio[0], 'checked'))->toBeFalse()
        ->and(str_contains($togoRadio[0], 'disabled'))->toBeFalse();
});

test('phone code lookup recognizes country prefixes with or without formatting', function () {
    $client = app(\App\Services\Ppaypros\PpayprosClient::class);

    expect($client->countryCodeForPhoneCode('+229'))->toBe('BJ')
        ->and($client->countryCodeForPhoneCode(' 225 '))->toBe('CI')
        ->and($client->countryCodeForPhoneCode('00237'))->toBe('CM');
});

test('Ppaypros rejects recharge amounts below the FCFA minimum', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('ppaypros.payment.initiate'), [
        'country' => 'TG',
        'amount' => 2999,
    ]);

    $response->assertSessionHasErrors('amount');
});

test('manual deposit confirmation rejects amounts below the FCFA minimum', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('deposit_confirm'), [
        'amount' => 2999,
        'paymethod' => 'Test channel',
        'transaction_id' => 'minimum-recharge-test',
        'phone_number' => '',
    ]);

    $response->assertSessionHasErrors('amount');
});

test('legacy payment steps reject amounts below the FCFA minimum', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/user/payment/2999')
        ->assertRedirect(route('user.recharge'))
        ->assertSessionHas('error', 'Le dépôt minimum est de 3 000 FCFA.');

    $this->actingAs($user)
        ->from(route('user.recharge'))
        ->post(route('depositSubmit'), [
            'amount' => 4.99,
            'payment_method' => 'Test channel',
            'transaction_id' => 'minimum-recharge-legacy-test',
            'photo' => UploadedFile::fake()->create('receipt.jpg', 100, 'image/jpeg'),
        ])
        ->assertRedirect(route('user.recharge'))
        ->assertSessionHas('error', 'Le dépôt minimum est de 3 000 FCFA.');
});
