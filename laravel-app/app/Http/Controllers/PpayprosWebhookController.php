<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\Ppaypros\PpayprosWithdrawalStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PpayprosWebhookController extends Controller
{
    public function payment(Request $request, PpayprosClient $client)
    {
        $payload = $request->all();
        $country = $client->countryForCallback($payload);

        if (!$country || !PpayprosClient::verifySignature($payload, (string) $country['private_key'])) {
            return response('invalid signature', 400);
        }

        $merchantOrderNo = (string) ($payload['mchOrderNo'] ?? '');
        $deposit = Deposit::query()
            ->where('provider', 'ppaypros')
            ->where('provider_order_id', $merchantOrderNo)
            ->first();

        if (!$deposit) {
            return response('order not found', 404);
        }

        if (
            strtoupper((string) $deposit->provider_country) !== strtoupper((string) $country['country_code'])
            || (int) ($payload['amount'] ?? -1) !== (int) $deposit->provider_amount_minor
        ) {
            Log::warning('PPayPros payment callback did not match the stored order.', [
                'deposit_id' => $deposit->id,
                'country' => $country['country_code'],
            ]);

            return response('order mismatch', 400);
        }

        DB::transaction(function () use ($deposit, $payload) {
            $lockedDeposit = Deposit::query()->lockForUpdate()->findOrFail($deposit->id);
            $state = (int) ($payload['state'] ?? -1);

            if ($state === 2 && $lockedDeposit->status !== 'approved') {
                $user = $lockedDeposit->user()->lockForUpdate()->firstOrFail();
                $credit = (float) $lockedDeposit->final_amount;
                $depositAmount = (float) $lockedDeposit->amount;
                if (!is_finite($credit) || !is_finite($depositAmount) || $credit <= 0 || $credit > $depositAmount) {
                    Log::warning('PPayPros reported a paid order with an invalid stored amount.', [
                        'deposit_id' => $lockedDeposit->id,
                    ]);
                    return;
                }

                $user->balance = (float) $user->balance + $credit;
                $user->save();

                $ledger = new \App\Models\UserLedger();
                $ledger->user_id = $user->id;
                $ledger->reason = 'payment_approved';
                $ledger->perticulation = 'PPayPros deposit approved';
                $ledger->amount = $credit;
                $ledger->debit = 0;
                $ledger->credit = $credit;
                $ledger->status = 'approved';
                $ledger->save();

                $lockedDeposit->status = 'approved';
                $lockedDeposit->provider_status = 'paid';
                $lockedDeposit->provider_error = null;
                $lockedDeposit->transaction_id = (string) ($payload['payOrderId'] ?? $lockedDeposit->transaction_id);
                $lockedDeposit->save();
            } elseif ($state === 3 && in_array($lockedDeposit->status, ['pending', 'inactive', 'failed'], true)) {
                $lockedDeposit->status = 'failed';
                $lockedDeposit->provider_status = 'failed';
                $lockedDeposit->provider_error = PpayprosClient::extractErrorReason($payload);
                $lockedDeposit->save();
            } elseif (!in_array($lockedDeposit->status, ['approved', 'rejected'], true)) {
                $lockedDeposit->provider_status = 'processing';
                $lockedDeposit->provider_error = null;
                $lockedDeposit->save();
            }
        });

        return response('success', 200)->header('Content-Type', 'text/plain');
    }

    public function payout(
        Request $request,
        PpayprosClient $client,
        PpayprosWithdrawalStatusService $statusService
    ) {
        $payload = $request->all();
        $country = $client->countryForCallback($payload);

        if (!$country || !PpayprosClient::verifySignature($payload, (string) $country['private_key'])) {
            return response('invalid signature', 400);
        }

        $merchantOrderNo = (string) ($payload['mchOrderNo'] ?? '');
        $withdrawal = \App\Models\Withdrawal::query()
            ->where('provider', 'ppaypros')
            ->where('provider_order_id', $merchantOrderNo)
            ->first();

        if (!$withdrawal) {
            return response('order not found', 404);
        }

        try {
            $statusService->apply(
                (int) $withdrawal->id,
                (string) $country['country_code'],
                $payload,
                PpayprosClient::extractErrorReason($payload)
            );
        } catch (Throwable $exception) {
            Log::warning('PPayPros payout callback could not be applied.', [
                'withdrawal_id' => $withdrawal->id,
                'country' => $country['country_code'],
            ]);

            return response('order mismatch', 400);
        }

        return response('success', 200)->header('Content-Type', 'text/plain');
    }
}
