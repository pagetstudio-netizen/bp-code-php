<?php

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('deposits without confirmation expire after 30 minutes', function () {
    $this->travelTo(now());
    $user = User::factory()->create();
    $makeDeposit = function (string $status, int $ageMinutes) use ($user): Deposit {
        $deposit = new Deposit();
        $deposit->user_id = $user->id;
        $deposit->method_name = 'Mobile payment';
        $deposit->method_number = '90123456';
        $deposit->order_id = 'EXP-' . uniqid();
        $deposit->transaction_id = $deposit->order_id;
        $deposit->number = '90123456';
        $deposit->amount = '3000';
        $deposit->date = now()->format('d-m-Y H:i:s');
        $deposit->status = $status;
        $deposit->created_at = now()->subMinutes($ageMinutes);
        $deposit->save();

        return $deposit;
    };

    $stalePending = $makeDeposit('pending', 31);
    $staleLegacyPending = $makeDeposit('inactive', 45);
    $recentPending = $makeDeposit('pending', 29);
    $approved = $makeDeposit('approved', 90);

    $this->artisan('deposits:fail-stale')
        ->expectsOutput('2 dépôt(s) en attente marqué(s) échoué(s).')
        ->assertExitCode(0);

    expect($stalePending->fresh()->status)->toBe('failed')
        ->and($stalePending->fresh()->feedback)->toContain('30 minutes')
        ->and($staleLegacyPending->fresh()->status)->toBe('failed')
        ->and($recentPending->fresh()->status)->toBe('pending')
        ->and($approved->fresh()->status)->toBe('approved');
});
