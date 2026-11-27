<?php

use App\Models\Admin;
use App\Models\PaymentCountry;
use App\Models\User;
use App\Services\WithdrawalOperatorCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function operatorCatalogAdmin(): Admin
{
    return Admin::create([
        'name' => 'Operator Catalog Admin',
        'email' => 'operators-' . uniqid() . '@example.invalid',
        'password' => Hash::make('SafeOperatorsPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);
}

test('admin can add edit and remove withdrawal operators by country', function () {
    $admin = operatorCatalogAdmin();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.console.countries.index'))
        ->assertOk()
        ->assertSee('Opérateurs disponibles pour les retraits')
        ->assertSee('Ajouter un opérateur')
        ->assertSee('ci_wave')
        ->assertDontSee('ci_orange_money');

    $this->actingAs($admin, 'admin')
        ->put(route('admin.console.countries.operators.update', 'TG'), [
            'country_code' => 'TG',
            'operators_present' => '1',
            'operators' => [
                ['code' => 'tg_mixx_yas', 'name' => 'Mixx renommé', 'provider_code' => 'bank'],
                ['code' => 'tg_new_wallet', 'name' => 'Nouveau portefeuille', 'provider_code' => 'BANK'],
            ],
            'reason' => 'Mise à jour des opérateurs',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(app(WithdrawalOperatorCatalog::class)->forCountryCode('TG'))->toBe([
        ['code' => 'tg_mixx_yas', 'name' => 'Mixx renommé', 'provider_code' => 'bank'],
        ['code' => 'tg_new_wallet', 'name' => 'Nouveau portefeuille', 'provider_code' => 'BANK'],
    ]);

    $user = User::factory()->create(['phone_code' => '+228']);
    $this->actingAs($user)
        ->get(route('user.bank'))
        ->assertOk()
        ->assertSee('Nouveau portefeuille')
        ->assertDontSee('Flooz');

    $this->post(route('user.bank_setup_confirm'), [
        'realname' => 'Titulaire test',
        'gateway_method' => 'tg_new_wallet',
        'gateway_address' => '90123456',
    ])->assertRedirect(route('user.bank'))
        ->assertSessionHas('success');

    expect($user->fresh()->gateway_method)->toBe('tg_new_wallet')
        ->and($user->fresh()->bank_name)->toBe('Nouveau portefeuille');
});

test('Côte d’Ivoire offers only Wave and rejects previously removed operators', function () {
    $ci = PaymentCountry::query()->where('country_code', 'CI')->firstOrFail();
    expect($ci->withdrawal_operators)->toBe([
        ['code' => 'ci_wave', 'name' => 'Wave', 'provider_code' => '6'],
    ]);

    $user = User::factory()->create([
        'phone_code' => '+225',
        'gateway_method' => 'ci_orange_money',
        'gateway_address' => '0700000000',
    ]);

    $this->actingAs($user)
        ->get(route('user.bank'))
        ->assertOk()
        ->assertSee('Wave')
        ->assertDontSee('Orange Money')
        ->assertDontSee('MTN MoMo')
        ->assertDontSee('Moov Money');

    $this->post(route('user.bank_setup_confirm'), [
        'realname' => 'Titulaire test',
        'gateway_method' => 'ci_orange_money',
        'gateway_address' => '0700000000',
    ])->assertRedirect(route('user.bank'))
        ->assertSessionHasErrors('gateway_method');

    $this->get(route('user.withdraw'))
        ->assertRedirect(route('user.bank'))
        ->assertSessionHas('error', 'Votre opérateur de retrait n’est plus disponible. Choisissez un opérateur actuellement proposé.');
});

test('removing a selected operator blocks the withdrawal request before the wallet is debited', function () {
    PaymentCountry::query()->where('country_code', 'TG')->firstOrFail()->update([
        'withdrawal_operators' => [],
    ]);
    $user = User::factory()->create([
        'phone_code' => '+228',
        'gateway_method' => 'tg_flooz',
        'gateway_address' => '90123456',
        'balance' => 50,
    ]);

    $this->actingAs($user)
        ->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect(route('user.bank'))
        ->assertSessionHas('error');

    expect((float) $user->fresh()->balance)->toBe(50.0);
});
