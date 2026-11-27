<?php

use App\Models\Admin;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $admin = Admin::create([
        'name' => 'Primary Administrator',
        'email' => 'admin-bulk-rewards@example.invalid',
        'password' => Hash::make('SafeAdminPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'admin');
});

test('admin can credit, gift a product and mark multiple phone accounts as promoters', function () {
    $this->seed(PackageCatalogSeeder::class);
    $first = User::factory()->create([
        'phone' => '90123456',
        'phone_code' => '+228',
        'balance' => 10,
        'is_promoter' => false,
    ]);
    $second = User::factory()->create([
        'phone' => '91234567',
        'phone_code' => '+228',
        'balance' => 4,
        'is_promoter' => false,
    ]);
    $product = Package::query()->where('category', 'product')->where('status', 'active')->firstOrFail();

    $this->get(route('admin.console.users.index'))
        ->assertOk()
        ->assertSee('Récompenses groupées')
        ->assertSee('Récompense de promotion')
        ->assertSee($product->name);

    $this->post(route('admin.console.users.bulk-reward'), [
        'account_numbers' => "90123456\n+228 91234567",
        'amount_fcfa' => 300,
        'reason' => 'Récompense de promotion',
        'product_id' => $product->id,
        'mark_promoters' => '1',
    ])->assertRedirect(route('admin.console.users.index'))
        ->assertSessionHas('success');

    expect((float) $first->fresh()->balance)->toBe(310.0)
        ->and((float) $second->fresh()->balance)->toBe(304.0)
        ->and((bool) $first->fresh()->is_promoter)->toBeTrue()
        ->and((bool) $second->fresh()->is_promoter)->toBeTrue()
        ->and(Purchase::query()->whereIn('user_id', [$first->id, $second->id])->where('is_admin_gift', true)->count())->toBe(2)
        ->and(UserLedger::query()->whereIn('user_id', [$first->id, $second->id])->where('reason', 'admin_bulk_reward_credit')->count())->toBe(2)
        ->and((float) UserLedger::query()->where('user_id', $first->id)->where('reason', 'admin_bulk_reward_credit')->value('credit'))->toBe(300.0)
        ->and(UserLedger::query()->where('user_id', $first->id)->where('reason', 'admin_bulk_reward_credit')->value('perticulation'))->toBe('Récompense de promotion');
});

test('bulk rewards make no changes when any supplied account number cannot be resolved', function () {
    $this->seed(PackageCatalogSeeder::class);
    $account = User::factory()->create([
        'phone' => '90123456',
        'phone_code' => '+228',
        'balance' => 10,
        'is_promoter' => false,
    ]);
    $product = Package::query()->where('category', 'product')->where('status', 'active')->firstOrFail();

    $this->post(route('admin.console.users.bulk-reward'), [
        'account_numbers' => "90123456\n00000000",
        'amount_fcfa' => 300,
        'reason' => 'Récompense de promotion',
        'product_id' => $product->id,
        'mark_promoters' => '1',
    ])->assertRedirect()
        ->assertSessionHasErrors('account_numbers');

    expect((float) $account->fresh()->balance)->toBe(10.0)
        ->and((bool) $account->fresh()->is_promoter)->toBeFalse()
        ->and(Purchase::query()->where('user_id', $account->id)->count())->toBe(0)
        ->and(UserLedger::query()->where('user_id', $account->id)->where('reason', 'admin_bulk_reward_credit')->count())->toBe(0);
});
