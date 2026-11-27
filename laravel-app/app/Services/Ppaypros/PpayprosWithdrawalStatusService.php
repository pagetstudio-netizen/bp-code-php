<?php

namespace App\Services\Ppaypros;

use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PpayprosWithdrawalStatusService
{
    public function apply(int $withdrawalId, string $countryCode, array $data, ?string $providerError = null): string
    {
        return DB::transaction(function () use ($withdrawalId, $countryCode, $data, $providerError) {
            $withdrawal = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawalId);

            if (
                $withdrawal->provider !== 'ppaypros'
                || strtoupper((string) $withdrawal->provider_country) !== strtoupper($countryCode)
            ) {
                throw new RuntimeException('The PPayPros withdrawal does not match this country.');
            }

            if (
                filled($data['mchOrderNo'] ?? null)
                && !hash_equals((string) $withdrawal->provider_order_id, (string) $data['mchOrderNo'])
            ) {
                throw new RuntimeException('The PPayPros withdrawal order does not match the stored order.');
            }

            if (
                isset($data['amount'])
                && (int) $data['amount'] !== (int) $withdrawal->provider_amount_minor
            ) {
                throw new RuntimeException('The PPayPros withdrawal amount does not match the request.');
            }

            if (filled($data['transferId'] ?? null)) {
                $withdrawal->provider_transfer_id = (string) $data['transferId'];
                $withdrawal->trx = (string) $data['transferId'];
            }

            $state = (int) ($data['state'] ?? -1);

            if ($state === 2) {
                if ($withdrawal->status === 'rejected' && in_array($withdrawal->provider_status, ['failed', 'closed'], true)) {
                    $this->recoverRefundAfterLatePayment($withdrawal);
                }
                $withdrawal->status = 'approved';
                $withdrawal->provider_status = $withdrawal->provider_status === 'paid_after_rejection'
                    ? 'paid_after_rejection'
                    : 'paid';
                $withdrawal->provider_error = null;
            } elseif (in_array($state, [3, 4], true)) {
                if (!in_array($withdrawal->status, ['approved', 'rejected'], true)) {
                    $this->refundBalance($withdrawal);
                    $withdrawal->status = 'rejected';
                    $withdrawal->provider_status = $state === 3 ? 'failed' : 'closed';
                }
                $withdrawal->provider_error = $providerError ?? PpayprosClient::extractErrorReason($data);
            } else {
                if (!in_array($withdrawal->status, ['approved', 'rejected'], true)) {
                    $withdrawal->status = 'processing';
                }
                $withdrawal->provider_status = 'processing';
                $withdrawal->provider_error = null;
            }

            $withdrawal->save();

            return (string) $withdrawal->status;
        });
    }

    private function refundBalance(Withdrawal $withdrawal): void
    {
        $user = User::query()->lockForUpdate()->findOrFail($withdrawal->user_id);
        $refundAmount = (float) $withdrawal->amount;
        $user->balance = round((float) $user->balance + $refundAmount, 2);
        $user->save();

        $ledger = new UserLedger();
        $ledger->user_id = $user->id;
        $ledger->reason = 'withdraw_refund';
        $ledger->perticulation = 'PPayPros withdrawal failed or was closed';
        $ledger->amount = $refundAmount;
        $ledger->credit = $refundAmount;
        $ledger->status = 'approved';
        $ledger->save();
    }

    private function recoverRefundAfterLatePayment(Withdrawal $withdrawal): void
    {
        $user = User::query()->lockForUpdate()->findOrFail($withdrawal->user_id);
        $refundAmount = round((float) $withdrawal->amount, 2);

        if (!is_finite($refundAmount) || $refundAmount <= 0) {
            Log::critical('PPayPros paid a rejected withdrawal with an invalid refund amount.', [
                'withdrawal_id' => $withdrawal->id,
            ]);
            $user->withdrawals_blocked = true;
            $user->withdrawal_block_reason = 'Une opération de retrait doit être vérifiée par le support.';
            $user->save();
            $withdrawal->provider_status = 'paid_after_rejection';

            return;
        }

        if ((float) $user->balance >= $refundAmount) {
            $user->balance = round((float) $user->balance - $refundAmount, 2);
            $user->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'withdraw_late_payment_recovery';
            $ledger->perticulation = 'Recovery of a refund after provider confirmed payment';
            $ledger->amount = $refundAmount;
            $ledger->debit = $refundAmount;
            $ledger->credit = 0;
            $ledger->status = 'approved';
            $ledger->save();
        } else {
            $user->withdrawals_blocked = true;
            $user->withdrawal_block_reason = 'Une opération de retrait doit être vérifiée par le support.';
            $user->save();

            Log::critical('PPayPros paid a withdrawal after refund, but the user balance cannot cover recovery.', [
                'withdrawal_id' => $withdrawal->id,
                'user_id' => $user->id,
            ]);
        }

        $withdrawal->provider_status = 'paid_after_rejection';
    }
}
