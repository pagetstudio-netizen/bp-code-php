<?php

use App\Models\Admin;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Services\DirectReferralInvestmentGate;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $admin = Admin::create([
        'name' => 'Primary Administrator',
        'email' => 'admin-users@example.invalid',
        'password' => Hash::make('SafeAdminPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'admin');
});

test('user cards show a single main balance and link to the team and account pages', function () {
    $owner = User::factory()->create([
        'name' => 'Member Card',
        'ref_id' => 'CARDROOT01',
        'balance' => 20,
        'is_promoter' => true,
    ]);
    User::factory()->create(['ref_by' => 'CARDROOT01']);
    $commission = new UserLedger();
    $commission->user_id = $owner->id;
    $commission->reason = 'commission';
    $commission->step = 'first';
    $commission->amount = 2;
    $commission->credit = 2;
    $commission->status = 'approved';
    $commission->save();

    $response = $this->get(route('admin.console.users.index'));

    $response->assertOk()
        ->assertSee('Member Card')
        ->assertSee('Promoteur')
        ->assertSee('Solde')
        ->assertSee('Équipe')
        ->assertSee(route('admin.console.users.team', $owner->id), false)
        ->assertSee(route('admin.console.users.show', $owner->id), false)
        ->assertDontSee('Solde dépôt')
        ->assertDontSee('Solde retrait');

    $this->actingAs($owner)
        ->get(route('profile'))
        ->assertOk()
        ->assertDontSee('Promoteur');
});

test('admin can update country and the single displayed balance with an audit ledger entry', function () {
    $user = User::factory()->create(['balance' => 10, 'phone_code' => '+228']);

    $this->get(route('admin.console.users.show', $user->id))
        ->assertOk()
        ->assertSee('Nouveau solde (FCFA)')
        ->assertSee('value="10"', false);

    $this->post(route('admin.console.users.country', $user->id), [
        'country' => 'CM',
        'reason' => 'Correction du pays',
    ])->assertRedirect();
    expect($user->fresh()->phone_code)->toBe('+237');

    $this->post(route('admin.console.users.balance', $user->id), [
        'balance' => '12000',
        'reason' => 'Correction autorisée',
    ])->assertRedirect();

    expect((float) $user->fresh()->balance)->toBe(12000.0)
        ->and((float) UserLedger::query()->where('user_id', $user->id)->sum('credit'))->toBe(11990.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->value('reason'))->toBe('admin_balance_adjustment')
        ->and(UserLedger::query()->where('user_id', $user->id)->value('perticulation'))->toBe('Correction autorisée');

    $legacyEntry = new UserLedger();
    $legacyEntry->user_id = $user->id;
    $legacyEntry->reason = 'admin_balance_adjustment';
    $legacyEntry->perticulation = 'Admin credit: Ancien motif';
    $legacyEntry->amount = 1;
    $legacyEntry->credit = 1;
    $legacyEntry->debit = 0;
    $legacyEntry->status = 'approved';
    $legacyEntry->save();

    $this->actingAs($user)
        ->get(route('history'))
        ->assertOk()
        ->assertSee('Correction autorisée')
        ->assertSee('Ancien motif')
        ->assertDontSee('Admin credit:')
        ->assertDontSee('Solde défini par l’administration');
});

test('admin can ban the account and assign then revoke an administrative product', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create();
    $package = \App\Models\Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $this->post(route('admin.console.users.status', $user->id), [
        'status' => 'inactive',
        'reason' => 'Compte à suspendre',
    ])->assertRedirect();
    expect($user->fresh()->ban_unban)->toBe('ban');

    $this->post(route('admin.console.users.gift', $user->id), [
        'package_id' => $package->id,
        'reason' => 'Attribution exceptionnelle',
    ])->assertRedirect();
    $purchase = Purchase::query()->where('user_id', $user->id)->firstOrFail();
    expect((bool) $purchase->is_admin_gift)->toBeTrue()->and((float) $purchase->amount)->toBe(0.0);

    $this->post(route('admin.console.users.revoke', [$user->id, $purchase->id]), [
        'reason' => 'Fin de l’attribution',
    ])->assertRedirect();
    expect($purchase->fresh()->status)->toBe('inactive')
        ->and($purchase->fresh()->revocation_reason)->toBe('Fin de l’attribution');
});

