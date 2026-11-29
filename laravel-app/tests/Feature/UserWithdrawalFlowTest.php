<?php

use App\Models\Package;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

function createWithdrawalRulesSetting(array $overrides = []): Setting
{
    $values = array_merge([
        'w_time_status' => 'active',
        'withdrawal_start_time' => '11:00',
        'withdrawal_end_time' => '17:00',
        'withdrawal_daily_limit' => 1,
        'minimum_withdraw' => 0,
        'maximum_withdraw' => 600000,
        'withdraw_charge' => 0,
    ], $overrides);

    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    foreach ($values as $key => $value) {
        $setting->{$key} = $value;
    }
    $setting->save();

    return $setting;
}

function createWithdrawalEligibleUser(array $overrides = []): User
{
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $user = User::factory()->create(array_merge([
        'phone_code' => '+228',
        'realname' => 'Client Test',
        'gateway_method' => 'tg_flooz',
        'gateway_address' => '90123456',
        'bank_name' => 'Flooz',
        'balance' => 20000,
        'income' => 0,
    ], $overrides));

    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = 1;
    $purchase->date = now()->toDateTimeString();
    $purchase->status = 'active';
    $purchase->save();

    return $user;
}

test('withdrawals use the available balance and the page shows current admin rules', function () {
    createWithdrawalRulesSetting([
        'minimum_withdraw' => 3000,
        'withdraw_charge' => 2.5,
    ]);
    $this->seed(PackageCatalogSeeder::class);
    $user = createWithdrawalEligibleUser();
    $this->travelTo(Carbon::parse('2026-11-27 12:00:00', 'Africa/Lome'));

    $this->actingAs($user)
        ->get(route('user.withdraw'))
        ->assertOk()
        ->assertSee('Solde disponible')
        ->assertSee(price(20000), false)
        ->assertSee('Retraits disponibles de 11h00 à 17h00 (heure du Togo).')
        ->assertSee('1 retrait maximum par jour.')
        ->assertSee('Montant minimum : 3 000 FCFA.')
        ->assertSee('Montant maximum : 600 000 FCFA.')
        ->assertSee('Frais de retrait : 2,5 %.')
        ->assertSee(route('withdraw.history'), false);

    $this->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas('success', 'Votre retrait a été effectué avec succès.');

    $withdrawal = Withdrawal::query()->where('user_id', $user->id)->firstOrFail();
    expect((float) $user->fresh()->balance)->toBe(17000.0)
        ->and((float) $user->fresh()->income)->toBe(0.0)
        ->and($withdrawal->payment_method_id)->toBeNull()
        ->and($withdrawal->method_name)->toBe('Flooz')
        ->and((float) $withdrawal->charge)->toBe(75.0);

    $this->get(route('withdraw.history'))
        ->assertOk()
        ->assertSee('Historique des retraits')
        ->assertSee('En attente')
        ->assertSee(price(3000), false);
});

