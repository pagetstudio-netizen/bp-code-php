<?php

use App\Models\Admin;
use App\Models\Bonus;
use App\Models\Package;
use App\Models\PaymentMethod;
use App\Models\Rebate;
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

test('balance credit and debit forms store FCFA directly', function () {
    $user = User::factory()->create(['balance' => 0]);

    $this->post(route('admin.user.balance.add'), [
        'user_id' => $user->id,
        'balance' => 300,
        'reason' => 'Crédit en FCFA',
    ])->assertRedirect();

    expect((float) $user->fresh()->balance)->toBe(300.0);

    $this->post(route('admin.user.balance.minus'), [
        'user_id' => $user->id,
        'balance' => 180,
        'reason' => 'Débit en FCFA',
    ])->assertRedirect();

    expect((float) $user->fresh()->balance)->toBe(120.0)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->sum('credit'))->toBe(300.0)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->sum('debit'))->toBe(180.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->orderBy('id')->value('perticulation'))->toBe('Crédit en FCFA')
        ->and(UserLedger::query()->where('user_id', $user->id)->orderByDesc('id')->value('perticulation'))->toBe('Débit en FCFA');
});

test('gift codes use a configured user limit and expiration instead of an admin-entered prize', function () {
    $this->post(route('admin.console.gifts.store'), [
        'bonus_name' => 'Cadeau roue',
        'set_service_counter' => 5,
        'code' => 'GIFT-RANDOM-PRIZE',
        'expiration_hours' => 2,
        'expiration_minutes' => 30,
        'status' => 'active',
        'reason' => 'Création du code cadeau',
    ])->assertRedirect();

    $gift = Bonus::query()->where('code', 'GIFT-RANDOM-PRIZE')->firstOrFail();
    expect((float) $gift->amount)->toBe(0.0)
        ->and($gift->expiry_duration_minutes)->toBe(150)
        ->and($gift->expires_at->isFuture())->toBeTrue();
    $this->get(route('admin.console.gifts.index'))
        ->assertOk()
        ->assertSee('0 / 5')
        ->assertDontSee('Valeur (FCFA)')
        ->assertDontSee('name="amount"', false);

    $this->post(route('admin.bonus.insert'), [
        'bonus_name' => 'Cadeau ancien',
        'set_service_counter' => 3,
        'code' => 'GIFT-LEGACY-RANDOM',
        'expiration_hours' => 0,
        'expiration_minutes' => 45,
    ])->assertRedirect();

    $legacyGift = Bonus::query()->where('code', 'GIFT-LEGACY-RANDOM')->firstOrFail();
    expect((float) $legacyGift->amount)->toBe(0.0)
        ->and($legacyGift->expiry_duration_minutes)->toBe(45)
        ->and($legacyGift->expires_at)->toBeNull();

    $this->get(route('admin.bonus.create'))
        ->assertOk()
        ->assertDontSee('name="amount"', false)
        ->assertSee('name="expiration_hours"', false)
        ->assertSee('name="expiration_minutes"', false);

    $this->post(route('admin.bonus.status', $legacyGift->id))->assertRedirect();
    expect($legacyGift->fresh()->expires_at->isFuture())->toBeTrue();

    $this->from(route('admin.console.gifts.index'))
        ->post(route('admin.console.gifts.store'), [
            'bonus_name' => 'Durée invalide',
            'set_service_counter' => 1,
            'code' => 'GIFT-ZERO-EXPIRY',
            'expiration_hours' => 0,
            'expiration_minutes' => 0,
            'reason' => 'Test de validation',
        ])
        ->assertSessionHasErrors('expiration_minutes');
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
    expect((float) $method->minimum_recharge)->toBe(3000.0)
        ->and((float) $method->maximum_recharge)->toBe(60000.0)
        ->and((float) $method->minimum_withdraw)->toBe(6000.0)
        ->and((float) $method->maximum_withdraw)->toBe(120000.0)
        ->and((float) $method->recharge_charge)->toBe(2.5)
        ->and((float) $method->withdraw_charge)->toBe(3.0);

    $this->get(route('admin.console.payments.index'))
        ->assertOk()
        ->assertSee('Dépôt minimum (FCFA)')
        ->assertSee('value="3000"', false)
        ->assertSee('Frais de retrait (%)');
});

