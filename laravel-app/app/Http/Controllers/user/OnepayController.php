<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\Usdt;
use App\Services\Ppaypros\PpayprosClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class OnepayController extends Controller
{
    public function index()
    {
        return view('app.main.recharge.index');
    }
    public function recharge_record()
    {
        return view('app.main.recharge.recharge_record');
    }

    public function paymentMethod($amount)
    {
        if ((int) $amount < (int) config('currency.minimum_recharge_fcfa', 3000)) {
            return redirect()->route('user.recharge')->with('error', $this->minimumRechargeMessage());
        }

        return view('app.main.recharge.payment-method', compact('amount'));
    }

    public function payment_confirm($amount, $payment_method)
    {
        if ((int) $amount < (int) config('currency.minimum_recharge_fcfa', 3000)) {
            return redirect()->route('user.recharge')->with('error', $this->minimumRechargeMessage());
        }

        $amount = fcfa_to_usd($amount);
        $payment_method = $this->methodsForCurrentCountry('deposit')
            ->where('name', $payment_method)
            ->inRandomOrder()
            ->first();
        if (!$payment_method){
            return back()->with('success', 'Method not available.');
        }

        return view('app.main.recharge.payment-confirm', compact('amount', 'payment_method'));
    }

    public function depositSubmit(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'payment_method' => ['required', 'string', 'max:150'],
            'transaction_id' => ['required', 'string', 'max:128', Rule::unique('deposits', 'transaction_id')],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);

        $amount = round((float) $data['amount'], 2);
        $minimumAmount = (float) fcfa_to_usd((int) config('currency.minimum_recharge_fcfa', 3000));
        if ($amount < $minimumAmount) {
            return back()->with('error', $this->minimumRechargeMessage());
        }

        $selectedMethod = $this->methodsForCurrentCountry('deposit')
            ->where('name', $data['payment_method'])
            ->first();
        if (!$selectedMethod) {
            return back()->with('error', 'Ce moyen de paiement n’est pas disponible pour le pays de votre compte.');
        }
        if (
            ($selectedMethod->minimum_recharge > 0 && $amount < (float) $selectedMethod->minimum_recharge)
            || ($selectedMethod->maximum_recharge > 0 && $amount > (float) $selectedMethod->maximum_recharge)
        ) {
            return back()->with('error', 'Le montant ne respecte pas les limites de ce moyen de paiement.');
        }

        $model = new Deposit();
        $model->user_id = Auth::id();
        $path = uploadImage(false, $request, 'photo', 'upload/payment/', null, null, $model->photo);

        $model->photo = $path;
        $model->method_name = $data['payment_method'];
        $model->order_id = (string) Str::uuid();
        $model->transaction_id = trim($data['transaction_id']);
        $model->amount = $amount;
        $model->final_amount = $amount;
        $model->date = date('d-m-Y H:i:s');
        $model->status = 'pending';
        $model->save();
        return redirect()->route('user.recharge')->with('success', 'Deposit Success');
    }

    public function return_number($type)
    {
        $number = $this->methodsForCurrentCountry('deposit')
            ->where('type', $type)
            ->inRandomOrder()
            ->first();
        if ($number){
            $number = $number->number;
            return response()->json(['status'=> true, 'number'=> $number, 'message'=> $type. 'Available']);
        }else{
            return response()->json(['status'=> false, 'message'=> $type. 'Not processable']);
        }
    }

    public function amounviewer($amount)
    {
        $methods = $this->methodsForCurrentCountry('deposit')->get()->unique('type');
        return view('app.main.recharge.onepay-method', compact('amount', 'methods'));
    }

    public function onepaytimeout()
    {
        return view('app.main.recharge.timeout');
    }

    public function onepaydetails()
    {
        $data = session()->get('onepay');
        if ($data['pay_method'] == 4){
            return view('app.main.recharge.order_cencle');
        }
        $method = $this->methodsForCurrentCountry('deposit')->whereKey($data['pay_method'])->first();
        if (!$method) {
            abort(403, 'Ce moyen de paiement n’est pas disponible pour le pays de votre compte.');
        }

        $numbers = $this->methodsForCurrentCountry('deposit')
            ->where('type', $method->type)
            ->pluck('number')
            ->toArray();

        return view('app.main.recharge.onepaydetail', compact('data', 'numbers', 'method'));
    }

    public function onepaysubmit(Request $request)
    {
        $data = $request->all();
        session()->put('onepay', $data);
        return response()->json(['status'=> true]);
    }

    public function onePaydepositSubmit(Request $request)
    {
        $data = $request->validate([
            'acc_acount' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'oid' => ['required', 'string', 'max:128', Rule::unique('deposits', 'order_id')],
            'pay_method' => ['required', 'integer'],
            'transaction_id' => ['required', 'string', 'max:128', Rule::unique('deposits', 'transaction_id')],
        ]);

        $method = $this->methodsForCurrentCountry('deposit')->whereKey($data['pay_method'])->first();
        if (!$method) {
            return back()->with('error', 'Ce moyen de paiement n’est pas disponible pour le pays de votre compte.');
        }
        $amount = round((float) $data['amount'], 2);
        $minimumAmount = (float) fcfa_to_usd((int) config('currency.minimum_recharge_fcfa', 3000));
        if ($amount < $minimumAmount) {
            return $this->minimumRechargeMessage();
        }
        if ($method->minimum_recharge > 0 && $amount < (float) $method->minimum_recharge){
            return "Recharge amount must be greater then ".$method->minimum_recharge;
        }
        if ($method->maximum_recharge > 0 && $amount > (float) $method->maximum_recharge){
            return "Recharge amount must be less then ".$method->maximum_recharge;
        }

        $final_amount = 0;
        if ($method->recharge_charge > 0){
            $final_amount = ($method->recharge_charge * $amount) / 100;
        }

        $model = new Deposit();
        $model->user_id = Auth::id();
        $model->method_name = $method->name;
        $model->method_number = $method->number;
        $model->order_id = $data['oid'];
        $model->transaction_id = trim($data['transaction_id']);
        $model->number = $data['acc_acount'];
        $model->amount = $amount;
        $model->charge_amount = $final_amount;
        $model->final_amount = $amount - $final_amount;
        $model->date = date('d-m-Y H:i:s');
        $model->status = 'pending';

        if ($model->save())
        {
            if (session()->has('onepay')){
                $data = [
                    'user_id'=> $model->user_id,
                    'order_id'=> $model->order_id,
                    'transaction_id'=> $model->transaction_id,
                    'number'=> $model->number,
                    'amount'=> $model->amount,
                    'charge_amount'=> $final_amount,
                    'final_amount'=> $amount - $final_amount,
                    'status'=> $model->status,
                ];
                session()->put('onepay', $data);
            }
            return response()->json(['status'=> true]);
        }
        return response()->json(['status' => false, 'message' => 'Le dépôt n’a pas pu être enregistré.'], 422);
    }

    public function onepayDepositSuccess()
    {
        if (session()->has('onepay')){
            $data = session()->get('onepay');
        }else{
            $data = [];
        }
        return view('app.main.recharge.success', compact('data'));
    }

    public function usdt_deposit_submit(Request $request)
    {
        $model = new Usdt();
        $model->user_id = Auth::id();
        $model->amount = $request->usdt_amount;
        $model->save();
        return redirect()->route('user.onepay')->with('success', 'Success.');
    }

    private function minimumRechargeMessage(): string
    {
        $minimum = (int) config('currency.minimum_recharge_fcfa', 3000);

        return 'Le dépôt minimum est de ' . number_format($minimum, 0, ',', ' ') . ' FCFA.';
    }

    private function methodsForCurrentCountry(string $operation)
    {
        $query = PaymentMethod::where('status', 'active');
        $countryCode = app(PpayprosClient::class)
            ->countryCodeForPhoneCode(auth()->user()->phone_code ?? null);

        if (
            Schema::hasTable('payment_countries')
            && (!$countryCode || !\App\Models\PaymentCountry::where('country_code', $countryCode)->where('is_active', true)->exists())
        ) {
            $query->whereRaw('1 = 0');
        }

        if (Schema::hasColumn('payment_methods', 'country_code')) {
            $countryCode
                ? $query->where('country_code', $countryCode)
                : $query->whereRaw('1 = 0');
        }

        if (Schema::hasColumn('payment_methods', 'operation_type')) {
            $query->whereIn('operation_type', [$operation, 'both']);
        }

        return $query;
    }
}
