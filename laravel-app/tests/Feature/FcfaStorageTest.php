<?php

use App\Models\Package;
use App\Models\User;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('money is displayed directly as FCFA without a runtime exchange rate', function () {
    expect(price(300))->toBe('300 FCFA')
        ->and(price(12000))->toBe('12 000 FCFA')
        ->and(\App\Support\ProductEarnings::storedTotalFromFcfa(15000))->toBe(7500.0);
});

test('legacy stored balances and product amounts are converted while provider units stay unchanged', function () {
    $user = User::factory()->create([
        'balance' => 5,
        'income' => 1.5,
    ]);
    $this->seed(PackageCatalogSeeder::class);

    $product = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $product->price = 5;
    $product->commission_with_avg_amount = 12.5;
    $product->save();

    $now = now();
    $depositId = DB::table('deposits')->insertGetId([
        'user_id' => $user->id,
        'method_name' => 'Paiement mobile',
        'method_number' => '90123456',
        'order_id' => 'LEGACY-FCFA-MIGRATION',
        'transaction_id' => 'LEGACY-FCFA-MIGRATION',
        'number' => '90123456',
        'amount' => 5,
        'charge_amount' => 0,
        'final_amount' => 5,
        'date' => $now->format('d-m-Y H:i:s'),
        'status' => 'pending',
        'provider' => 'ppaypros',
        'provider_amount_minor' => 300000,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $withdrawalId = DB::table('withdrawals')->insertGetId([
        'user_id' => $user->id,
        'amount' => 5,
        'currency' => 'NGN',
        'charge' => 0,
        'final_amount' => 5,
        'status' => 'pending',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $fundId = DB::table('funds')->insertGetId([
        'name' => 'Test fund',
        'title' => 'Test fund',
        'commission' => 30,
        'validity' => 180,
        'price' => 5,
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $migration = require database_path('migrations/2026_11_27_000025_convert_legacy_money_to_fcfa.php');
    $migration->up();

    expect((float) $user->fresh()->balance)->toBe(3000.0)
        ->and((float) $user->fresh()->income)->toBe(900.0)
        ->and((float) $product->fresh()->price)->toBe(3000.0)
        ->and((float) $product->fresh()->commission_with_avg_amount)->toBe(7500.0)
        ->and((float) DB::table('deposits')->where('id', $depositId)->value('amount'))->toBe(3000.0)
        ->and((int) DB::table('deposits')->where('id', $depositId)->value('provider_amount_minor'))->toBe(300000)
        ->and((float) DB::table('withdrawals')->where('id', $withdrawalId)->value('final_amount'))->toBe(3000.0)
        ->and((int) DB::table('funds')->where('id', $fundId)->value('commission'))->toBe(30)
        ->and((float) DB::table('funds')->where('id', $fundId)->value('price'))->toBe(3000.0)
        ->and(DB::table('withdrawals')->where('id', $withdrawalId)->value('currency'))->toBe('FCFA');
});
