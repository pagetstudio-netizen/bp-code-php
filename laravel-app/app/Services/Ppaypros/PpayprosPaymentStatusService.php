<?php

namespace App\Services\Ppaypros;

use App\Models\Deposit;
use App\Models\User;
use App\Models\UserLedger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PpayprosPaymentStatusService
{
    private const PROVIDER_REJECTED_STATES = ['failed', 'cancelled', 'refunded', 'closed'];

    public static function isProviderRejected(?string $providerStatus): bool
    {
        return in_array(strtolower(trim((string) $providerStatus)), self::PROVIDER_REJECTED_STATES, true);
    }

    public function apply(int $depositId, string $countryCode, array $data, ?string $providerError = null): string
    {
        return DB::transaction(function () use ($depositId, $countryCode, $data, $providerError) {
            $deposit = Deposit::query()->lockForUpdate()->findOrFail($depositId);

            if (
                $deposit->provider !== 'ppaypros'
                || strtoupper((string) $deposit->provider_country) !== strtoupper($countryCode)
            ) {
                throw new RuntimeException('The PPayPros payment does not match this country.');
            }

            if (
                !filled($deposit->provider_order_id)
                || !hash_equals((string) $deposit->provider_order_id, (string) ($data['mchOrderNo'] ?? ''))
            ) {
                throw new RuntimeException('The PPayPros payment order does not match the stored order.');
            }

            if (
                isset($data['amount'])
                && (int) $data['amount'] !== (int) $deposit->provider_amount_minor
            ) {
                throw new RuntimeException('The PPayPros payment amount does not match the stored order.');
            }

            if (filled($data['payOrderId'] ?? null)) {
                $deposit->transaction_id = (string) $data['payOrderId'];
            }

            $state = (int) ($data['state'] ?? $data['orderState'] ?? -1);
            $providerState = match ($state) {
                2 => 'paid',
                3 => 'failed',
                4 => 'cancelled',
                5 => 'refunded',
                6 => 'closed',
                7 => 'settlement_pending',
                1 => 'processing',
                default => 'unknown',
            };

            if ($state === 2 && $deposit->status !== 'approved') {
                $user = User::query()->lockForUpdate()->findOrFail($deposit->user_id);
                $amount = round(
                    $deposit->final_amount !== null
                        ? (float) $deposit->final_amount
                        : (float) $deposit->amount,
                    2
                );
                $depositAmount = (float) $deposit->amount;

                if (!is_finite($amount) || !is_finite($depositAmount) || $amount <= 0 || $amount > $depositAmount) {
                    throw new RuntimeException('The stored PPayPros deposit amount is invalid.');
                }

                $user->balance = round((float) $user->balance + $amount, 2);
                $user->save();

                $ledger = new UserLedger();
                $ledger->user_id = $user->id;
                $ledger->reason = 'payment_approved';
                $ledger->perticulation = 'PPayPros deposit approved';
                $ledger->amount = $amount;
                $ledger->debit = 0;
                $ledger->credit = $amount;
                $ledger->status = 'approved';
                $ledger->save();
            }

            if (in_array($state, [3, 4, 5, 6], true) && $deposit->status !== 'approved') {
                $deposit->status = 'failed';
            } elseif ($state === 2) {
                $deposit->status = 'approved';
            }

            $deposit->provider_status = $providerState;
            if (in_array($state, [3, 4, 5, 6], true)) {
                $failureReason = $providerError ?? PpayprosClient::extractErrorReason($data);
                $deposit->provider_error = filled($failureReason)
                    ? $failureReason
                    : 'Le fournisseur a signalé un échec sans motif exploitable.';
            } else {
                $deposit->provider_error = null;
            }
            $deposit->save();

            return (string) $deposit->status;
        });
    }
}
