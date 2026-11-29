<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Deposit;
use App\Models\Setting;
use App\Models\PaymentCountry;
use Carbon\Carbon;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\DirectReferralInvestmentGate;
use App\Services\WithdrawalProductGate;
use App\Services\WithdrawalOperatorCatalog;
use Illuminate\Support\Facades\Schema;


class WithdrawController extends Controller
{
    public function withdraw()
    {
        $user = \auth()->user();
        if ($user->gateway_method && $user->gateway_address) {
            if (!app(WithdrawalOperatorCatalog::class)->findForPhoneAndCode(
                $user->phone_code ?? null,
                (string) $user->gateway_method
            )) {
                return redirect()->route('user.bank')
                    ->with('error', 'Votre opérateur de retrait n’est plus disponible. Choisissez un opérateur actuellement proposé.');
            }

            $inviteGateBlocked = app(DirectReferralInvestmentGate::class)->isBlocked($user);
            $setting = Setting::query()->first();
            $countryCode = app(PpayprosClient::class)->countryCodeForPhoneCode($user->phone_code ?? null);
            $schedule = $this->localizedWithdrawalSchedule(
                substr((string) ($setting->withdrawal_start_time ?? '11:00'), 0, 5),
                substr((string) ($setting->withdrawal_end_time ?? '17:00'), 0, 5),
                $countryCode
            );
            $minimumWithdraw = max(0, (float) ($setting->minimum_withdraw ?? 0));
            $maximumWithdraw = max(0, (float) ($setting->maximum_withdraw ?? 0));

            return view('app.main.withdraw.index', [
                'withdrawalsBlocked' => (bool) ($user->withdrawals_blocked ?? false) || $inviteGateBlocked,
                'withdrawalBlockReason' => $inviteGateBlocked ? null : ($user->withdrawal_block_reason ?? null),
                'withdrawalInviteBlocked' => $inviteGateBlocked,
                'withdrawalRules' => [
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time'],
                    'timezone_label' => $schedule['timezone_label'],
                    'daily_limit' => max(1, (int) ($setting->withdrawal_daily_limit ?? 1)),
                    'minimum_fcfa' => (int) round($minimumWithdraw),
                    'maximum_fcfa' => $maximumWithdraw > 0 ? (int) round($maximumWithdraw) : 0,
                    'fee_percent' => max(0, min(100, (float) ($setting->withdraw_charge ?? 0))),
                ],
            ]);
        } else {
            return redirect()->route('user.bank')->with('success', 'First created bank account');
        }

    }

