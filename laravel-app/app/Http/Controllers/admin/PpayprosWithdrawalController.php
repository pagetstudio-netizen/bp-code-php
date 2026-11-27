<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\Ppaypros\PpayprosWithdrawalStatusService;
use App\Services\WithdrawalOperatorCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PpayprosWithdrawalController extends Controller
{
    public function sendOrCheck(
        Request $request,
        int $id,
        PpayprosClient $client,
        PpayprosWithdrawalStatusService $statusService,
        WithdrawalOperatorCatalog $operatorCatalog
    ) {
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $withdrawal = Withdrawal::with('user')->findOrFail($id);

        if (
            $withdrawal->provider === 'ppaypros'
            && in_array($withdrawal->status, ['pending', 'processing'], true)
        ) {
            if (!filled($withdrawal->provider_order_id)) {
                return redirect()->back()->with('error', 'La référence de commande PPayPros est manquante.');
            }

            return $this->checkExisting($withdrawal, $client, $statusService);
        }

        if ($withdrawal->status !== 'pending' || $withdrawal->provider_order_id) {
            return redirect()->back()->with('error', 'Cette demande ne peut plus être envoyée à PPayPros.');
        }

        $user = $withdrawal->user;
        $countryCode = $client->countryCodeForPhoneCode($user->phone_code ?? null);

        if (!$countryCode || !$client->isConfigured($countryCode)) {
            return redirect()->back()->with('error', 'Les identifiants PPayPros du pays de ce compte ne sont pas configurés.');
        }

        $country = $client->country($countryCode);
        $accountInfo = json_decode((string) $withdrawal->account_info, true) ?: [];
        $operatorCode = (string) ($accountInfo['bank_code'] ?? $user->gateway_method ?? '');
        $operator = $operatorCatalog->findForCountryAndCode($countryCode, $operatorCode);
        $accountCode = $operator['provider_code'] ?? null;
        $accountNumber = trim((string) ($accountInfo['bank_account'] ?? $withdrawal->number ?? ''));
        $accountName = trim((string) ($accountInfo['full_name'] ?? $user->realname ?? $user->name ?? ''));
        $accountEmail = trim((string) $user->email);
        $accountPhone = $this->internationalPhone((string) ($user->phone_code ?? ''), (string) ($user->phone ?? ''));

        if (!$accountCode || $accountNumber === '' || $accountName === '' || !filter_var($accountEmail, FILTER_VALIDATE_EMAIL) || $accountPhone === '') {
            return redirect()->back()->with('error', $operator
                ? 'Les informations du bénéficiaire ne sont pas complètes pour PPayPros.'
                : 'L’opérateur de ce compte n’est plus disponible dans ce pays. Choisissez un autre moyen avant tout nouvel envoi.');
        }

        $amountFcfa = (int) round(usd_to_fcfa((float) $withdrawal->final_amount));
        $amountMinor = PpayprosClient::amountToMinorUnits($amountFcfa);
        if ($amountMinor < 1) {
            return redirect()->back()->with('error', 'Le montant du retrait est invalide.');
        }

        $merchantOrderNo = 'WD' . str_pad((string) $withdrawal->id, 20, '0', STR_PAD_LEFT);
        $reserved = DB::transaction(function () use ($id, $countryCode, $amountMinor, $merchantOrderNo) {
            $locked = Withdrawal::query()->lockForUpdate()->findOrFail($id);

            if ($locked->status !== 'pending' || $locked->provider_order_id) {
                return false;
            }

            $locked->provider = 'ppaypros';
            $locked->provider_country = $countryCode;
            $locked->provider_amount_minor = $amountMinor;
            $locked->provider_order_id = $merchantOrderNo;
            $locked->provider_status = 'submitting';
            $locked->status = 'processing';
            $locked->save();

            return true;
        });

        if (!$reserved) {
            return redirect()->back()->with('error', 'Cette demande est déjà en cours de traitement.');
        }

        try {
            $response = $client->post('/api/payout/pay', $countryCode, [
                'mchOrderNo' => $merchantOrderNo,
                'amount' => $amountMinor,
                'entryType' => $country['payout_entry_type'],
                'accountNo' => $accountNumber,
                'accountCode' => $accountCode,
                'bankName' => (string) ($accountInfo['bank_name'] ?? $user->bank_name ?? ''),
                'accountName' => $accountName,
                'accountEmail' => $accountEmail,
                'accountPhone' => $accountPhone,
                'notifyUrl' => route('api.ppaypros.payout-callback'),
                'extParam' => 'withdrawal:' . $withdrawal->id,
            ]);

            $statusService->apply(
                $withdrawal->id,
                $countryCode,
                $response['data'] ?? [],
                $response['provider_error'] ?? null
            );

            return redirect()->back()->with('success', 'La demande a été envoyée à PPayPros. Son statut sera confirmé par notification ou vérification.');
        } catch (Throwable $exception) {
            Log::warning('PPayPros payout submission needs status verification.', [
                'withdrawal_id' => $withdrawal->id,
                'country' => $countryCode,
            ]);

            DB::transaction(function () use ($withdrawal, $exception) {
                $locked = Withdrawal::query()->lockForUpdate()->find($withdrawal->id);
                if ($locked && $locked->status === 'processing') {
                    $locked->provider_status = 'unknown';
                    $locked->provider_error = PpayprosClient::failureDetail($exception);
                    $locked->save();
                }
            });

            return redirect()->back()->with('error', 'PPayPros n’a pas confirmé le résultat. Utilisez « Vérifier PPayPro » avant toute nouvelle action.');
        }
    }

    private function checkExisting(
        Withdrawal $withdrawal,
        PpayprosClient $client,
        PpayprosWithdrawalStatusService $statusService
    ) {
        $countryCode = (string) $withdrawal->provider_country;

        try {
            $query = [
                'mchOrderNo' => (string) $withdrawal->provider_order_id,
            ];
            if (filled($withdrawal->provider_transfer_id)) {
                $query['transferId'] = (string) $withdrawal->provider_transfer_id;
            }

            $response = $client->post('/api/payout/query', $countryCode, $query);
            $statusService->apply(
                (int) $withdrawal->id,
                $countryCode,
                $response['data'] ?? [],
                $response['provider_error'] ?? null
            );

            return redirect()->back()->with('success', 'Le statut PPayPros a été actualisé.');
        } catch (Throwable $exception) {
            Log::warning('PPayPros payout status check failed.', [
                'withdrawal_id' => $withdrawal->id,
                'country' => $countryCode,
            ]);
            $withdrawal->refresh();
            if ($withdrawal->status !== 'approved') {
                $withdrawal->provider_error = PpayprosClient::failureDetail($exception);
                $withdrawal->save();
            }

            return redirect()->back()->with('error', 'Le statut PPayPros n’est pas encore disponible. Réessayez plus tard.');
        }
    }

    private function internationalPhone(string $phoneCode, string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        $prefixDigits = preg_replace('/\D+/', '', $phoneCode) ?? '';
        if ($prefixDigits !== '' && str_starts_with($digits, $prefixDigits)) {
            return '+' . $digits;
        }

        return $phoneCode . $digits;
    }
}
