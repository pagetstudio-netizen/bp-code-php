<?php

use App\Models\Admin;
use App\Models\Bonus;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserLedger;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $admin = Admin::create([
        'name' => 'Currency Administrator',
        'email' => 'currency-admin@example.invalid',
        'password' => Hash::make('SafeCurrencyAdmin123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'admin');
});

test('legacy balance credit and debit forms accept FCFA and write internal amounts', function () {
    $user = User::factory()->create(['balance' => 0]);

    $this->post(route('admin.user.balance.add'), [
        'user_id' => $user->id,
        'balance' => 300,
        'reason' => 'Crédit en FCFA',
    ])->assertRedirect();

    expect((float) $user->fresh()->balance)->toBe(0.5);

    $this->post(route('admin.user.balance.minus'), [
        'user_id' => $user->id,
        'balance' => 180,
        'reason' => 'Débit en FCFA',
    ])->assertRedirect();

    expect((float) $user->fresh()->balance)->toBe(0.2)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->sum('credit'))->toBe(0.5)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->sum('debit'))->toBe(0.3);
});

test('gift code values are converted from FCFA in both admin screens', function () {
    $this->post(route('admin.console.gifts.store'), [
        'bonus_name' => 'Cadeau 300 FCFA',
        'set_service_counter' => 1,
        'code' => 'GIFT-300-FCFA',
        'amount' => 300,
        'status' => 'active',
        'reason' => 'Création du code cadeau',
    ])->assertRedirect();

    $gift = Bonus::query()->where('code', 'GIFT-300-FCFA')->firstOrFail();
    expect((float) $gift->amount)->toBe(0.5);
    $this->get(route('admin.console.gifts.index'))
        ->assertOk()
        ->assertSee('300 FCFA');

    $this->post(route('admin.bonus.insert'), [
        'bonus_name' => 'Cadeau ancien 600 FCFA',
        'set_service_counter' => 1,
        'code' => 'GIFT-600-FCFA',
        'amount' => 600,
    ])->assertRedirect();

    $legacyGift = Bonus::query()->where('code', 'GIFT-600-FCFA')->firstOrFail();
    expect((float) $legacyGift->amount)->toBe(1.0);
});

test('payment method limits are entered and displayed in FCFA while fees stay percentages', function () {
    $this->post(route('admin.console.payments.store'), [
        'name' => 'Mobile Togo',
        'country_code' => 'TG',
        'type' => 'both',
        'status' => 'active',
        'number' => '90000000',
        'minimum_recharge' => 3000,
        'maximum_recharge' => 60000,
        'recharge_charge' => 2.5,
        'minimum_withdraw' => 6000,
        'maximum_withdraw' => 120000,
        'withdraw_charge' => 3,
        'reason' => 'Configuration des limites',
    ])->assertRedirect();

    $method = PaymentMethod::query()->where('name', 'Mobile Togo')->firstOrFail();
    expect((float) $method->minimum_recharge)->toBe(5.0)
        ->and((float) $method->maximum_recharge)->toBe(100.0)
        ->and((float) $method->minimum_withdraw)->toBe(10.0)
        ->and((float) $method->maximum_withdraw)->toBe(200.0)
        ->and((float) $method->recharge_charge)->toBe(2.5)
        ->and((float) $method->withdraw_charge)->toBe(3.0);

    $this->get(route('admin.console.payments.index'))
        ->assertOk()
        ->assertSee('Dépôt minimum (FCFA)')
        ->assertSee('value="3000"', false)
        ->assertSee('Frais de retrait (%)');
});

test('settings amounts are converted from FCFA and rendered back in FCFA', function () {
    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    $setting->save();

    $this->post(route('admin.setting.insert'), [
        'withdraw_charge' => 2.5,
        'minimum_withdraw' => 6000,
        'maximum_withdraw' => 120000,
        'w_time_status' => 'active',
        'checkin' => 300,
        'registration_bonus' => 300,
        'total_member_register_reword_amount' => 6000,
        'total_member_register_reword' => 2,
        'minimum_recharge' => 3000,
        'maximum_recharge' => 60000,
    ])->assertRedirect();

    $updated = $setting->fresh();
    expect((float) $updated->minimum_withdraw)->toBe(10.0)
        ->and((float) $updated->maximum_withdraw)->toBe(200.0)
        ->and((float) $updated->checkin)->toBe(0.5)
        ->and((float) $updated->registration_bonus)->toBe(0.5)
        ->and((float) $updated->total_member_register_reword_amount)->toBe(10.0)
        ->and((float) $updated->minimum_recharge)->toBe(5.0)
        ->and((float) $updated->maximum_recharge)->toBe(100.0);

    $this->get(route('admin.setting.index'))
        ->assertOk()
        ->assertSee('value="6000"', false)
        ->assertSee('value="300"', false);
});

test('legacy product editor accepts FCFA for product price and cycle earnings', function () {
    $this->seed(PackageCatalogSeeder::class);
    $product = \App\Models\Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $this->post(route('admin.package.insert'), [
        'id' => $product->id,
        'name' => $product->name,
        'title' => $product->title,
        'price' => 18000,
        'validity' => 180,
        'commission_with_avg_amount' => 7500,
        'status' => 'active',
    ])->assertRedirect();

    expect((float) $product->fresh()->price)->toBe(30.0)
        ->and((float) $product->fresh()->commission_with_avg_amount)->toBe(12.5);
});