test('settings store FCFA and referral commissions are paid only on the first purchase', function () {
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
        'withdrawal_start_time' => '12:30',
        'withdrawal_end_time' => '16:15',
        'withdrawal_daily_limit' => 2,
        'checkin' => 300,
            'registration_bonus' => 800,
            'team_commission1' => 25,
            'team_commission2' => 5,
            'team_commission3' => 5,
        'total_member_register_reword_amount' => 6000,
        'total_member_register_reword' => 2,
        'minimum_recharge' => 3000,
        'maximum_recharge' => 60000,
    ])->assertRedirect();

    $updated = $setting->fresh();
    $rebate = Rebate::query()->firstOrFail();
    expect((float) $updated->minimum_withdraw)->toBe(6000.0)
        ->and((float) $updated->maximum_withdraw)->toBe(120000.0)
        ->and($updated->withdrawal_start_time)->toBe('12:30')
        ->and($updated->withdrawal_end_time)->toBe('16:15')
        ->and((int) $updated->withdrawal_daily_limit)->toBe(2)
        ->and((float) $updated->checkin)->toBe(300.0)
        ->and((float) $updated->registration_bonus)->toBe(800.0)
        ->and((float) $rebate->team_commission1)->toBe(25.0)
        ->and((float) $rebate->team_commission2)->toBe(5.0)
        ->and((float) $rebate->team_commission3)->toBe(5.0)
        ->and((float) $updated->total_member_register_reword_amount)->toBe(6000.0)
        ->and((float) $updated->minimum_recharge)->toBe(3000.0)
        ->and((float) $updated->maximum_recharge)->toBe(60000.0);

    $this->get(route('admin.setting.index'))
        ->assertOk()
        ->assertSee('value="6000"', false)
        ->assertSee('value="12:30"', false)
        ->assertSee('value="16:15"', false)
        ->assertSee('value="2"', false)
        ->assertSee('value="800"', false)
        ->assertSee('value="25"', false)
        ->assertSee('value="5"', false);

    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $levelOne = User::factory()->create(['ref_id' => 'SETTINGREF01', 'balance' => 0]);
    $levelTwo = User::factory()->create(['ref_id' => 'SETTINGREF02', 'ref_by' => 'SETTINGREF01', 'balance' => 0]);
    $levelThree = User::factory()->create(['ref_id' => 'SETTINGREF03', 'ref_by' => 'SETTINGREF02', 'balance' => 0]);
    $buyer = User::factory()->create([
        'ref_by' => 'SETTINGREF03',
        'balance' => $package->price * 2,
    ]);

    $this->actingAs($buyer)
        ->post(route('purchase.confirmation', $package->id))
        ->assertSessionHas('success', 'Investment successful.');

    $this->actingAs($buyer)
        ->post(route('purchase.confirmation', $package->id))
        ->assertSessionHas('success', 'Investment successful.');

    expect((float) $levelThree->fresh()->balance)->toBe(round((float) $package->price * 0.25, 2))
        ->and((float) $levelTwo->fresh()->balance)->toBe(round((float) $package->price * 0.05, 2))
        ->and((float) $levelOne->fresh()->balance)->toBe(round((float) $package->price * 0.05, 2))
        ->and(UserLedger::query()->where('reason', 'commission')->count())->toBe(3);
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

    expect((float) $product->fresh()->price)->toBe(18000.0)
        ->and((float) $product->fresh()->commission_with_avg_amount)->toBe(3750.0);
});

test('administrator FCFA settings preserve amounts that are not multiples of six', function () {
    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    $setting->save();

    $this->post(route('admin.setting.insert'), [
        'withdraw_charge' => 0,
        'minimum_withdraw' => 1000,
        'maximum_withdraw' => 1004,
        'w_time_status' => 'active',
        'withdrawal_start_time' => '11:00',
        'withdrawal_end_time' => '17:00',
        'withdrawal_daily_limit' => 1,
        'checkin' => 1000,
        'registration_bonus' => 1004,
        'team_commission1' => 30,
        'team_commission2' => 3,
        'team_commission3' => 2,
        'total_member_register_reword_amount' => 1004,
        'total_member_register_reword' => 0,
        'minimum_recharge' => 1000,
        'maximum_recharge' => 1004,
    ])->assertRedirect();

    $updated = $setting->fresh();
    expect((float) $updated->minimum_withdraw)->toBe(1000.0)
        ->and((float) $updated->maximum_withdraw)->toBe(1004.0)
        ->and((float) $updated->minimum_recharge)->toBe(1000.0)
        ->and((float) $updated->maximum_recharge)->toBe(1004.0)
        ->and((float) $updated->checkin)->toBe(1000.0)
        ->and((float) $updated->total_member_register_reword_amount)->toBe(1004.0);

    $this->get(route('admin.setting.index'))
        ->assertOk()
        ->assertSee('value="1000"', false)
        ->assertSee('value="1004"', false);
});
