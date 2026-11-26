<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\Rebate;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    // Handle the purchase of a package
    public function purchaseConfirmation($id)
{
    try {
        $package = Package::find($id);
        $user = Auth::user();
        $rebate = Rebate::first();

        // Check if the package exists
        if (!$package) {
            return back()->with('error', "Package not found.");
        }

        // Check if the package is active
        if ($package->status != 'active') {
            return back()->with('error', "Package is Inactive.");
        }

        // Get the maximum purchase limit for this package
        $maxPurchases = $package->max_purchase_limit;

        // Count the number of purchases the user has made for this package
        $userPurchaseCount = Purchase::where('user_id', $user->id)
                ->where('package_id', $package->id)
                ->count();

        // Check if the user has already reached the purchase limit
        if ($userPurchaseCount >= $maxPurchases) {
            return back()->with('error', "You have reached the maximum purchase limit of $maxPurchases for this package.");
        }

        // Check if the package is allowed to be bought based on the user's previous purchases
        $canBuyPackage = $this->checkIfCanBuyPackage($user, $package);

        if (!$canBuyPackage) {
            return back()->with('error', "You must purchase the required packages first.");
        }

        // Proceed with the purchase if the user has enough balance
        if ($package->price <= $user->balance) {
            // Deduct the package price from the user's balance and upgrade them to investor if applicable
            User::where('id', $user->id)->update([
                'balance' => $user->balance - $package->price,
                'investor' => $package->price > 0 ? 1 : $user->investor  // Set to 1 if the price is greater than 0
            ]);

            // Create the purchase record
            $purchase = new Purchase();
            $purchase->user_id = Auth::id();
            $purchase->package_id = $package->id;
            $purchase->amount = $package->price;
            $purchase->daily_income = $package->commission_with_avg_amount / $package->validity;
            $purchase->hourly = ($package->commission_with_avg_amount / $package->validity) / 24;
            $purchase->date = now()->addHours(24);
            $purchase->validity = Carbon::now()->addDays($package->validity);
            $purchase->status = 'active';
            $purchase->save();

            // Distribute commission to the user's referral tree
            $this->distributeCommission($user, $package, $rebate);

            // Return success message
            return redirect()->back()->with('success', "Investment Successful.");
        } else {
            return back()->with('error', "You currently have low balance.");
        }
    } catch (\Illuminate\Database\QueryException $e) {
        if ($e->getCode() == '45000') { // Custom error code set by the trigger
            return back()->with('error', "You have reached the maximum purchase limit for this package.");
        }
        return back()->with('error', "An unexpected error occurred. Please try again later.");
    }

    }

    // Helper function to check if the user can buy the package based on previous purchases
    protected function checkIfCanBuyPackage($user, $package)
    {
        // Get all purchases by the user
        $purchasedPackages = Purchase::where('user_id', $user->id)->pluck('package_id')->toArray();

        switch ($package->category) {
            case 'welfare':
                // Check if the user has bought the Fixed Package
                $fixedPackage = Package::where('category', 'fixed')->first();
                if (!in_array($fixedPackage->id, $purchasedPackages)) {
                    return false; // User must buy the Fixed Package first
                }
                break;

            case 'activity':
                // Check if the user has bought both Fixed and Welfare Packages
                $fixedPackage = Package::where('category', 'fixed')->first();
                $welfarePackage = Package::where('category', 'welfare')->first();
                if (!in_array($fixedPackage->id, $purchasedPackages) || !in_array($welfarePackage->id, $purchasedPackages)) {
                    return false; // User must buy both Fixed and Welfare Packages first
                }
                break;

            case 'fixed':
                // No additional check for fixed package, since it's the first package
                break;
        }

        return true;
    }

    // Helper function to distribute commissions to the referral tree
    protected function distributeCommission($user, $package, $rebate)
    {
        // First-level referral
        $first_ref = User::where('ref_id', $user->ref_by)->first();
        if ($first_ref) {
            $amount = $package->price * $rebate->team_commission1 / 100;
            User::where('id', $first_ref->id)->update([
                'balance' => $first_ref->balance + $amount
            ]);

            $ledger = new UserLedger();
            $ledger->user_id = $first_ref->id;
            $ledger->get_balance_from_user_id = $user->id;
            $ledger->reason = 'commission';
            $ledger->perticulation = 'First Level Commission';
            $ledger->amount = $amount;
            $ledger->debit = $amount;
            $ledger->status = 'approved';
            $ledger->step = 'first';
            $ledger->date = date('d-m-Y H:i');
            $ledger->save();

            // Second-level referral
            $this->secondLevelCommission($first_ref, $package, $rebate, $user);
        }
    }

    // Helper function to handle second-level commission
    protected function secondLevelCommission($first_ref, $package, $rebate, $user)
    {
        $second_ref = User::where('ref_id', $first_ref->ref_by)->first();
        if ($second_ref) {
            $amount = $package->price * $rebate->team_commission2 / 100;
            User::where('id', $second_ref->id)->update([
                'balance' => $second_ref->balance + $amount
            ]);

            $ledger = new UserLedger();
            $ledger->user_id = $second_ref->id;
            $ledger->get_balance_from_user_id = $user->id;
            $ledger->reason = 'commission';
            $ledger->perticulation = 'Second Level Commission';
            $ledger->amount = $amount;
            $ledger->debit = $amount;
            $ledger->status = 'approved';
            $ledger->step = 'second';
            $ledger->date = date('d-m-Y H:i');
            $ledger->save();

            // Third-level referral
            $this->thirdLevelCommission($second_ref, $package, $rebate, $user);
        }
    }

    // Helper function to handle third-level commission
    protected function thirdLevelCommission($second_ref, $package, $rebate, $user)
    {
        $third_ref = User::where('ref_id', $second_ref->ref_by)->first();
        if ($third_ref) {
            $amount = $package->price * $rebate->team_commission3 / 100;
            User::where('id', $third_ref->id)->update([
                'balance' => $third_ref->balance + $amount
            ]);

            $ledger = new UserLedger();
            $ledger->user_id = $third_ref->id;
            $ledger->get_balance_from_user_id = $user->id;
            $ledger->reason = 'commission';
            $ledger->perticulation = 'Third Level Commission';
            $ledger->amount = $amount;
            $ledger->debit = $amount;
            $ledger->status = 'approved';
            $ledger->step = 'third';
            $ledger->date = date('d-m-Y H:i');
            $ledger->save();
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