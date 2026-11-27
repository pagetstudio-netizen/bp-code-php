<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\AdminPpayprosPayout;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\WithdrawalOperatorCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class AdminPpayprosFundsController extends Controller
{
    public function balance(Request $request, PpayprosClient $client)
    {
        $request->validate([
            'country_code' => ['required', 'string', Rule::in(array_keys(config('ppaypros.countries', [])))],
        ]);
        $countryCode = strtoupper($request->string('country_code')->toString());

        if (!$client->isConfigured($countryCode)) {
            return back()->with('error', 'Les identifiants PPayPros de ce pays ne sont pas configurés.');
        }

        try {
            $response = $client->payoutBalance($countryCode);
            $data = $response['data'] ?? [];

            if (!is_numeric($data['balance'] ?? null) || !is_numeric($data['payoutBalance'] ?? null)) {
                throw new \RuntimeException('La réponse ne contient pas les soldes entrants et sortants attendus.');
            }

            return back()->with('ppaypros_balance_result', [
                'country_code' => $countryCode,
                'checked_at' => now()->format('d/m/Y H:i:s'),
                'balance_minor' => (int) $data['balance'],
                'payout_balance_minor' => (int) $data['payoutBalance'],
                'agent_balance_minor' => is_numeric($data['agentBalance'] ?? null)
                    ? (int) $data['agentBalance']
                    : null,
            ])->with('success', 'Le solde PPayPros de ' . config('ppaypros.countries.' . $countryCode . '.name') . ' a été actualisé.');
        } catch (Throwable $exception) {
            Log::warning('PPayPros payout balance query failed.', ['country' => $countryCode]);

            return back()->with('error', PpayprosClient::failureDetail($exception));
        }
    }

    public function send(Request $request, PpayprosClient $client, WithdrawalOperatorCatalog $operatorCatalog)
    {
        if (!Schema::hasTable('admin_ppaypros_payouts')) {
            return back()->with('error', 'La migration de l’historique des virements doit être appliquée avant tout envoi.');
        }

        $countryCodes = array_keys(config('ppaypros.countries', []));
        $validated = $request->validate([
            'request_token' => ['required', 'uuid'],
            'country_code' => ['required', 'string', Rule::in($countryCodes)],
            'operator_code' => ['required', 'string', 'max:64'],
            'amount_fcfa' => ['required', 'integer', 'min:1'],
            'account_no' => ['required', 'string', 'max:64'],
            'account_name' => ['required', 'string', 'max:64'],
            'account_email' => ['required', 'email', 'max:64'],
            'account_phone' => ['required', 'string', 'regex:/^\\+?[1-9][0-9]{7,14}$/'],
            'bank_name' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:160'],
            'confirmed' => ['accepted'],
        ]);
        $countryCode = strtoupper($validated['country_code']);

        if (!$client->isConfigured($countryCode)) {
            return back()->withInput()->with('error', 'Les identifiants PPayPros de ce pays ne sont pas configurés.');
        }

        $country = $client->country($countryCode);
        $operatorCode = $validated['operator_code'];
        $operator = $operatorCatalog->findForCountryAndCode($countryCode, $operatorCode);
        $operatorName = $operator['name'] ?? null;
        $accountCode = $operator['provider_code'] ?? null;

        if (!$operatorName || !$accountCode) {
            return back()->withInput()->with('error', 'Cet opérateur n’est pas disponible pour le pays sélectionné.');
        }

        $amountFcfa = (int) $validated['amount_fcfa'];
        $amountMinor = PpayprosClient::amountToMinorUnits($amountFcfa);
        if ($amountMinor < 1 || $amountMinor > 2147483647) {
            return back()->withInput()->with('error', 'Le montant dépasse la limite acceptée par l’API PPayPros.');
        }

        $requestToken = $validated['request_token'];
        if (AdminPpayprosPayout::query()->where('request_token', $requestToken)->exists()) {
            return back()->with('error', 'Ce formulaire a déjà été soumis. Consultez son statut avant toute nouvelle opération.');
        }

        $record = null;
        try {
            $record = DB::transaction(function () use (
                $requestToken,
                $countryCode,
                $operatorCode,
                $operatorName,
                $country,
                $amountFcfa,
                $amountMinor,
                $validated
            ) {
                return AdminPpayprosPayout::query()->create([
                    'request_token' => $requestToken,
                    'merchant_order_id' => $this->merchantOrderNumber(),
                    'country_code' => $countryCode,
                    'operator_code' => $operatorCode,
                    'operator_name' => $operatorName,
                    'recipient_name' => trim($validated['account_name']),
                    'recipient_number_masked' => $this->maskAccountNumber($validated['account_no']),
                    'note' => filled($validated['note'] ?? null) ? trim($validated['note']) : null,
                    'entry_type' => (string) $country['payout_entry_type'],
                    'amount_fcfa' => $amountFcfa,
                    'amount_minor' => $amountMinor,
                    'status' => 'submitting',
                    'initiated_by' => auth('admin')->id(),
                ]);
            });
        } catch (Throwable $exception) {
            $existing = AdminPpayprosPayout::query()->where('request_token', $requestToken)->first();
            if ($existing) {
                return back()->with('error', 'Ce formulaire a déjà été soumis. Référence : ' . $existing->merchant_order_id);
            }

            throw $exception;
        }

        try {
            $response = $client->post('/api/payout/pay', $countryCode, [
                'mchOrderNo' => $record->merchant_order_id,
                'amount' => $amountMinor,
                'entryType' => $country['payout_entry_type'],
                'accountNo' => trim($validated['account_no']),
                'accountCode' => $accountCode,
                'bankName' => trim((string) ($validated['bank_name'] ?? '')),
                'accountName' => trim($validated['account_name']),
                'accountEmail' => trim($validated['account_email']),
                'accountPhone' => trim($validated['account_phone']),
                'notifyUrl' => route('api.ppaypros.payout-callback'),
                'extParam' => 'admin-funds-payout:' . $record->id,
            ]);

            $this->applyProviderData($record, $response['data'] ?? []);

            return back()->with('success', 'La demande de virement a été envoyée. Référence marchande : ' . $record->merchant_order_id . '. Vérifiez son statut avant toute autre action.');
        } catch (Throwable $exception) {
            $record->status = 'unknown';
            $record->provider_error = PpayprosClient::failureDetail($exception);
            $record->save();
            Log::warning('PPayPros treasury payout needs status verification.', [
                'payout_id' => $record->id,
                'country' => $countryCode,
            ]);

            return back()->with('error', 'Le résultat du virement n’est pas confirmé. Vérifiez son statut avec la référence ' . $record->merchant_order_id . ' avant de réessayer.');
        }
    }

    public function check(AdminPpayprosPayout $payout, PpayprosClient $client)
    {
        if (!Schema::hasTable('admin_ppaypros_payouts')) {
            return back()->with('error', 'La migration de l’historique des virements doit être appliquée avant la vérification.');
        }

        if ($payout->status === 'paid') {
            return back()->with('success', 'Ce virement est déjà confirmé comme payé.');
        }

        try {
            $response = $client->post('/api/payout/query', $payout->country_code, [
                'mchOrderNo' => $payout->merchant_order_id,
            ]);
            $data = $response['data'] ?? [];

            if (
                filled($data['mchOrderNo'] ?? null)
                && !hash_equals($payout->merchant_order_id, (string) $data['mchOrderNo'])
            ) {
                throw new \RuntimeException('La référence retournée ne correspond pas à cette opération.');
            }

            $this->applyProviderData($payout, $data);

            return back()->with('success', 'Le statut PPayPros a été actualisé pour ' . $payout->merchant_order_id . '.');
        } catch (Throwable $exception) {
            $payout->provider_error = PpayprosClient::failureDetail($exception);
            $payout->save();
            Log::warning('PPayPros treasury payout status check failed.', [
                'payout_id' => $payout->id,
                'country' => $payout->country_code,
            ]);

            return back()->with('error', 'Le statut du virement n’a pas pu être confirmé. Réessayez la vérification, sans renvoyer la demande.');
        }
    }

    private function applyProviderData(AdminPpayprosPayout $payout, array $data): void
    {
        if (filled($data['transferId'] ?? null)) {
            $payout->transfer_id = (string) $data['transferId'];
        }

        $state = filter_var($data['state'] ?? null, FILTER_VALIDATE_INT);
        $payout->provider_state = $state === false ? null : $state;
        $payout->status = match ($state) {
            0 => 'pending',
            1 => 'processing',
            2 => 'paid',
            3 => 'failed',
            4 => 'closed',
            default => 'unknown',
        };
        $payout->received_amount_minor = is_numeric($data['amount'] ?? null)
            ? (int) $data['amount']
            : $payout->received_amount_minor;
        $payout->fee_amount_minor = is_numeric($data['mchFeeAmount'] ?? null)
            ? (int) $data['mchFeeAmount']
            : $payout->fee_amount_minor;
        $payout->total_amount_minor = is_numeric($data['amountTo'] ?? null)
            ? (int) $data['amountTo']
            : $payout->total_amount_minor;
        $payout->provider_voucher = filled($data['voucher'] ?? null)
            ? PpayprosClient::sanitizeProviderMessage((string) $data['voucher'])
            : $payout->provider_voucher;
        $payout->provider_error = in_array($state, [3, 4], true)
            ? (PpayprosClient::extractErrorReason($data) ?? 'Le fournisseur a confirmé que ce virement a échoué ou a été clôturé.')
            : null;
        $payout->save();
    }

    private function merchantOrderNumber(): string
    {
        return 'AF' . now()->format('ymdHis') . strtoupper(Str::random(8));
    }

    private function maskAccountNumber(string $accountNumber): string
    {
        $compact = preg_replace('/\\s+/', '', trim($accountNumber)) ?? '';
        $visible = substr($compact, -4);

        return str_repeat('•', max(0, min(8, strlen($compact) - strlen($visible)))) . $visible;
    }
}
