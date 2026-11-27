<?php

use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Services\DailyProductEarningService;
use Carbon\Carbon;
use Database\Seeders\PackageCatalogSeeder;

afterEach(function () {
    Carbon::setTestNow();
});

test('due product earnings are credited to balance once and rescheduled by 24 hours', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-27 12:00:00'));
    $this->seed(PackageCatalogSeeder::class);

    $user = User::factory()->create([
        'balance' => 100,
        'receive_able_amount' => 8,
    ]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = 5;
    $purchase->daily_income = 3.5;
    $purchase->hourly = 3.5 / 24;
    $purchase->date = now()->format('Y-m-d H:i:s');
    $purchase->validity = now()->addDays(30);
    $purchase->status = 'active';
    $purchase->save();

    $service = app(DailyProductEarningService::class);

    expect($service->processDue())->toBe(1)
        ->and((float) $user->fresh()->balance)->toBe(103.5)
        ->and((float) $user->fresh()->receive_able_amount)->toBe(8.0)
        ->and(UserLedger::query()->where('reason', 'daily_income')->count())->toBe(1)
        ->and(Carbon::parse($purchase->fresh()->date)->equalTo(now()->addDay()))->toBeTrue()
        ->and($service->processDue())->toBe(0)
        ->and(UserLedger::query()->where('reason', 'daily_income')->count())->toBe(1);
});

test('expired product earnings are not credited', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-27 12:00:00'));
    $this->seed(PackageCatalogSeeder::class);

    $user = User::factory()->create(['balance' => 25]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = 5;
    $purchase->daily_income = 3.5;
    $purchase->hourly = 3.5 / 24;
    $purchase->date = now()->subMinutes(30)->format('Y-m-d H:i:s');
    $purchase->validity = now()->subHour();
    $purchase->status = 'active';
    $purchase->save();

    expect(app(DailyProductEarningService::class)->processDue())->toBe(0)
        ->and((float) $user->fresh()->balance)->toBe(25.0)
        ->and($purchase->fresh()->status)->toBe('inactive')
        ->and(UserLedger::query()->where('reason', 'daily_income')->count())->toBe(0);
});

test('a 180 day cycle credits exactly the configured total despite cent rounding', function () {
    $start = Carbon::parse('2026-11-27 12:00:00');
    Carbon::setTestNow($start);
    $this->seed(PackageCatalogSeeder::class);

    $user = User::factory()->create(['balance' => 100]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = 5;
    $purchase->daily_income = 12.5 / 180;
    $purchase->hourly = (12.5 / 180) / 24;
    $purchase->total_income_snapshot = 12.5;
    $purchase->paid_cycles = 0;
    $purchase->total_cycles_snapshot = 180;
    $purchase->date = $start->copy()->addDay()->format('Y-m-d H:i:s');
    $purchase->validity = $start->copy()->addDays(180);
    $purchase->status = 'active';
    $purchase->save();

    $service = app(DailyProductEarningService::class);
    for ($cycle = 1; $cycle <= 180; $cycle++) {
        Carbon::setTestNow($start->copy()->addDays($cycle));
        expect($service->processDue())->toBe(1);
    }

    expect((float) $user->fresh()->balance)->toBe(112.5)
        ->and(round((float) UserLedger::query()->where('reason', 'daily_income')->sum('credit'), 2))->toBe(12.5)
        ->and(UserLedger::query()->where('reason', 'daily_income')->count())->toBe(180)
        ->and((int) $purchase->fresh()->paid_cycles)->toBe(180)
        ->and($purchase->fresh()->status)->toBe('inactive');
});
