<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Bonus;
use App\Models\BonusLedger;
use App\Models\User;
use App\Models\UserLedger; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SpinController extends Controller
{
    public function spin()
    {
        return view('app.main.spin.index');
    }

    public function spin_history()
    {
        return view('app.main.spin_history');
    }

    public function spinCodeChecker(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bonus_code' => ['required', 'string', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Code invalid.'], 422);
        }

        $code = $request->bonus_code;
        $bonus = Bonus::where('status', 'active')->first();
        $user = Auth::user();
        if ($bonus) {
            if ($code == $bonus->code) {
                //Check this bonus use this user.
                $checkBonusUses = BonusLedger::where('bonus_id',$bonus->id )->where('user_id', $user->id)->first();
                if ($checkBonusUses){
                    return response()->json(['status' => false, 'message' => 'Invalid Code.']);
                }
                if ($bonus->counter < $bonus->set_service_counter) {
                    return response()->json(['status' => true, 'message' => 'Starting...' ]);
                } else {
                    return response()->json(['status' => false, 'message' => 'targeted fulfil.']);
                }
            } else {
                return response()->json(['status' => false, 'message' => 'Code invalid.']);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Not available.']);
        }
    }



    public function submitspinamount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bonus_code' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Invalid request.'], 422);
        }

        $result = DB::transaction(function () use ($request) {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());
            $bonus = Bonus::query()->where('status', 'active')->lockForUpdate()->first();
            if (!$bonus) {
                return ['error' => 'Not available.'];
            }
            if (!hash_equals((string) $bonus->code, (string) $request->input('bonus_code'))) {
                return ['error' => 'Code invalid.'];
            }
            if (BonusLedger::where('bonus_id', $bonus->id)->where('user_id', $user->id)->exists()) {
                return ['error' => 'Already used.'];
            }
            if ((int) $bonus->counter >= (int) $bonus->set_service_counter) {
                return ['error' => 'Targeted fulfil.'];
            }

            $maximum = round((float) $bonus->amount, 2);
            $amount = round(min((float) $request->input('amount'), $maximum), 2);
            if ($maximum <= 0 || $amount <= 0) {
                return ['error' => 'Bonus amount is not configured.'];
            }

            $user->balance = round((float) $user->balance + $amount, 2);
            $user->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'spin';
            $ledger->perticulation = 'Spin bonus';
            $ledger->amount = $amount;
            $ledger->credit = $amount;
            $ledger->debit = 0;
            $ledger->status = 'approved';
            $ledger->date = now();
            $ledger->save();

            $bonus->counter = (int) $bonus->counter + 1;
            $bonus->save();

            $bonusLedger = new BonusLedger();
            $bonusLedger->user_id = $user->id;
            $bonusLedger->bonus_id = $bonus->id;
            $bonusLedger->bonus_code = $request->input('bonus_code');
            $bonusLedger->amount = $amount;
            $bonusLedger->save();

            return ['amount' => $amount];
        }, 3);

        if (isset($result['error'])) {
            return response()->json(['status' => false, 'message' => $result['error']]);
        }

        return response()->json(['status' => true, 'message' => 'Get ' . price($result['amount'])]);
    }
}
