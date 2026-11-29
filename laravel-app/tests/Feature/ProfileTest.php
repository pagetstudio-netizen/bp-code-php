<?php

use App\Models\User;
use App\Models\UserLedger;
use App\Models\Package;
use App\Models\Purchase;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Support\Facades\Hash;

test('profile page is displayed', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk()
        ->assertSee('account-summary-card', false)
        ->assertSee('rgba(15, 122, 90, 0.03)', false)
        ->assertSee('height: auto;', false)
        ->assertSee('margin-top: 0;', false)
        ->assertSee('margin-bottom: 0;', false)
        ->assertSee('/public/site/img/user/profile-avatar.png', false)
        ->assertSee('/public/public/site/layui/layui.js', false)
        ->assertSee('Application service')
        ->assertSee('Aucun compte bancaire')
        ->assertDontSee('class="layui-progress"', false)
        ->assertDontSee('demo-filter-progress', false);
});

test('account card shows the saved withdrawal operator and masks its account number', function () {
    $user = User::factory()->create([
        'phone_code' => '+228',
        'gateway_method' => 'tg_flooz',
        'gateway_address' => '90123456',
        'bank_name' => 'Flooz',
    ]);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Compte de retrait enregistré')
        ->assertSee('Flooz')
        ->assertSee('•••• 3456')
        ->assertDontSee('90123456');
});

test('account card shows referral commission and only credited product income without changing buttons', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create(['balance' => 8]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $commission = new UserLedger();
    $commission->user_id = $user->id;
    $commission->reason = 'commission';
    $commission->perticulation = 'First Level Commission';
    $commission->amount = 1.5;
    $commission->credit = 1.5;
    $commission->debit = 0;
    $commission->status = 'approved';
    $commission->step = 'first';
    $commission->save();

    foreach ([2.5, 3.75] as $creditedAmount) {
        $earning = new UserLedger();
        $earning->user_id = $user->id;
        $earning->reason = 'daily_income';
        $earning->perticulation = 'Product — crédit automatique quotidien';
        $earning->amount = $creditedAmount;
        $earning->credit = $creditedAmount;
        $earning->debit = 0;
        $earning->status = 'approved';
        $earning->save();
    }

    foreach ([12.5, 7.5] as $incomeSnapshot) {
        $purchase = new Purchase();
        $purchase->user_id = $user->id;
        $purchase->package_id = $package->id;
        $purchase->amount = $package->price;
        $purchase->daily_income = $incomeSnapshot / 180;
        $purchase->total_income_snapshot = $incomeSnapshot;
        $purchase->total_cycles_snapshot = 180;
        $purchase->paid_cycles = 0;
        $purchase->date = now()->addDay();
        $purchase->validity = now()->addDays(180);
        $purchase->status = 'active';
        $purchase->save();
    }

    $revokedPurchase = new Purchase();
    $revokedPurchase->user_id = $user->id;
    $revokedPurchase->package_id = $package->id;
    $revokedPurchase->amount = $package->price;
    $revokedPurchase->daily_income = 100 / 180;
    $revokedPurchase->total_income_snapshot = 100;
    $revokedPurchase->total_cycles_snapshot = 180;
    $revokedPurchase->paid_cycles = 0;
    $revokedPurchase->date = now()->addDay();
    $revokedPurchase->validity = now()->addDays(180);
    $revokedPurchase->status = 'inactive';
    $revokedPurchase->revoked_at = now();
    $revokedPurchase->save();

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Commission')
        ->assertDontSee('Commission de parrainage')
        ->assertSee('Revenu total')
        ->assertDontSee('Revenu total prévu')
        ->assertDontSee('Somme estimée des gains sur les cycles complets des produits, pas le montant déjà crédité.')
        ->assertSee('6 FCFA')
        ->assertSee('2 FCFA')
        ->assertSee('9 000 FCFA')
        ->assertDontSee('3 750 FCFA')
        ->assertDontSee('12 000 FCFA')
        ->assertSee('href="/user/recharge"', false)
        ->assertSee('href="/withdraw"', false);
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'StrongPassword123',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});