    public function withdrawRequest(Request $request)
    {
        $user = $request->user();
        if ((bool) ($user->withdrawals_blocked ?? false)) {
            return redirect()->back()->with('error', 'Les retraits de ce compte sont temporairement suspendus. Contactez le support.');
        }
        if (app(DirectReferralInvestmentGate::class)->isBlocked($user)) {
            return redirect()->back()->with('error', 'Invitez un membre direct qui investit dans un produit avant de demander un retrait.');
        }
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
        ]);

        $registeredCountry = app(PpayprosClient::class)
            ->countryCodeForPhoneCode($user->phone_code ?? null);
        $operatorCatalog = app(WithdrawalOperatorCatalog::class);
        if (!$operatorCatalog->findForPhoneAndCode($user->phone_code ?? null, (string) $user->gateway_method)) {
            return redirect()->route('user.bank')
                ->with('error', 'Votre opérateur de retrait n’est plus disponible. Choisissez un opérateur actuellement proposé.');
        }
        if (
            Schema::hasTable('payment_countries')
            && (!$registeredCountry || !PaymentCountry::where('country_code', $registeredCountry)->where('is_active', true)->exists())
        ) {
            return redirect()->back()->with('error', 'Les retraits sont temporairement indisponibles dans le pays de votre compte.');
        }
        if (app(WithdrawalProductGate::class)->isBlocked($user)) {
            return redirect()->back()->with('error', WithdrawalProductGate::BLOCKED_MESSAGE);
        }

        $amount = round((float) $data['amount'], 4);
        $setting = Setting::first();
        if (!$setting || ($setting->w_time_status ?? 'inactive') !== 'active') {
            return redirect()->back()->with('error', 'Service de retrait indisponible pour le moment.');
        }
        $withdrawalStartTime = substr((string) ($setting->withdrawal_start_time ?? '11:00'), 0, 5);
        $withdrawalEndTime = substr((string) ($setting->withdrawal_end_time ?? '17:00'), 0, 5);
        $countrySchedule = $this->localizedWithdrawalSchedule(
            $withdrawalStartTime,
            $withdrawalEndTime,
            $registeredCountry
        );
        $withdrawalStartTime = $countrySchedule['start_time'];
        $withdrawalEndTime = $countrySchedule['end_time'];
        $withdrawalTimezone = $countrySchedule['timezone'];
        $withdrawalTimezoneLabel = $countrySchedule['timezone_label'];
        $withdrawalDailyLimit = max(1, (int) ($setting->withdrawal_daily_limit ?? 1));
        $paymentMethodQuery = PaymentMethod::where('status', 'active');
        if (Schema::hasColumn('payment_methods', 'country_code')) {
            $registeredCountry
                ? $paymentMethodQuery->where('country_code', $registeredCountry)
                : $paymentMethodQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'operation_type')) {
            $paymentMethodQuery->whereIn('operation_type', ['withdrawal', 'both']);
        }
        $preferredTag = $setting->auto_transfer_default ?? null;
        if (filled($preferredTag)) {
            $preferredMethod = (clone $paymentMethodQuery)->where('tag', $preferredTag)->first();
        } else {
            $preferredMethod = null;
        }
        $paymentMethod = $preferredMethod ?: $paymentMethodQuery->orderBy('id')->first();

        $minimum = max(0, (float) $setting->minimum_withdraw);
        $maximum = max(0, (float) $setting->maximum_withdraw);
        if ($amount < $minimum || ($maximum > 0 && $amount > $maximum)) {
            return redirect()->back()->with('error', 'Le montant ne respecte pas les limites de retrait.');
        }

        $chargeRate = max(0, min(100, (float) $setting->withdraw_charge));
        $charge = round($amount * $chargeRate / 100, 2);
        $finalAmount = round($amount - $charge, 2);
        if ($amount <= 0 || $finalAmount <= 0) {
            return redirect()->back()->with('error', 'Le montant du retrait est invalide.');
        }

        $result = DB::transaction(function () use (
            $request,
            $amount,
            $charge,
            $finalAmount,
            $paymentMethod,
            $withdrawalStartTime,
            $withdrawalEndTime,
            $withdrawalDailyLimit,
            $withdrawalTimezone,
            $operatorCatalog
        ) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (!$operatorCatalog->findForPhoneAndCode(
                $lockedUser->phone_code ?? null,
                (string) $lockedUser->gateway_method
            )) {
                return 'operator_unavailable';
            }
            if (
                (bool) ($lockedUser->withdrawals_blocked ?? false)
                || app(DirectReferralInvestmentGate::class)->isBlocked($lockedUser)
            ) {
                return 'blocked';
            }
            if (app(WithdrawalProductGate::class)->isBlocked($lockedUser, true)) {
                return 'product_required';
            }

            $localNow = Carbon::now($withdrawalTimezone);
            $currentTime = $localNow->format('H:i');
            if ($currentTime < $withdrawalStartTime || $currentTime >= $withdrawalEndTime) {
                return 'outside_hours';
            }

            $databaseTimezone = config('app.timezone', 'UTC');
            $dayStart = $localNow->copy()->startOfDay()->setTimezone($databaseTimezone);
            $dayEnd = $localNow->copy()->endOfDay()->setTimezone($databaseTimezone);
            $withdrawalsToday = Withdrawal::query()
                ->where('user_id', $lockedUser->id)
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->count();
            if ($withdrawalsToday >= $withdrawalDailyLimit) {
                return 'daily_limit';
            }

            if ($amount > (float) $lockedUser->balance) {
                return 'insufficient';
            }

            $lockedUser->balance = round((float) $lockedUser->balance - $amount, 2);
            $lockedUser->save();

            $withdrawal = new Withdrawal();
            $withdrawal->user_id = $lockedUser->id;
            $withdrawal->payment_method_id = $paymentMethod?->id;
            $withdrawal->method_name = $paymentMethod?->name
                ?: ($lockedUser->bank_name ?: 'Retrait mobile');
            $withdrawal->account_info = json_encode([
                'bank_account' => $lockedUser->gateway_address,
                'full_name' => $lockedUser->realname,
                'bank_name' => $lockedUser->bank_name,
                'bank_code' => $lockedUser->gateway_method,
            ], JSON_THROW_ON_ERROR);
            $withdrawal->number = $lockedUser->gateway_address;
            $withdrawal->amount = $amount;
            $withdrawal->charge = $charge;
            $withdrawal->oid = 'W-' . Str::uuid();
            $withdrawal->final_amount = $finalAmount;
            $withdrawal->status = 'pending';
            $withdrawal->save();

            $ledger = new UserLedger();
            $ledger->user_id = $lockedUser->id;
            $ledger->reason = 'withdraw_request';
            $ledger->perticulation = $lockedUser->bank_name . ' ' . $lockedUser->gateway_address;
            $ledger->amount = $amount;
            $ledger->debit = $amount;
            $ledger->credit = 0;
            $ledger->status = 'pending';
            $ledger->save();

            return 'created';
        }, 3);

        if ($result === 'blocked') {
            return redirect()->back()->with('error', 'Les retraits sont suspendus pour ce compte. Contactez le support.');
        }
        if ($result === 'operator_unavailable') {
            return redirect()->route('user.bank')
                ->with('error', 'Votre opérateur de retrait n’est plus disponible. Choisissez un opérateur actuellement proposé.');
        }
        if ($result === 'product_required') {
            return redirect()->back()->with('error', WithdrawalProductGate::BLOCKED_MESSAGE);
        }
        if ($result === 'outside_hours') {
            return redirect()->back()->with(
                'error',
                "Les retraits sont disponibles de {$withdrawalStartTime} à {$withdrawalEndTime} ({$withdrawalTimezoneLabel})."
            );
        }
        if ($result === 'daily_limit') {
            $dailyLimitMessage = $withdrawalDailyLimit === 1
                ? 'Une seule demande de retrait est autorisée par jour.'
                : "La limite est de {$withdrawalDailyLimit} demandes de retrait par jour.";
            return redirect()->back()->with(
                'error',
                $dailyLimitMessage
            );
        }
        if ($result !== 'created') {
            return redirect()->back()->with('error', 'Solde de retrait insuffisant.');
        }

        return redirect()->back()->with('success', 'Votre retrait a été effectué avec succès.');
    }

    public function withdrawPreview()
    {
        $withdraws = Withdrawal::with('payment_method')->where('user_id', Auth::id())->orderByDesc('id')->get();
        return view('app.main.withdraw_history', compact('withdraws'));
    }

    private function localizedWithdrawalSchedule(string $startTime, string $endTime, ?string $countryCode): array
    {
        $countryCode = strtoupper((string) $countryCode);
        $timezone = match ($countryCode) {
            'BJ' => 'Africa/Porto-Novo',
            'CM' => 'Africa/Douala',
            'CI' => 'Africa/Abidjan',
            default => 'Africa/Lome',
        };
        $timezoneLabel = match ($countryCode) {
            'BJ' => 'heure du Bénin',
            'CM' => 'heure du Cameroun',
            'CI' => 'heure de la Côte d’Ivoire',
            'TG' => 'heure du Togo',
            default => 'heure locale',
        };

        $toCountryTime = static fn (string $time): string => Carbon::createFromFormat(
            'H:i',
            $time,
            'Africa/Lome'
        )->setTimezone($timezone)->format('H:i');

        return [
            'start_time' => $toCountryTime($startTime),
            'end_time' => $toCountryTime($endTime),
            'timezone' => $timezone,
            'timezone_label' => $timezoneLabel,
        ];
    }
}
