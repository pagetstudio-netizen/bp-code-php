<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\Ppaypros\PpayprosPaymentStatusService;
use Illuminate\Support\Facades\Log;
use Throwable;

class PpayprosDepositController extends Controller
{
    public function check(
        int $id,
        PpayprosClient $client,
        PpayprosPaymentStatusService $statusService
    ) {
        $deposit = Deposit::query()->findOrFail($id);

        if ($deposit->provider !== 'ppaypros' || !in_array($deposit->status, ['pending', 'inactive', 'failed', 'processing'], true)) {
            return back()->with('error', 'Seul un dépôt PPayPros en attente ou échoué peut être vérifié.');
        }

        $countryCode = strtoupper((string) $deposit->provider_country);
        if (
            $countryCode === ''
            || !filled($deposit->provider_order_id)
            || !$client->isConfigured($countryCode)
        ) {
            return back()->with('error', 'Les références ou les identifiants PPayPros de ce dépôt sont incomplets.');
        }

        $orderReference = (string) $deposit->provider_order_id;
        $paymentReference = (string) $deposit->transaction_id;
        $query = filled($paymentReference) && $paymentReference !== $orderReference
            ? ['payOrderId' => $paymentReference]
            : ['mchOrderNo' => $orderReference];

        try {
            $response = $client->post('/api/pay/query', $countryCode, $query);
            $status = $statusService->apply(
                $deposit->id,
                $countryCode,
                $response['data'] ?? [],
                $response['provider_error'] ?? null
            );

            if ($status === 'approved') {
                return back()->with('success', 'PPayPros confirme le paiement. Le solde a été crédité une seule fois.');
            }
            $deposit->refresh();
            if (in_array($deposit->provider_status, ['failed', 'cancelled', 'refunded', 'closed'], true)) {
                return back()->with('success', 'PPayPros indique que le paiement a échoué ou a été annulé.');
            }

            return back()->with('success', 'Le statut PPayPros a été actualisé : le paiement est toujours en cours.');
        } catch (Throwable $exception) {
            Log::warning('PPayPros deposit status check failed.', [
                'deposit_id' => $deposit->id,
                'country' => $countryCode,
            ]);
            $deposit->refresh();
            if ($deposit->status !== 'approved') {
                $deposit->provider_error = PpayprosClient::failureDetail($exception);
                $deposit->save();
            }

            return back()->with('error', 'Le statut PPayPros n’a pas pu être vérifié. Réessayez plus tard.');
        }
    }
}
