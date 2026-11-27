<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\Rebate;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    // Handle the purchase of a package
    public function purchaseConfirmation($id)
    {
        try {
            $result = DB::transaction(function () use ($id) {
                $user = User::query()->lockForUpdate()->findOrFail(Auth::id());
                $package = Package::query()->lockForUpdate()->find($id);

                if (!$package) {
                    return ['error' => 'Package not found.'];
                }
                if ($package->status !== 'active') {
                    return ['error' => 'Package is inactive.'];
                }

                $price = (float) $package->price;
                $validityDays = (int) $package->validity;
                $totalCommission = (float) $package->commission_with_avg_amount;
                if (
                    !is_finite($price)
                    || !is_finite($totalCommission)
                    || $price <= 0
                    || $price > 1000000000
                    || $totalCommission <= 0
                    || $validityDays <= 0
                ) {
                    return ['error' => 'Package configuration is invalid.'];
                }

                if ($price > (float) $user->balance) {
                    return ['error' => 'You currently have low balance.'];
                }

                $rebate = Rebate::query()->lockForUpdate()->first();
                if (!$rebate) {
                    return ['error' => 'Commission settings are not configured.'];
                }

                $user->balance = round((float) $user->balance - $price, 2);
                if ($price > 0) {
                    $user->investor = 1;
                }
                $user->save();

                $dailyIncome = $totalCommission / $validityDays;
                if (!is_finite($dailyIncome) || $dailyIncome <= 0) {
                    return ['error' => 'Package commission configuration is invalid.'];
                }
                $purchase = new Purchase();
                $purchase->user_id = $user->id;
                $purchase->package_id = $package->id;
                $purchase->amount = $price;
                $purchase->daily_income = $dailyIncome;
                $purchase->hourly = $dailyIncome / 24;
                $purchase->total_income_snapshot = round($totalCommission, 2);
                $purchase->paid_cycles = 0;
                $purchase->total_cycles_snapshot = $validityDays;
                $purchase->date = now()->addHours(24);
                $purchase->validity = Carbon::now()->addDays($validityDays);
                $purchase->status = 'active';
                $purchase->save();

                $this->distributeCommission($user, $package, $rebate);

                return ['success' => true];
            }, 3);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('error', 'The purchase could not be completed. Please try again.');
        }

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', 'Investment successful.');
    }

    // Helper function to distribute commissions to the referral tree
    protected function distributeCommission($user, $package, $rebate)
    {
        $levels = [
            ['rate' => (float) $rebate->team_commission1, 'step' => 'first', 'label' => 'First Level Commission'],
            ['rate' => (float) $rebate->team_commission2, 'step' => 'second', 'label' => 'Second Level Commission'],
            ['rate' => (float) $rebate->team_commission3, 'step' => 'third', 'label' => 'Third Level Commission'],
        ];
        $referrerCode = $user->ref_by;
        $visited = [$user->id => true];

        foreach ($levels as $level) {
            if (!$referrerCode || $level['rate'] <= 0) {
                break;
            }

            $referrer = User::query()->where('ref_id', $referrerCode)->lockForUpdate()->first();
            if (!$referrer || isset($visited[$referrer->id])) {
                break;
            }
            $visited[$referrer->id] = true;
            $amount = round((float) $package->price * $level['rate'] / 100, 2);

            if ($amount > 0) {
                $referrer->balance = round((float) $referrer->balance + $amount, 2);
                $referrer->save();

                $ledger = new UserLedger();
                $ledger->user_id = $referrer->id;
                $ledger->get_balance_from_user_id = $user->id;
                $ledger->reason = 'commission';
                $ledger->perticulation = $level['label'];
                $ledger->amount = $amount;
                $ledger->credit = $amount;
                $ledger->debit = 0;
                $ledger->status = 'approved';
                $ledger->step = $level['step'];
                $ledger->save();
            }

            $referrerCode = $referrer->ref_by;
        }
    }

    // Method to display VIP confirmation page
    public function vip_confirm($vip_id)
    {
        $vip = Package::find($vip_id);
        return view('app.main.vip_confirm', compact('vip'));
    }

    // Method to get a user by referral ID
    protected function ref_user($ref_by)
    {
        return User::where('ref_id', $ref_by)->first();
    }
}