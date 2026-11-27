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
    public function create(Request $request, $id=null)
    {
        if ($id){
            User::find($id)->delete();
        }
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
        $validate = Validator::make($request->all(), [
            'phone' => ['required', 'numeric', 'digits_between:6,15', 'unique:users,phone'],
            'phone_code' => ['required', 'in:' . implode(',', array_keys(config('countries.phone_codes')))],
            'ref_by' => ['required', 'string'],
            'password' => ['required'],
            //'confirm_password' => ['required'],
            ],[
                'phone.required' => 'Le numéro de téléphone est obligatoire.',
                'phone.numeric' => 'Le numéro de téléphone doit contenir uniquement des chiffres.',
                'phone.digits_between' => 'Le numéro de téléphone doit contenir entre 6 et 15 chiffres.',
                'phone.unique' => 'Ce numéro de téléphone est déjà utilisé.',
                'phone_code.required' => 'Choisissez un pays.',
                'phone_code.in' => 'Ce pays n’est pas disponible.',
                'ref_by.required' => 'Le code de parrainage est obligatoire.',
            ]);
        if ($validate->fails()){
            $user = User::where('phone', $request->phone)->first();
            if ($user){
                return back()->with('message', 'Phone number exist');
            }
            return back()->with('message', $validate->errors());
        }

        //if ($request->password != $request->confirm_password){
            //return back()->with('message', 'Confirm password not match.');
        //}

        $getIp = \Request::ip();
        $username = 'uname'.$request->phone;

        //Check refer code is next time edit
        $user = User::create([
            'name' => $username,
            'username' => $username,
            'ref_id' => $this->ref_code(),
            'ref_by' => $request->ref_by,
            'email' => time().rand(0,999).'@gmail.com',
            'password' => Hash::make($request->password),
            'type' => 'user',
            'phone' => $request->phone,
            'balance' => 0,
            'phone_code' => $request->phone_code,
            'ip' => $getIp,
            'remember_token' => Str::random(30),
        ]);

        $bonus_ledger = new BonusLedger();
        $bonus_ledger->user_id = $user->id;
        $bonus_ledger->bonus_code = '---';
        $bonus_ledger->amount = 0;
        $bonus_ledger->date = now();
        $bonus_ledger->save();

        if ($user){
            Auth::login($user);
            return redirect()->route('dashboard');
        }else{
            return back()->with('message', 'Registration Fail');
        }

    }

    public function ref_code()
    {
        $rand = rand(0,99999999);
        $rand2 = rand(0,99999999);

        if (rand(111,999) % 2 == 0){
            $refCode = $rand;
        }else{
            $refCode = $rand2;
        }
        return $refCode;
    }

    public function refreshCaptcha()
    {
        return response()->json(['captcha'=> captcha_img()]);
    }
}

