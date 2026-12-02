<?php

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Admin::create([
        'name' => 'Deletion Test Admin',
        'email' => 'deletion-admin@example.invalid',
        'password' => Hash::make('SafeAdminPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->withSession(['admin_login_mode' => 'delegated']);
});

test('super admin sees a deletion preview and confirmation controls', function () {
    $user = User::factory()->create(['ref_id' => 'DELETEPREVIEW1']);
    User::factory()->create(['ref_by' => 'DELETEPREVIEW1']);

    $this->get(route('admin.console.users.show', $user->id))
        ->assertOk()
        ->assertSee('Suppression définitive du compte')
        ->assertSee('Aperçu des enregistrements concernés')
        ->assertSee('Saisissez SUPPRIMER pour confirmer')
        ->assertSee('Mot de passe administrateur actuel')
        ->assertSee(route('admin.console.users.delete', $user->id), false);
});

test('super admin permanently deletes only the target account data and preserves other users financial history', function () {
    $this->seed(PackageCatalogSeeder::class);
    $target = User::factory()->create([
        'name' => 'Private Deletion Target',
        'email' => 'private-target@example.invalid',
        'phone' => '90112233',
        'ref_id' => 'DELETEOWNER01',
        'balance' => 1250,
    ]);
    $referral = User::factory()->create([
        'ref_by' => 'DELETEOWNER01',
        'balance' => 770,
    ]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $purchase = new Purchase();
    $purchase->user_id = $target->id;
    $purchase->package_id = $package->id;
    $purchase->amount = 3000;
    $purchase->date = now()->toDateTimeString();
    $purchase->status = 'inactive';
    $purchase->save();

    DB::table('deposits')->insert([
        'user_id' => $target->id,
        'method_name' => 'Test',
        'method_number' => '000',
        'order_id' => (string) Str::uuid(),
        'transaction_id' => (string) Str::uuid(),
        'number' => '90112233',
        'amount' => '3000',
        'date' => now()->toDateTimeString(),
        'status' => 'approved',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('withdrawals')->insert([
        'user_id' => $target->id,
        'method_name' => 'Test',
        'number' => '90112233',
        'amount' => 500,
        'final_amount' => 500,
        'status' => 'rejected',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('bonus_ledgers')->insert([
        'user_id' => $target->id,
        'bonus_id' => 1,
        'bonus_code' => 'TARGET-REWARD',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('commissions')->insert([
        'user_id' => $target->id,
        'amount' => 25,
        'reason' => 'Referral commission',
        'level' => 'first',
        'date' => now()->toDateTimeString(),
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $targetLedger = new UserLedger();
    $targetLedger->user_id = $target->id;
    $targetLedger->reason = 'deposit';
    $targetLedger->amount = 3000;
    $targetLedger->credit = 3000;
    $targetLedger->status = 'approved';
    $targetLedger->save();

    $referralLedger = new UserLedger();
    $referralLedger->user_id = $referral->id;
    $referralLedger->get_balance_from_user_id = $target->id;
    $referralLedger->reason = 'commission';
    $referralLedger->amount = 25;
    $referralLedger->credit = 25;
    $referralLedger->status = 'approved';
    $referralLedger->save();

    DB::table('password_resets')->insert([
        'email' => $target->email,
        'token' => 'hashed-reset-token',
        'created_at' => now(),
    ]);
    $target->createToken('deletion-test-device');

    $this->from(route('admin.console.users.show', $target->id))
        ->delete(route('admin.console.users.delete', $target->id), [
            'confirmation' => 'SUPPRIMER',
            'current_password' => 'SafeAdminPassword123',
        ])
        ->assertRedirect(route('admin.console.users.index'))
        ->assertSessionHas('success');

    expect(User::query()->whereKey($target->id)->exists())->toBeFalse()
        ->and(Purchase::query()->whereKey($purchase->id)->exists())->toBeFalse()
        ->and(DB::table('deposits')->where('user_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('withdrawals')->where('user_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('bonus_ledgers')->where('user_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('commissions')->where('user_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('password_resets')->where('email', 'private-target@example.invalid')->exists())->toBeFalse()
        ->and($referral->fresh()->ref_by)->toBe('')
        ->and((float) $referral->fresh()->balance)->toBe(770.0)
        ->and((float) $referralLedger->fresh()->credit)->toBe(25.0)
        ->and($referralLedger->fresh()->get_balance_from_user_id)->toBeNull()
        ->and(UserLedger::query()->where('user_id', $target->id)->exists())->toBeFalse();

    $audit = AdminAuditLog::query()
        ->where('action', 'admin.console.users.delete')
        ->latest('id')
        ->firstOrFail();

    expect($audit->outcome)->toBe('success')
        ->and($audit->target_id)->not->toBe((string) $target->id)
        ->and($audit->details['deleted_records']['owned_records']['Achats'])->toBe(1)
        ->and(json_encode($audit->details))->not->toContain('private-target@example.invalid')
        ->and(json_encode($audit->details))->not->toContain('90112233');
});

test('deletion is blocked while any deposit or withdrawal remains unsettled', function () {
    $target = User::factory()->create();

    DB::table('deposits')->insert([
        'user_id' => $target->id,
        'method_name' => 'Test',
        'method_number' => '000',
        'order_id' => (string) Str::uuid(),
        'transaction_id' => (string) Str::uuid(),
        'number' => '90112233',
        'amount' => '1000',
        'date' => now()->toDateTimeString(),
        'status' => 'pending',
        'provider' => 'ppaypros',
        'provider_status' => 'processing',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('withdrawals')->insert([
        'user_id' => $target->id,
        'method_name' => 'Test',
        'number' => '90112233',
        'amount' => 500,
        'final_amount' => 500,
        'status' => 'processing',
        'provider' => 'ppaypros',
        'provider_status' => 'processing',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->get(route('admin.console.users.show', $target->id))
        ->assertOk()
        ->assertSee('Suppression indisponible')
        ->assertSee('1 dépôt(s) et 1 retrait(s)');

    $this->from(route('admin.console.users.show', $target->id))
        ->delete(route('admin.console.users.delete', $target->id), [
            'confirmation' => 'SUPPRIMER',
            'current_password' => 'SafeAdminPassword123',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('deletion');

    expect(User::query()->whereKey($target->id)->exists())->toBeTrue()
        ->and(DB::table('deposits')->where('user_id', $target->id)->count())->toBe(1)
        ->and(DB::table('withdrawals')->where('user_id', $target->id)->count())->toBe(1);
});

test('deletion requires the current admin password and exact confirmation phrase', function () {
    $target = User::factory()->create();

    $this->from(route('admin.console.users.show', $target->id))
        ->delete(route('admin.console.users.delete', $target->id), [
            'confirmation' => 'SUPPRIMER',
            'current_password' => 'wrong-password',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('current_password');

    expect(User::query()->whereKey($target->id)->exists())->toBeTrue();

    $this->from(route('admin.console.users.show', $target->id))
        ->delete(route('admin.console.users.delete', $target->id), [
            'confirmation' => 'DELETE',
            'current_password' => 'SafeAdminPassword123',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('confirmation');

    expect(User::query()->whereKey($target->id)->exists())->toBeTrue();
});

test('non-super-admin roles cannot use the deletion route or see the action', function () {
    $target = User::factory()->create();
    $operations = Admin::create([
        'name' => 'Operations Admin',
        'email' => 'operations-deletion@example.invalid',
        'password' => Hash::make('SafeOperationsPassword123'),
        'type' => 'admin',
        'access_level' => 'operations',
        'is_active' => true,
    ]);

    $this->actingAs($operations, 'admin')
        ->withSession(['admin_login_mode' => 'delegated'])
        ->get(route('admin.console.users.show', $target->id))
        ->assertOk()
        ->assertDontSee('Suppression définitive du compte');

    $this->actingAs($operations, 'admin')
        ->withSession(['admin_login_mode' => 'delegated'])
        ->delete(route('admin.console.users.delete', $target->id), [
            'confirmation' => 'SUPPRIMER',
            'current_password' => 'SafeOperationsPassword123',
        ])
        ->assertForbidden();

    expect(User::query()->whereKey($target->id)->exists())->toBeTrue();
});
