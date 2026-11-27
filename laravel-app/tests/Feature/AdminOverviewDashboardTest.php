<?php

use App\Models\Admin;
use App\Models\Deposit;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use App\Http\Controllers\admin\AdminConsoleController;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('admin overview shows current platform, deposit, withdrawal and earnings statistics', function () {
    $admin = Admin::create([
        'name' => 'Overview Admin',
        'email' => 'overview-admin@example.invalid',
        'password' => Hash::make('DashboardPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->firstOrFail();
    $today = now();
    $todayUser = User::factory()->create([
        'balance' => 100,
        'created_at' => $today,
    ]);
    $olderUser = User::factory()->create([
        'balance' => 50,
        'created_at' => $today->copy()->subDays(5),
    ]);

    foreach ([[$todayUser, $today], [$olderUser, $today->copy()->subDays(5)]] as [$user, $createdAt]) {
        $purchase = new Purchase();
        $purchase->user_id = $user->id;
        $purchase->package_id = $package->id;
        $purchase->amount = 10;
        $purchase->date = $createdAt->toDateTimeString();
        $purchase->status = 'active';
        $purchase->created_at = $createdAt;
        $purchase->updated_at = $createdAt;
        $purchase->save();
    }

    $createDeposit = function (User $user, string $status, float $amount, $createdAt): void {
        $deposit = new Deposit();
        $deposit->user_id = $user->id;
        $deposit->method_name = 'Test channel';
        $deposit->method_number = '000';
        $deposit->order_id = 'DEP-' . uniqid();
        $deposit->transaction_id = 'TX-' . uniqid();
        $deposit->number = '000';
        $deposit->amount = (string) $amount;
        $deposit->date = $createdAt->toDateTimeString();
        $deposit->status = $status;
        $deposit->created_at = $createdAt;
        $deposit->updated_at = $createdAt;
        $deposit->save();
    };
    $createDeposit($todayUser, 'active', 10, $today);
    $createDeposit($olderUser, 'active', 20, $today->copy()->subDays(5));
    $createDeposit($todayUser, 'inactive', 5, $today);

    $createWithdrawal = function (User $user, string $status, float $amount, $createdAt): void {
        $withdrawal = new Withdrawal();
        $withdrawal->user_id = $user->id;
        $withdrawal->amount = $amount;
        $withdrawal->status = $status;
        $withdrawal->created_at = $createdAt;
        $withdrawal->updated_at = $createdAt;
        $withdrawal->save();
    };
    $createWithdrawal($todayUser, 'approved', 8, $today);
    $createWithdrawal($todayUser, 'pending', 2, $today);

    foreach ([
        ['daily_income', 3],
        ['commission', 2],
        ['payment_approved', 10],
    ] as [$reason, $credit]) {
        $ledger = new UserLedger();
        $ledger->user_id = $todayUser->id;
        $ledger->reason = $reason;
        $ledger->amount = $credit;
        $ledger->credit = $credit;
        $ledger->debit = 0;
        $ledger->status = 'approved';
        $ledger->save();
    }

    $response = $this->actingAs($admin, 'admin')
        ->get(route('admin.console.dashboard'));

    $response->assertOk()
        ->assertSee('Vue générale')
        ->assertSee('Investisseurs actifs')
        ->assertSee('Total dépôts approuvés')
        ->assertSee('Retraits en attente')
        ->assertSee('Gains totaux distribués')
        ->assertSee('Commissions versées');

    $stats = app(AdminConsoleController::class)
        ->dashboard(Request::create(route('admin.console.dashboard'), 'GET'))
        ->getData()['stats'];
    expect($stats['users_total'])->toBe(2)
        ->and($stats['new_users_today'])->toBe(1)
        ->and($stats['active_investors'])->toBe(2)
        ->and($stats['active_products'])->toBe(2)
        ->and($stats['deposits_approved'])->toBe(30.0)
        ->and($stats['deposits_today'])->toBe(10.0)
        ->and($stats['pending_deposits_amount'])->toBe(5.0)
        ->and($stats['pending_deposits_count'])->toBe(1)
        ->and($stats['withdrawals_approved'])->toBe(8.0)
        ->and($stats['withdrawals_today'])->toBe(8.0)
        ->and($stats['pending_withdrawals_amount'])->toBe(2.0)
        ->and($stats['pending_withdrawals_count'])->toBe(1)
        ->and($stats['platform_balance'])->toBe(150.0)
        ->and($stats['total_gains'])->toBe(5.0)
        ->and($stats['commissions_paid'])->toBe(2.0);

    $filtered = $this->actingAs($admin, 'admin')->get(route('admin.console.dashboard', [
        'from' => $today->toDateString(),
        'to' => $today->toDateString(),
    ]));
    $filtered->assertOk();
    $filteredStats = app(AdminConsoleController::class)
        ->dashboard(Request::create(route('admin.console.dashboard', [
            'from' => $today->toDateString(),
            'to' => $today->toDateString(),
        ]), 'GET'))
        ->getData()['stats'];

    expect($filteredStats['users_total'])->toBe(2)
        ->and($filteredStats['active_investors'])->toBe(1)
        ->and($filteredStats['active_products'])->toBe(1)
        ->and($filteredStats['deposits_approved'])->toBe(10.0);
});
