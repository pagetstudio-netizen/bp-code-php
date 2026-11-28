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

        $code = trim((string) $request->input('bonus_code'));
        $user = Auth::user();
        session()->forget('spin_gift_code_verification');
        $bonus = Bonus::query()->where('code', $code)->first();

        if (!$bonus || $bonus->status !== 'active' || !hash_equals((string) $bonus->code, $code)) {
            return response()->json(['status' => false, 'message' => 'Code invalid or unavailable.']);
        }

        $error = $this->bonusAccessError($bonus, $user);
        if ($error) {
            return response()->json(['status' => false, 'message' => $error]);
        }

        session()->put('spin_gift_code_verification', [
            'user_id' => $user->id,
            'bonus_id' => $bonus->id,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinutes(5)->timestamp,
        ]);

        return response()->json(['status' => true, 'message' => 'Starting...']);
    }

    public function submitspinamount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bonus_code' => ['required', 'string', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Invalid request.'], 422);
        }

        $code = trim((string) $request->input('bonus_code'));
        $verification = session()->get('spin_gift_code_verification');
        if (
            !is_array($verification)
            || (int) ($verification['user_id'] ?? 0) !== (int) Auth::id()
            || (int) ($verification['bonus_id'] ?? 0) < 1
            || !hash_equals((string) ($verification['code_hash'] ?? ''), hash('sha256', $code))
            || (int) ($verification['expires_at'] ?? 0) <= now()->timestamp
        ) {
            session()->forget('spin_gift_code_verification');
            return response()->json(['status' => false, 'message' => 'Verify a valid gift code before spinning.']);
        }

        $verifiedBonusId = (int) $verification['bonus_id'];
        $result = DB::transaction(function () use ($code, $verifiedBonusId) {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());
            $bonus = Bonus::query()
                ->whereKey($verifiedBonusId)
                ->where('code', $code)
                ->lockForUpdate()
                ->first();
            if (!$bonus || $bonus->status !== 'active' || !hash_equals((string) $bonus->code, $code)) {
                return ['error' => 'Code invalid or unavailable.'];
            }

            $error = $this->bonusAccessError($bonus, $user);
            if ($error) {
                return ['error' => $error];
            }

            $amount = random_int(20, 200);
            $user->balance = round((float) $user->balance + $amount, 4);
            $user->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'spin';
            $ledger->perticulation = 'Spin bonus';
            $ledger->amount = $amount;
            $ledger->credit = $amount;
            $ledger->debit = 0;
            $ledger->status = 'approved';
            $ledger->save();

            $bonus->counter = BonusLedger::query()->where('bonus_id', $bonus->id)->count() + 1;
            $bonus->save();

            $bonusLedger = new BonusLedger();
            $bonusLedger->user_id = $user->id;
            $bonusLedger->bonus_id = $bonus->id;
            $bonusLedger->bonus_code = $bonus->code;
            $bonusLedger->amount = $amount;
            $bonusLedger->date = now();
            $bonusLedger->save();

            return ['amount' => $amount];
        }, 3);

        if (isset($result['error'])) {
            session()->forget('spin_gift_code_verification');
            return response()->json(['status' => false, 'message' => $result['error']]);
        }

        session()->forget('spin_gift_code_verification');
        return response()->json([
            'status' => true,
            'amount' => $result['amount'],
            'message' => 'You won ' . price($result['amount']),
        ]);
    }

    private function bonusAccessError(Bonus $bonus, User $user): ?string
    {
        if ($bonus->expires_at && $bonus->expires_at->lte(now())) {
            return 'This gift code has expired.';
        }

        if (BonusLedger::query()->where('bonus_id', $bonus->id)->where('user_id', $user->id)->exists()) {
            return 'You have already used this gift code.';
        }

        $uses = BonusLedger::query()->where('bonus_id', $bonus->id)->count();
        if ($uses >= (int) $bonus->set_service_counter) {
            return 'This gift code has reached its user limit.';
        }

        return null;
    }
}
