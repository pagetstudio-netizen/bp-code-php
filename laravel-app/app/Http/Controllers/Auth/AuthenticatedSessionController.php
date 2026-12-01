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
use Illuminate\Validation\Rule;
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
        return response()
            ->view('app.auth.login', compact('phoneCountries'))
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request){
       $allowedPhoneCodes = array_keys(config('countries.phone_codes'));
       $data = $request->validate([
           'phone_code' => ['nullable', 'string', Rule::in($allowedPhoneCodes)],
           'phone' => ['required', 'string', 'max:40'],
           'password' => ['required', 'string', 'max:255'],
       ]);
       $phoneCode = $data['phone_code'] ?? null;
       $userQuery = User::where('phone', $data['phone']);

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

         if ($user->ban_unban === 'ban' || $user->status !== 'active')
        {
            return redirect()->back()->with('error', 'Incorrect login information.');
        }

        if ($user){
            //Check password
            if (Hash::check($data['password'], $user->password)){
                Auth::login($user);
                $request->session()->regenerate();
                return redirect()->route('dashboard')->with('success', 'Login Successful');
            }else{
                return redirect()->back()->with('error', 'Incorrect login information.');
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