test('admin can manage withdrawal gating, promoter role, bank details and login password', function () {
    $user = User::factory()->create(['phone_code' => '+228']);

    $this->post(route('admin.console.users.withdrawal-invite', $user->id), [
        'required' => '1',
        'reason' => 'Condition promotion',
    ])->assertRedirect();
    $this->post(route('admin.console.users.withdrawal-access', $user->id), [
        'withdrawal_access' => '0',
        'reason' => 'Retrait suspendu',
    ])->assertRedirect();
    $this->post(route('admin.console.users.promoter', $user->id), [
        'promoter' => '1',
        'reason' => 'Nomination promoteur',
    ])->assertRedirect();
    $this->post(route('admin.console.users.bank', $user->id), [
        'realname' => 'Titulaire Test',
        'gateway_method' => 'tg_flooz',
        'gateway_address' => '90123456',
        'reason' => 'Mise à jour du retrait',
    ])->assertRedirect();
    $this->post(route('admin.console.users.password', $user->id), [
        'password' => 'NewLoginPassword123',
        'password_confirmation' => 'NewLoginPassword123',
        'reason' => 'Réinitialisation demandée',
    ])->assertRedirect();
    $user->refresh();
    expect((bool) $user->withdrawal_requires_invite)->toBeTrue()
        ->and((bool) $user->withdrawals_blocked)->toBeTrue()
        ->and((bool) $user->is_promoter)->toBeTrue()
        ->and($user->bank_name)->toBe('Flooz')
        ->and($user->gateway_method)->toBe('tg_flooz')
        ->and(Hash::check('NewLoginPassword123', $user->password))->toBeTrue();
});

test('admin user edit page exposes the requested account controls', function () {
    $user = User::factory()->create();

    $this->get(route('admin.console.users.show', $user->id))
        ->assertOk()
        ->assertSee('Pays du compte')
        ->assertSee('Modifier le solde')
        ->assertDontSee('Mot de passe de retrait')
        ->assertSee('Condition d’invitation')
        ->assertSee('Attribuer un produit');

    expect(\Illuminate\Support\Facades\Route::has('admin.console.users.withdrawal-password'))->toBeFalse();
});

test('team page shows all three levels and linked member information', function () {
    $owner = User::factory()->create(['ref_id' => 'TEAMROOT01']);
    $first = User::factory()->create(['name' => 'Level One Member', 'ref_by' => 'TEAMROOT01']);
    User::factory()->create(['ref_by' => $first->ref_id]);
    User::factory()->create(['ref_by' => User::where('ref_by', $first->ref_id)->value('ref_id')]);

    $response = $this->get(route('admin.console.users.team', [$owner->id, 'level' => 1]));

    $response->assertOk()
        ->assertSee('Niveau 1')
        ->assertSee('Niveau 2')
        ->assertSee('Niveau 3')
        ->assertSee('Total investi par l’équipe')
        ->assertSee('Level One Member')
        ->assertSee(route('admin.console.users.show', $first->id), false);
});

test('withdrawal invite gate requires a direct referral purchase, not a deeper referral or gift', function () {
    $this->seed(PackageCatalogSeeder::class);
    $owner = User::factory()->create([
        'ref_id' => 'INVITEOWNER1',
        'withdrawal_requires_invite' => true,
    ]);
    $direct = User::factory()->create(['ref_id' => 'INVITEDIRECT1', 'ref_by' => $owner->ref_id]);
    $deeper = User::factory()->create(['ref_by' => $direct->ref_id]);
    $package = \App\Models\Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $gate = app(DirectReferralInvestmentGate::class);

    expect($gate->isBlocked($owner))->toBeTrue();
    createPurchaseForGate($deeper, $package, 5);
    expect($gate->isBlocked($owner))->toBeTrue();
    createPurchaseForGate($direct, $package, 0);
    expect($gate->isBlocked($owner))->toBeTrue();
    createPurchaseForGate($direct, $package, 5);
    expect($gate->isBlocked($owner))->toBeFalse();
});

test('blocked withdrawal filter includes users who have not met the invitation condition', function () {
    $owner = User::factory()->create([
        'name' => 'Gate Filter Owner',
        'ref_id' => 'GATEFILTER01',
        'withdrawal_requires_invite' => true,
    ]);
    $response = $this->get(route('admin.console.users.index', ['filter' => 'withdrawal_blocked']));
    $response->assertOk()->assertSee('Gate Filter Owner');

    $this->seed(PackageCatalogSeeder::class);
    $direct = User::factory()->create(['ref_by' => $owner->ref_id]);
    $package = \App\Models\Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    createPurchaseForGate($direct, $package, 5);

    $this->get(route('admin.console.users.index', ['filter' => 'withdrawal_blocked']))
        ->assertOk()
        ->assertDontSee('Gate Filter Owner');
});

test('withdrawal request is rejected while the invited-investor condition is unmet', function () {
    $owner = User::factory()->create([
        'ref_id' => 'WITHDRAWGATE1',
        'withdrawal_requires_invite' => true,
    ]);

    $this->actingAs($owner)->post(route('user.withdraw.request'), [
        'amount' => 1000,
    ])->assertRedirect()->assertSessionHas('error');
});

function createPurchaseForGate(User $user, \App\Models\Package $package, float $amount): void
{
    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = $amount;
    $purchase->date = now()->format('Y-m-d H:i:s');
    $purchase->validity = now()->addDays(180);
    $purchase->status = 'active';
    $purchase->save();
}
