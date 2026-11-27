<?php

namespace App\Services\Ppaypros;

use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PpayprosWithdrawalStatusService
{
    public function apply(int $withdrawalId, string $countryCode, array $data): string
    {
        return DB::transaction(function () use ($withdrawalId, $countryCode, $data) {
            $withdrawal = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawalId);

            if (
                $withdrawal->provider !== 'ppaypros'
                || strtoupper((string) $withdrawal->provider_country) !== strtoupper($countryCode)
            ) {
                throw new RuntimeException('The PPayPros withdrawal does not match this country.');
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
                if ($withdrawal->status !== 'rejected') {
                    $withdrawal->status = 'approved';
                    $withdrawal->provider_status = 'paid';
                } else {
                    $withdrawal->provider_status = 'paid_after_rejection';
                }
            } elseif (in_array($state, [3, 4], true)) {
                if (!in_array($withdrawal->status, ['approved', 'rejected'], true)) {
                    $this->refundIncome($withdrawal);
                    $withdrawal->status = 'rejected';
                    $withdrawal->provider_status = $state === 3 ? 'failed' : 'closed';
                }
            } else {
                if (!in_array($withdrawal->status, ['approved', 'rejected'], true)) {
                    $withdrawal->status = 'processing';
                }
                $withdrawal->provider_status = 'processing';
            }

            $withdrawal->save();

            return (string) $withdrawal->status;
        });
    }

    private function refundIncome(Withdrawal $withdrawal): void
    {
        $user = User::query()->lockForUpdate()->findOrFail($withdrawal->user_id);
        $refundAmount = (float) $withdrawal->amount;
        $user->income = (float) $user->income + $refundAmount;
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
}
