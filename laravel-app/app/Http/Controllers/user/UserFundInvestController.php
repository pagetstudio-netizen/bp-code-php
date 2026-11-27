<?php

namespace App\Http\Controllers\user;

use App\Models\Fund;
use App\Models\FundInvest;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UserFundInvestController extends Controller
{
    public function fund()
    {
        return view('app.main.fund');
    }

    public function myfund()
    {
        return view('app.main.myfund');
    }

    public function fund_confirmation($id)
    {
        $result = DB::transaction(function () use ($id) {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());
            $fund = Fund::query()->lockForUpdate()->find($id);

            if (!$fund) {
                return ['error' => 'Fund not found.'];
            }

            $amount = round((float) $fund->minimum_invest, 2);
            $validityDays = (int) $fund->validity;
            if ($amount <= 0 || $validityDays <= 0) {
                return ['error' => 'Fund configuration is invalid.'];
            }
            if ($amount > (float) $user->balance) {
                return ['error' => 'Insufficient balance.'];
            }

            $user->balance = round((float) $user->balance - $amount, 2);
            $user->save();

            $investment = new FundInvest();
            $investment->user_id = $user->id;
            $investment->fund_id = $fund->id;
            $investment->validity_expired = Carbon::now()->addDays($validityDays);
            $investment->price = $amount;
            $investment->return_amount = $fund->commission;
            $investment->status = 'active';
            $investment->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'invest_fund';
            $ledger->perticulation = 'Started fund investment';
            $ledger->amount = $amount;
            $ledger->debit = $amount;
            $ledger->status = 'approved';
            $ledger->date = Carbon::now();
            $ledger->save();

            return ['success' => true];
        }, 3);

        return isset($result['error'])
            ? redirect()->route('fund')->with('error', $result['error'])
            : redirect()->route('fund')->with('success', 'Start Streaming');
    }
}
