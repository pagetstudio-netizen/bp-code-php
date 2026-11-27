<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\FundInvest;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function login()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    public function salaryView(){
        return view('admin.salary');
    }


    public function commission(Request $request)
    {
        $request->validate(['reason' => ['required', 'string', 'min:8', 'max:1000']]);
        $processed = 0;
        $duePurchaseIds = Purchase::where('status', 'active')
            ->where('date', '<=', now())
            ->orderBy('id')
            ->pluck('id');

        foreach ($duePurchaseIds as $purchaseId) {
            $processed += DB::transaction(function () use ($purchaseId) {
                $purchase = Purchase::query()->lockForUpdate()->find($purchaseId);
                if (!$purchase || $purchase->status !== 'active' || Carbon::parse($purchase->date)->isFuture()) {
                    return 0;
                }

                $user = User::query()->lockForUpdate()->find($purchase->user_id);
                $package = Package::find($purchase->package_id);
                $amount = round((float) $purchase->daily_income, 2);
                if (!$user || !$package || !is_finite($amount) || $amount <= 0) {
                    return 0;
                }

                $user->receive_able_amount = round((float) $user->receive_able_amount + $amount, 2);
                $user->save();

                $purchase->date = now()->addHours(24);
                if (Carbon::parse($purchase->validity)->lessThanOrEqualTo(now())) {
                    $purchase->status = 'inactive';
                }
                $purchase->save();

                $ledger = new UserLedger();
                $ledger->user_id = $user->id;
                $ledger->reason = 'daily_income';
                $ledger->perticulation = $package->name . ' daily commission';
                $ledger->amount = $amount;
                $ledger->credit = $amount;
                $ledger->debit = 0;
                $ledger->status = 'approved';
                $ledger->date = now();
                $ledger->save();

                return 1;
            }, 3);
        }

        $dueFundIds = FundInvest::where('status', 'active')
            ->where('validity_expired', '<=', now())
            ->orderBy('id')
            ->pluck('id');

        foreach ($dueFundIds as $fundId) {
            $processed += DB::transaction(function () use ($fundId) {
                $fund = FundInvest::query()->lockForUpdate()->find($fundId);
                if (!$fund || $fund->status !== 'active' || Carbon::parse($fund->validity_expired)->isFuture()) {
                    return 0;
                }

                $user = User::query()->lockForUpdate()->find($fund->user_id);
                $amount = round((float) $fund->return_amount, 2);
                if (!$user || !is_finite($amount) || $amount < 0) {
                    return 0;
                }

                $fund->status = 'inactive';
                $fund->save();

                if ($amount > 0) {
                    $user->balance = round((float) $user->balance + $amount, 2);
                    $user->save();

                    $ledger = new UserLedger();
                    $ledger->user_id = $user->id;
                    $ledger->reason = 'fund';
                    $ledger->perticulation = 'Fund maturity payout';
                    $ledger->amount = $amount;
                    $ledger->credit = $amount;
                    $ledger->debit = 0;
                    $ledger->status = 'approved';
                    $ledger->date = now();
                    $ledger->save();
                }

                return 1;
            }, 3);
        }

        return redirect()->route('admin.developer.index')
            ->with('success', "Traitement terminé : {$processed} opération(s) traitée(s).");
    }


    public function login_submit(Request $request)
    {
        $mode = $request->validate([
            'auth_mode' => ['required', 'in:primary,delegated'],
        ])['auth_mode'];

        if ($mode === 'primary') {
            $credentials = $request->validate([
                'phone' => ['required', 'string', 'min:6', 'max:32'],
                'pin' => ['required', 'string', 'min:6', 'max:32'],
                'password' => ['required', 'string', 'min:12', 'max:255'],
            ]);
            $configured = config('admin.primary_login');

            if (
                !is_array($configured)
                || !($configured['enabled'] ?? false)
                || !hash_equals((string) $configured['phone'], trim($credentials['phone']))
                || !hash_equals((string) $configured['pin'], $credentials['pin'])
                || !hash_equals((string) $configured['password'], $credentials['password'])
            ) {
                return back()->withErrors(['credentials' => 'Identifiants administrateur incorrects.']);
            }

            $admin = Admin::query()->where('email', $configured['email'])->first();
            $accessLevel = $admin?->access_level
                ?? (($admin?->type ?? null) === 'super_admin' ? 'super_admin' : 'support');

            if (
                !$this->canUseAdminPanel($admin)
                || $accessLevel !== 'super_admin'
            ) {
                return back()->withErrors(['credentials' => 'Identifiants administrateur incorrects.']);
            }

            Auth::guard('admin')->login($admin);
        } else {
            $credentials = $request->validate([
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'max:255'],
            ]);

            $credentials['email'] = strtolower(trim($credentials['email']));
            if (!Auth::guard('admin')->attempt($credentials)) {
                return back()->withErrors(['credentials' => 'Identifiants administrateur incorrects.']);
            }

            if (!$this->canUseAdminPanel(Auth::guard('admin')->user())) {
                Auth::guard('admin')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['credentials' => 'Identifiants administrateur incorrects.']);
            }
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('success', 'Connexion réussie.');
    }

    private function canUseAdminPanel(?Admin $admin): bool
    {
        return $admin !== null
            && in_array($admin->type, ['admin', 'super_admin'], true)
            && ($admin->is_active ?? true)
            && in_array(
                $admin->access_level ?? (($admin->type ?? null) === 'super_admin' ? 'super_admin' : 'support'),
                ['support', 'operations', 'super_admin'],
                true
            );
    }

    public function logout(Request $request)
    {
        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->with('success', 'Logged out successful.');
        } else {
            return error_redirect('admin.login', 'error', 'You are already logged out.');
        }
    }

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function developer()
    {
        return view('admin.developer');
    }

    public function profile()
    {
        return view('admin.profile.index');
    }

    public function profile_update()
    {
        $admin = Auth::guard('admin')->user();
        return view('admin.profile.update-details', compact('admin'));
    }

    public function profile_update_submit(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', \Illuminate\Validation\Rule::unique('admins', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);
        $path = uploadImage(false, $request, 'photo', 'admin/assets/images/profile/', $admin->photo);
        $admin->photo = $path ?? $admin->photo;
        $admin->name = $request->name;
        $admin->email = $request->email;
        $admin->phone = $request->phone;
        $admin->address = $request->address;
        $admin->update();
        return redirect()->route('admin.profile.update')->with('success', 'Admin profile updated.');
    }

    public function change_password()
    {
        $admin = admin()->user();
        return view('admin.profile.change-password', compact('admin'));
    }

    public function check_password(Request $request)
    {
        $admin = admin()->user();
        $data = $request->validate(['password' => ['required', 'string', 'max:255']]);
        $password = $data['password'];
        if (Hash::check($password, $admin->password)) {
            return response()->json(['message' => 'Password matched.', 'status' => true]);
        } else {
            return response()->json(['message' => 'Password dose not match.', 'status' => false]);
        }
    }

    public function change_password_submit(Request $request)
    {
        $admin = admin()->user();
        $data = $request->validate([
            'old_password' => ['required', 'string', 'max:255'],
            'new_password' => ['required', 'string', 'min:12', 'max:255'],
            'confirm_password' => ['required', 'string', 'same:new_password', 'max:255'],
        ]);

        if (!Hash::check($data['old_password'], $admin->password)) {
            return back()->withErrors(['old_password' => 'Mot de passe actuel incorrect.']);
        }

        $admin->password = Hash::make($data['new_password']);
        $admin->save();
        $request->session()->regenerate();

        return redirect()->route('admin.changepassword')->with('success', 'Mot de passe modifié.');
    }
}
