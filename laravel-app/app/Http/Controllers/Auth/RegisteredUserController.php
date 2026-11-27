<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationMail;
use App\Models\Admin;
use App\Models\BonusLedger;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Providers\RouteServiceProvider;
use App\Services\PhoneNumberFormat;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use function GuzzleHttp\Promise\all;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request)
    {
        $captcha_code = rand(00000,99999);

        $ref_by = $request->query('shareCode');
        $phoneCountries = config('countries.phone_codes');

        return view('app.auth.registration', compact('ref_by', 'captcha_code', 'phoneCountries'));
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $referralCode = $request->input('ref_by');
        if (is_string($referralCode)) {
            $referralCode = trim($referralCode);
            $request->merge([
                'ref_by' => $referralCode === '' ? null : Str::upper($referralCode),
            ]);
        }

        $validate = Validator::make($request->all(), [
            'phone' => ['required', 'numeric', 'digits_between:6,15', 'unique:users,phone'],
            'phone_code' => ['required', 'in:' . implode(',', array_keys(config('countries.phone_codes')))],
            'ref_by' => ['nullable', 'string', 'exists:users,ref_id'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
            //'confirm_password' => ['required'],
            ],[
                'phone.required' => 'Le numéro de téléphone est obligatoire.',
                'phone.numeric' => 'Le numéro de téléphone doit contenir uniquement des chiffres.',
                'phone.digits_between' => 'Le numéro de téléphone doit contenir entre 6 et 15 chiffres.',
                'phone.unique' => 'Ce numéro de téléphone est déjà utilisé.',
                'phone_code.required' => 'Choisissez un pays.',
                'phone_code.in' => 'Ce pays n’est pas disponible.',
                'ref_by.exists' => 'Ce code de parrainage n’existe pas.',
            ]);
        $validate->after(function ($validator) use ($request) {
            if ($validator->errors()->has('phone') || $validator->errors()->has('phone_code')) {
                return;
            }

            $phoneFormat = app(PhoneNumberFormat::class);
            if (!$phoneFormat->isValidForPhoneCode(
                $request->input('phone_code'),
                $request->input('phone')
            )) {
                $validator->errors()->add(
                    'phone',
                    $phoneFormat->errorMessageForPhoneCode($request->input('phone_code'))
                );
            }
        });
        if ($validate->fails()){
            return back()->withErrors($validate)->withInput();
        }

        //if ($request->password != $request->confirm_password){
            //return back()->with('message', 'Confirm password not match.');
        //}

        $getIp = \Request::ip();
        $username = 'uname' . $request->phone;

        $user = DB::transaction(function () use ($request, $getIp, $username) {
            $user = new User();
            $user->name = $username;
            $user->username = $username;
            $user->ref_id = $this->ref_code();
            $user->ref_by = $request->input('ref_by') ?? '';
            $user->email = Str::uuid() . '@users.invalid';
            $user->password = Hash::make($request->input('password'));
            $user->type = 'user';
            $user->phone = $request->input('phone');
            $user->phone_code = $request->input('phone_code');
            $registrationBonus = round((float) registration_bonus(), 4);
            $user->balance = $registrationBonus;
            $user->register_bonus = $registrationBonus;
            $user->ip = $getIp;
            $user->remember_token = Str::random(60);
            $user->save();

            $bonusLedger = new BonusLedger();
            $bonusLedger->user_id = $user->id;
            $bonusLedger->bonus_id = null;
            $bonusLedger->bonus_code = 'REGISTRATION';
            $bonusLedger->amount = $registrationBonus;
            $bonusLedger->date = now();
            $bonusLedger->save();

            if ($registrationBonus > 0) {
                $ledger = new UserLedger();
                $ledger->user_id = $user->id;
                $ledger->reason = 'registration_bonus';
                $ledger->perticulation = 'Bonus d’inscription';
                $ledger->amount = $registrationBonus;
                $ledger->credit = $registrationBonus;
                $ledger->debit = 0;
                $ledger->status = 'approved';
                $ledger->save();
            }

            return $user;
        }, 3);

        if ($user){
            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->route('dashboard');
        }else{
            return back()->with('message', 'Registration Fail');
        }

    }

    public function ref_code()
    {
        do {
            $refCode = strtoupper(Str::random(10));
        } while (User::where('ref_id', $refCode)->exists());

        return $refCode;
    }

    public function refreshCaptcha()
    {
        return response()->json(['captcha'=> captcha_img()]);
    }
}

