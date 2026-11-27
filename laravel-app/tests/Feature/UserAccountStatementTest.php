<?php

use App\Models\Deposit;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('account statement combines deposits and withdrawals using their actual statuses', function () {
    $user = User::factory()->create();

    $deposit = new Deposit();
    $deposit->user_id = $user->id;
    $deposit->method_name = 'Paiement mobile';
    $deposit->method_number = '000000';
    $deposit->order_id = 'DEP-STATEMENT-1';
    $deposit->transaction_id = 'TX-STATEMENT-1';
    $deposit->number = '90123456';
    $deposit->amount = 25;
    $deposit->final_amount = 25;
    $deposit->date = now()->format('d-m-Y H:i:s');
    $deposit->status = 'approved';
    $deposit->save();

    $withdrawal = new Withdrawal();
    $withdrawal->user_id = $user->id;
    $withdrawal->method_name = 'Flooz';
    $withdrawal->number = '90123456';
    $withdrawal->account_info = json_encode(['bank_account' => '90123456']);
    $withdrawal->amount = 12;
    $withdrawal->final_amount = 11;
    $withdrawal->charge = 1;
    $withdrawal->oid = 'W-STATEMENT-1';
    $withdrawal->status = 'approved';
    $withdrawal->save();

    $staleWithdrawalLedger = new UserLedger();
    $staleWithdrawalLedger->user_id = $user->id;
    $staleWithdrawalLedger->reason = 'withdraw_request';
    $staleWithdrawalLedger->perticulation = 'Flooz 90123456';
    $staleWithdrawalLedger->amount = 12;
    $staleWithdrawalLedger->debit = 12;
    $staleWithdrawalLedger->status = 'pending';
    $staleWithdrawalLedger->save();

    $depositLedger = new UserLedger();
    $depositLedger->user_id = $user->id;
    $depositLedger->reason = 'payment_approved';
    $depositLedger->perticulation = 'PPayPros deposit approved';
    $depositLedger->amount = 25;
    $depositLedger->credit = 25;
    $depositLedger->status = 'approved';
    $depositLedger->save();

    $response = $this->actingAs($user)
        ->get(route('history'))
        ->assertOk();

    $response
        ->assertSee('Dépôt')
        ->assertSee('Retrait')
        ->assertSee('Approuvé')
        ->assertDontSee('En attente')
        ->assertDontSee('90123456')
        ->assertDontSee('PPayPros');

    expect(substr_count($response->getContent(), 'class="label">Dépôt</p>'))->toBe(1);
});
