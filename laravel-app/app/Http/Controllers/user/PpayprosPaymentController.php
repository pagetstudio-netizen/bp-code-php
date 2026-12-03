<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentCountry;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\Ppaypros\PpayprosPaymentStatusService;
use App\Services\PhoneNumberFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class PpayprosPaymentController extends Controller
{
    public function initiate(Request $request, PpayprosClient $client)
    {
        $validator = Validator::make($request->all(), [
            'country' => 'required|in:BJ,TG,CI,CM',
            'amount' => ['required', 'numeric', 'min:' . (int) config('currency.minimum_recharge_fcfa', 3000), 'regex:/^\d+$/'],
        ], [
            'amount.min' => 'Le dépôt minimum est de ' . number_format((int) config('currency.minimum_recharge_fcfa', 3000), 0, ',', ' ') . ' FCFA.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $user = $request->user();
        $countryCode = strtoupper((string) $request->input('country'));
        $country = $client->country($countryCode);

        if (
            Schema::hasTable('payment_countries')
            && !PaymentCountry::where('country_code', $countryCode)->where('is_active', true)->exists()
        ) {
            return redirect()->back()->with('error', 'Le canal de paiement de ce pays est temporairement désactivé.');
        }

        $accountCountryCode = $client->countryCodeForPhoneCode($user->phone_code ?? null);
        if ($accountCountryCode !== $countryCode) {
            return redirect()->back()->with('error', 'Choisissez le canal correspondant au pays de votre compte.');
        }

        if (!$client->isConfigured($countryCode)) {
            return redirect()->back()->with('error', 'Le paiement mobile n’est pas disponible pour le moment.');
        }

        $phone = $this->localPhone((string) ($user->phone ?? ''), (string) $country['phone_code']);
        if (!app(PhoneNumberFormat::class)->isValidForCountry($countryCode, $phone)) {
            return redirect()->back()->with('error', 'Le numéro de téléphone de votre compte ne correspond pas au format de ce pays.');
        }

        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Ajoutez une adresse e-mail valide à votre compte avant de déposer.');
        }

        $name = trim((string) ($user->realname ?: $user->name ?: $user->username));
        if ($name === '') {
            return redirect()->back()->with('error', 'Votre compte doit contenir un nom avant de déposer.');
        }

        $amountFcfa = (int) $request->input('amount');
        $amountMinor = PpayprosClient::amountToMinorUnits($amountFcfa);
        $storedAmountFcfa = $amountFcfa;

        if ($amountMinor < 1 || $storedAmountFcfa <= 0) {
            return redirect()->back()->with('error', 'Le montant du dépôt est invalide.');
        }

        $merchantOrderNo = 'PP' . Str::upper(Str::random(30));
        $deposit = new Deposit();
        $deposit->user_id = $user->id;
        $deposit->method_name = 'Paiement mobile - ' . $country['name'];
        $deposit->method_number = $phone;
        $deposit->order_id = $merchantOrderNo;
        $deposit->transaction_id = $merchantOrderNo;
        $deposit->number = $phone;
        $deposit->amount = $storedAmountFcfa;
        $deposit->final_amount = $storedAmountFcfa;
        $deposit->date = now()->format('d-m-Y H:i:s');
        $deposit->status = 'pending';
        $deposit->provider = 'ppaypros';
        $deposit->provider_country = $countryCode;
        $deposit->provider_amount_minor = $amountMinor;
        $deposit->provider_order_id = $merchantOrderNo;
        $deposit->provider_status = 'creating';
        $deposit->save();

        $parameters = [
            'mchOrderNo' => $merchantOrderNo,
            'amount' => $amountMinor,
            'customerName' => $name,
            'customerEmail' => $user->email,
            'customerPhone' => $phone,
            'wayCode' => $country['way_code'],
            'notifyUrl' => route('api.ppaypros.payment-callback'),
            'returnUrl' => route('user.recharge'),
        ];

        // PayIN documentation requires the CI payer wallet in extParam as well.
        if ($countryCode === 'CI') {
            $parameters['extParam'] = $phone;
        }

        try {
            $response = $client->post('/api/pay/pay', $countryCode, $parameters);
        } catch (Throwable $exception) {
            $deposit->provider_status = 'unknown';
            $deposit->provider_error = PpayprosClient::failureDetail($exception);
            $deposit->save();
            Log::warning('PPayPros payment initiation could not be confirmed.', [
                'deposit_id' => $deposit->id,
                'country' => $countryCode,
            ]);

            return redirect()->route('user.recharge')
                ->with('error', 'Le statut du paiement n’a pas pu être confirmé. Vérifiez votre historique avant de relancer un dépôt.');
        }

        $data = $response['data'] ?? [];
        if (($data['mchOrderNo'] ?? null) !== $merchantOrderNo) {
            $deposit->provider_status = 'invalid_response';
            $deposit->provider_error = 'La référence de commande retournée par le fournisseur ne correspond pas à la demande.';
            $deposit->save();

            return redirect()->route('user.recharge')
                ->with('error', 'Le service de paiement a retourné une référence inattendue.');
        }

        $payUrl = (string) ($data['payData'] ?? '');
        $payDataType = (string) ($data['payDataType'] ?? '');
        $urlScheme = strtolower((string) parse_url($payUrl, PHP_URL_SCHEME));

        $deposit->transaction_id = (string) ($data['payOrderId'] ?? $merchantOrderNo);
        $deposit->provider_status = $this->paymentStateLabel($data['orderState'] ?? null);
        $deposit->provider_error = $response['provider_error'] ?? null;
        $deposit->provider_pay_url = $payUrl !== '' ? $payUrl : null;
        $deposit->save();

        if (
            !in_array($payDataType, ['payUrl', 'codeUrl'], true)
            || !filter_var($payUrl, FILTER_VALIDATE_URL)
            || !in_array($urlScheme, ['https', 'http'], true)
        ) {
            $providerRejected = PpayprosPaymentStatusService::isProviderRejected($deposit->provider_status);
            if ($providerRejected) {
                $deposit->status = 'failed';
            }

            if (!filled($deposit->provider_error)) {
                $deposit->provider_error = $providerRejected
                    ? 'Le fournisseur a signalé un échec sans motif exploitable.'
                    : 'Le fournisseur n’a pas retourné de lien de paiement utilisable.';
            }
            $deposit->save();

            $errorMessage = $providerRejected
                ? 'Le fournisseur a signalé un échec et n’a pas créé de lien de paiement. Aucun paiement n’a été confirmé.'
                : 'Le fournisseur n’a pas retourné de lien de paiement utilisable. La commande reste en attente de vérification.';

            return redirect()->route('user.recharge')
                ->with('error', $errorMessage);
        }

        return redirect()->away($payUrl);
    }

    private function localPhone(string $phone, string $phoneCode): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $countryDigits = preg_replace('/\D+/', '', $phoneCode) ?? '';

        if ($countryDigits !== '' && str_starts_with($digits, $countryDigits) && strlen($digits) > 10) {
            $digits = substr($digits, strlen($countryDigits));
        }

        return $digits;
    }

    private function paymentStateLabel($state): string
    {
        return match ((int) $state) {
            2 => 'paid',
            3 => 'failed',
            4 => 'cancelled',
            5 => 'refunded',
            6 => 'closed',
            7 => 'settlement_pending',
            default => 'pending',
        };
    }
}
