<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Deposit;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\PaymentCountry;
use Carbon\Carbon;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\DirectReferralInvestmentGate;
use Illuminate\Support\Facades\Schema;


class WithdrawController extends Controller
{
    public function withdraw()
    {
        $user = \auth()->user();
        if ($user->gateway_method && $user->gateway_address) {
            $inviteGateBlocked = app(DirectReferralInvestmentGate::class)->isBlocked($user);

            return view('app.main.withdraw.index', [
                'withdrawalsBlocked' => (bool) ($user->withdrawals_blocked ?? false) || $inviteGateBlocked,
                'withdrawalBlockReason' => $inviteGateBlocked ? null : ($user->withdrawal_block_reason ?? null),
                'withdrawalInviteBlocked' => $inviteGateBlocked,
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
            'trade_password' => ['required', 'string', 'max:255'],
        ]);
        if (!filled($user->trx_password) || !Hash::check($data['trade_password'], $user->trx_password)) {
            return redirect()->back()->with('error', 'Mot de passe de transaction incorrect ou non configuré.');
        }

        $registeredCountry = app(PpayprosClient::class)
            ->countryCodeForPhoneCode($user->phone_code ?? null);
        if (
            Schema::hasTable('payment_countries')
            && (!$registeredCountry || !PaymentCountry::where('country_code', $registeredCountry)->where('is_active', true)->exists())
        ) {
            return redirect()->back()->with('error', 'Les retraits sont temporairement indisponibles dans le pays de votre compte.');
        }

        $amount = round((float) fcfa_to_usd($data['amount']), 2);
        $setting = Setting::first();
        if (!$setting || (int) $setting->open_transfer !== 1) {
            return redirect()->back()->with('error', 'Service de retrait indisponible pour le moment.');
        }
        if (!Purchase::where('user_id', $user->id)->exists()) {
            return redirect()->back()->with('error', 'Vous devez effectuer un investissement avant un retrait.');
        }

        $paymentMethodQuery = PaymentMethod::where('tag', $setting->auto_transfer_default)
            ->where('status', 'active');
        if (Schema::hasColumn('payment_methods', 'country_code')) {
            $registeredCountry
                ? $paymentMethodQuery->where('country_code', $registeredCountry)
                : $paymentMethodQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'operation_type')) {
            $paymentMethodQuery->whereIn('operation_type', ['withdrawal', 'both']);
        }
        $paymentMethod = $paymentMethodQuery->first();
        if (!$paymentMethod) {
            return redirect()->back()->with('error', 'Aucun moyen de retrait n’est disponible pour votre pays.');
        }

        $minimum = max(0, (float) setting('minimum_withdraw'));
        $maximum = max(0, (float) setting('maximum_withdraw'));
        if ($amount < $minimum || ($maximum > 0 && $amount > $maximum)) {
            return redirect()->back()->with('error', 'Le montant ne respecte pas les limites de retrait.');
        }

        $chargeRate = max(0, min(100, (float) setting('withdraw_charge')));
        $charge = round($amount * $chargeRate / 100, 2);
        $finalAmount = round($amount - $charge, 2);
        if ($amount <= 0 || $finalAmount <= 0) {
            return redirect()->back()->with('error', 'Le montant du retrait est invalide.');
        }

        $result = DB::transaction(function () use ($request, $data, $amount, $charge, $finalAmount, $paymentMethod) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (
                (bool) ($lockedUser->withdrawals_blocked ?? false)
                || app(DirectReferralInvestmentGate::class)->isBlocked($lockedUser)
                || !Hash::check($data['trade_password'], (string) $lockedUser->trx_password)
            ) {
                return 'blocked';
            }
            if ($amount > (float) $lockedUser->income) {
                return 'insufficient';
            }

            $lockedUser->income = round((float) $lockedUser->income - $amount, 2);
            $lockedUser->save();

            $withdrawal = new Withdrawal();
            $withdrawal->user_id = $lockedUser->id;
            $withdrawal->payment_method_id = $paymentMethod->id;
            $withdrawal->method_name = $paymentMethod->name;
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
            $ledger->date = now();
            $ledger->save();

            return 'created';
        }, 3);

        if ($result === 'blocked') {
            return redirect()->back()->with('error', 'Vérifiez votre mot de passe ou contactez le support.');
        }
        if ($result !== 'created') {
            return redirect()->back()->with('error', 'Solde de retrait insuffisant.');
        }

        return redirect()->back()->with('success', 'Demande enregistrée et en attente de validation par le panel administrateur.');
    }

    public function withdrawPreview()
    {
        $withdraws = Withdrawal::with('payment_method')->where('user_id', Auth::id())->orderByDesc('id')->get();
        return view('app.main.withdraw.withdraw-preview', compact('withdraws'));
    }
}
