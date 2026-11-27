<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Deposit;
use App\Models\User;
use App\Models\UserLedger;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request)
    {
        if (Auth::check()){
            return redirect()->route('dashboard');
        }

        $phoneCountries = config('countries.phone_codes');
        return view('app.auth.login', compact('phoneCountries'));
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request){
       $allowedPhoneCodes = array_keys(config('countries.phone_codes'));
       $phoneCode = $request->input('phone_code');
       $userQuery = User::where('phone', $request->phone);

       if ($phoneCode && in_array($phoneCode, $allowedPhoneCodes, true)) {
           $userQuery->where(function ($query) use ($phoneCode, $allowedPhoneCodes) {
               $query->where('phone_code', $phoneCode)
                   ->orWhereNull('phone_code')
                   ->orWhereNotIn('phone_code', $allowedPhoneCodes);
           });
       }

       $user = $userQuery->first();

       if (!$user){
           return redirect()->back()->with('error', 'Incorrect login information.');
        }

        //Check user ban or unban
        if ($user->ban_unban == 'ban')
        {
            return redirect()->back()->with('error', 'Account ban.');
        }

        if ($user){
            //Check password
            if (Hash::check($request->password, $user->password)){
                Auth::login($user);
                return redirect()->route('dashboard')->with('success', 'Login Successful');
            }else{
                return redirect()->back()->with('error', 'Account ban.');
            }
        }else{
            return redirect()->back()->with('error', 'Incorrect login information.');
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