test('withdrawals require an active product and an active admin gift qualifies', function () {
    createWithdrawalRulesSetting();
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create([
        'phone_code' => '+228',
        'realname' => 'Client Test',
        'gateway_method' => 'tg_flooz',
        'gateway_address' => '90123456',
        'bank_name' => 'Flooz',
        'balance' => 20000,
        'income' => 0,
    ]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $this->travelTo(Carbon::parse('2026-11-27 12:00:00', 'Africa/Lome'));

    $this->actingAs($user)
        ->get(route('user.withdraw'))
        ->assertOk()
        ->assertSee('Un produit actif est requis pour effectuer un retrait. Un produit acheté ou offert par l’administrateur est accepté.')
        ->assertSee('id="withdraw"', false)
        ->assertDontSee('disabled', false);

    $this->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas('error', 'Vous devez disposer d’un produit actif pour pouvoir effectuer un retrait.');

    $revokedGift = new Purchase();
    $revokedGift->user_id = $user->id;
    $revokedGift->package_id = $package->id;
    $revokedGift->amount = 0;
    $revokedGift->date = now()->toDateTimeString();
    $revokedGift->status = 'inactive';
    $revokedGift->is_admin_gift = true;
    $revokedGift->revoked_at = now();
    $revokedGift->save();

    $this->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas('error', 'Vous devez disposer d’un produit actif pour pouvoir effectuer un retrait.');

    $gift = new Purchase();
    $gift->user_id = $user->id;
    $gift->package_id = $package->id;
    $gift->amount = 0;
    $gift->date = now()->toDateTimeString();
    $gift->status = 'active';
    $gift->is_admin_gift = true;
    $gift->save();

    $this->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas('success', 'Votre retrait a été effectué avec succès.');

    expect((float) $user->fresh()->balance)->toBe(17000.0)
        ->and(Withdrawal::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('withdrawal requests outside the configured hours are refused', function () {
    createWithdrawalRulesSetting();
    $this->seed(PackageCatalogSeeder::class);
    $user = createWithdrawalEligibleUser();
    $this->travelTo(Carbon::parse('2026-11-27 10:59:00', 'Africa/Lome'));

    $this->actingAs($user)
        ->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas('error', 'Les retraits sont disponibles de 11:00 à 17:00 (heure du Togo).');

    expect((float) $user->fresh()->balance)->toBe(20000.0)
        ->and(Withdrawal::query()->where('user_id', $user->id)->count())->toBe(0);
});

test('the daily withdrawal limit includes a request already submitted that day', function () {
    createWithdrawalRulesSetting(['withdrawal_daily_limit' => 1]);
    $this->seed(PackageCatalogSeeder::class);
    $user = createWithdrawalEligibleUser();
    $this->travelTo(Carbon::parse('2026-11-27 12:00:00', 'Africa/Lome'));

    $previousRequest = new Withdrawal();
    $previousRequest->user_id = $user->id;
    $previousRequest->amount = 5;
    $previousRequest->final_amount = 5;
    $previousRequest->status = 'rejected';
    $previousRequest->oid = 'W-PREVIOUS';
    $previousRequest->created_at = now();
    $previousRequest->save();

    $this->actingAs($user)
        ->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas('error', 'Une seule demande de retrait est autorisée par jour.');

    expect((float) $user->fresh()->balance)->toBe(20000.0)
        ->and(Withdrawal::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('the withdrawal schedule follows each account country local time', function () {
    createWithdrawalRulesSetting();
    $this->travelTo(Carbon::parse('2026-11-27 10:30:00', 'Africa/Lome'));

    foreach ([
        ['+229', 'bj_mtn_momo', 'Retraits disponibles de 12h00 à 18h00 (heure du Bénin).'],
        ['+237', 'cm_orange_money', 'Retraits disponibles de 12h00 à 18h00 (heure du Cameroun).'],
        ['+225', 'ci_wave', 'Retraits disponibles de 11h00 à 17h00 (heure de la Côte d’Ivoire).'],
    ] as [$phoneCode, $operatorCode, $expectedSchedule]) {
        $user = User::factory()->create([
            'phone_code' => $phoneCode,
            'gateway_method' => $operatorCode,
            'gateway_address' => '90123456',
        ]);

        $this->actingAs($user)
            ->get(route('user.withdraw'))
            ->assertOk()
            ->assertSee($expectedSchedule);
    }
});

test('Benin withdrawal requests use the one-hour-ahead schedule for enforcement', function () {
    createWithdrawalRulesSetting();
    $this->seed(PackageCatalogSeeder::class);
    $user = createWithdrawalEligibleUser([
        'phone_code' => '+229',
        'gateway_method' => 'bj_mtn_momo',
        'bank_name' => 'MTN MoMo',
    ]);
    $this->travelTo(Carbon::parse('2026-11-27 10:30:00', 'Africa/Lome'));

    $this->actingAs($user)
        ->post(route('user.withdraw.request'), ['amount' => 3000])
        ->assertRedirect()
        ->assertSessionHas(
            'error',
            'Les retraits sont disponibles de 12:00 à 18:00 (heure du Bénin).'
        );

    expect((float) $user->fresh()->balance)->toBe(20000.0)
        ->and(Withdrawal::query()->where('user_id', $user->id)->count())->toBe(0);
});
