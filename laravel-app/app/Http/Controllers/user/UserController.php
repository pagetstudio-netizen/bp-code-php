<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Api\OnepayController;
use App\Http\Controllers\Controller;
use App\Http\Services\PaymentServices;
use App\Models\Checkin;
use App\Models\Deposit;
use App\Models\Package;
use App\Models\PaymentMethod;
use App\Models\PaymentCountry;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\WithdrawalOperatorCatalog;

class UserController extends Controller
{
    public function dashboard() 
    { 
        $user = Auth::user();

        //First Level Users
        $first_level_users = User::where('ref_by', $user->ref_id)->get();
        $first_level_users_ids = [];
        foreach ($first_level_users as $user){
            array_push($first_level_users_ids, $user->id);
        }

        //Second Level Users
        $second_level_users_ids = [];
        foreach ($first_level_users as $element) {
            $users = User::where('ref_by', $element->ref_id)->get();
            foreach ($users as $user){
                array_push($second_level_users_ids, $user->id);
            }
        }
        $second_level_users = User::whereIn('id', $second_level_users_ids)->get();

        //Third Level Users
        $third_level_users_ids = [];
        foreach ($second_level_users as $element) {
            $users = User::where('ref_by', $element->ref_id)->get();
            foreach ($users as $user){
                array_push($third_level_users_ids, $user->id);
            }
        }
        $third_level_users = User::whereIn('id', $third_level_users_ids)->get();
        $team_size = $first_level_users->count() + $second_level_users->count() + $third_level_users->count();

        //Get level wise user ids
        $first_ids = $first_level_users->pluck('id'); //first
        $second_ids = $second_level_users->pluck('id'); //Second
        $third_ids = $third_level_users->pluck('id'); //Third
        $packages = Package::where('status', 'active')->orderBy('id')->get();
        $telegramChannelUrl = Setting::query()->value('channel');

        return view('app.main.index', compact(
            'team_size',
            'packages',
            'telegramChannelUrl'
        ));
    }

    public function products()
    {
        $packages = Package::query()
            ->where(function ($query) {
                $query->where('category', 'product')->orWhereNull('category');
            })
            ->orderBy('id')
            ->get();
        $myProducts = Purchase::with('package')
            ->where('user_id', auth()->id())
            ->whereHas('package')
            ->orderByDesc('id')
            ->get();

        return view('app.main.products', compact('packages', 'myProducts'));
    }

    public function vip()
    {
        return view('app.main.vip');
    }

    public function vip_details($id)
    {
        $package = Package::findOrFail($id);
        $activePurchases = Purchase::query()
            ->where('user_id', auth()->id())
            ->where('package_id', $package->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();
        $buy = $activePurchases->first();

        return view('app.main.vip_details', compact('package', 'activePurchases', 'buy'));
    }

    public function history()
    {
        $userId = Auth::id();
        $statusLabel = static fn (string $status): string => match ($status) {
            'pending' => 'En attente',
            'processing' => 'En traitement',
            'approved' => 'Approuvé',
            'rejected' => 'Refusé',
            'failed' => 'Échoué',
            'inactive' => 'Inactif',
            default => ucfirst($status),
        };

        $ledgerTransactions = UserLedger::query()
            ->where('user_id', $userId)
            ->whereNotIn('reason', ['withdraw_request', 'user_deposit', 'payment_approved'])
            ->get()
            ->map(function (UserLedger $ledger) use ($statusLabel) {
                $reason = (string) $ledger->perticulation;
                if ($ledger->reason === 'admin_balance_adjustment') {
                    $reason = preg_replace(
                        '/^(?:Solde défini par l’administration\s*:\s*|Admin credit\s*:\s*|Admin debit\s*:\s*)/iu',
                        '',
                        $reason
                    );
                } elseif ($ledger->reason === 'admin_bulk_reward_credit') {
                    $reason = preg_replace('/^Crédit groupé\s*:\s*/iu', '', $reason);
                }

                $debit = (float) $ledger->debit;
                $credit = (float) $ledger->credit;
                $isDebit = $debit > 0 && $credit <= 0;

                return [
                    'label' => filled($reason) ? $reason : 'Transaction',
                    'amount' => $isDebit ? $debit : ($credit > 0 ? $credit : (float) $ledger->amount),
                    'direction' => $isDebit ? 'out' : 'in',
                    'created_at' => $ledger->created_at,
                    'status' => $statusLabel((string) $ledger->status),
                ];
            });

        $depositTransactions = Deposit::query()
            ->where('user_id', $userId)
            ->get()
            ->map(fn (Deposit $deposit) => [
                'label' => 'Dépôt',
                'amount' => (float) ($deposit->final_amount ?? $deposit->amount),
                'direction' => 'in',
                'created_at' => $deposit->created_at,
                'status' => $statusLabel((string) $deposit->status),
            ]);

        $withdrawalTransactions = Withdrawal::query()
            ->where('user_id', $userId)
            ->get()
            ->map(fn (Withdrawal $withdrawal) => [
                'label' => 'Retrait',
                'amount' => (float) $withdrawal->amount,
                'direction' => 'out',
                'created_at' => $withdrawal->created_at,
                'status' => $statusLabel((string) $withdrawal->status),
            ]);

        $allTransactions = $ledgerTransactions
            ->concat($depositTransactions)
            ->concat($withdrawalTransactions)
            ->sortByDesc(fn (array $transaction) => $transaction['created_at']?->getTimestamp() ?? 0)
            ->values();

        return view('app.main.history', compact('allTransactions'));
    }

    public function fund()
    {
        return view('app.main.fund');
    }
    public function apply_task_commission($task_id){
        $task = Task::where('id', $task_id)->first();
        $apply = TaskRequest::where('task_id', $task_id)->where('user_id', auth()->id())->first();
        if ($apply){
            return redirect('task')->with('success', 'Already you have received the reward');
        }

        if ($task){
            $referUser = User::where('ref_by', auth()->user()->ref_id)->where('investor', 1)->get();
            if ($referUser->count() >= $task->team_size){
                $model = new TaskRequest();
                $model->task_id = $task->id;
                $model->user_id = auth()->id();
                $model->team_invest = $task->invest;
                $model->team_size = $task->team_size;
                $model->save();

                $ledger = new UserLedger();
                $ledger->user_id = auth()->id();
                $ledger->reason = 'rebate';
                $ledger->perticulation = 'Team Investor Reward received successful';
                $ledger->amount = $task->bonus;
                $ledger->debit = $task->bonus;
                $ledger->status = 'approved';
                $ledger->date = now();
                $ledger->save();

                $auth = auth()->user();
                $auth->balance = $auth->balance + $task->bonus;
                $auth->save();

                return redirect('task')->with('success', 'Request sent successful.');
            }else{
                return redirect('task')->with('error', 'Please improve your team.');
            }
        }
        return back();
    }
    public function task()
    {
        $user = Auth::user();
        //First Level Users
        $first_level_users = User::where('ref_by', $user->ref_id)->get();
        $first_level_users_ids = [];
        foreach ($first_level_users as $user) {
            array_push($first_level_users_ids, $user->id);
        }

        //Second Level Users
        $second_level_users_ids = [];
        foreach ($first_level_users as $element) {
            $users = User::where('ref_by', $element->ref_id)->get();
            foreach ($users as $user) {
                array_push($second_level_users_ids, $user->id);
            }
        }
        $second_level_users = User::whereIn('id', $second_level_users_ids)->get();

        //Third Level Users
        $third_level_users_ids = [];
        foreach ($second_level_users as $element) {
            $users = User::where('ref_by', $element->ref_id)->get();
            foreach ($users as $user) {
                array_push($third_level_users_ids, $user->id);
            }
        }
        $third_level_users = User::whereIn('id', $third_level_users_ids)->get();
        $team_size = $first_level_users->count() + $second_level_users->count() + $third_level_users->count();

        //Get level wise user ids
        $first_ids = $first_level_users->pluck('id'); //first
        $second_ids = $second_level_users->pluck('id'); //Second
        $third_ids = $third_level_users->pluck('id'); //Third

        $lv1Recharge = Deposit::whereIn('user_id', $first_ids)->where('status', 'approved')->sum('amount');
        $lv2Recharge = Deposit::whereIn('user_id', $second_ids)->where('status', 'approved')->sum('amount');
        $lv3Recharge = Deposit::whereIn('user_id', $third_ids)->where('status', 'approved')->sum('amount');
        $lvTotalDeposit = $lv1Recharge + $lv2Recharge + $lv3Recharge;

        $lv1Withdraw = Withdrawal::whereIn('user_id', $first_ids)->where('status', 'approved')->sum('amount');
        $lv2Withdraw = Withdrawal::whereIn('user_id', $second_ids)->where('status', 'approved')->sum('amount');
        $lv3Withdraw = Withdrawal::whereIn('user_id', $third_ids)->where('status', 'approved')->sum('amount');
        $lvTotalWithdraw = $lv1Withdraw + $lv2Withdraw + $lv3Withdraw;

        $activeMembers1 = Deposit::whereIn('user_id', $first_ids)->where('status', 'approved')->groupBy('user_id')->count();
        $activeMembers2 = Deposit::whereIn('user_id', $second_ids)->where('status', 'approved')->groupBy('user_id')->count();
        $activeMembers3 = Deposit::whereIn('user_id', $third_ids)->where('status', 'approved')->groupBy('user_id')->count();


        $Lv1active = 0;
        $Lv2active = 0;
        $Lv3active = 0;

        foreach ($first_level_users as $uuss) {
            $purchase = Purchase::where('user_id', $uuss->id)->first();
            if ($purchase) {
                $Lv1active = $Lv1active + 1;
            }
        }
        foreach ($second_level_users as $uuss) {
            $purchase = Purchase::where('user_id', $uuss->id)->first();
            if ($purchase) {
                $Lv2active = $Lv2active + 1;
            }
        }
        foreach ($third_level_users as $uuss) {
            $purchase = Purchase::where('user_id', $uuss->id)->first();
            if ($purchase) {
                $Lv3active = $Lv3active + 1;
            }
        }

        $teamTotalActiveMembers = $Lv1active + $Lv2active + $Lv3active;


        return view('app.main.task', compact('team_size', 'teamTotalActiveMembers', 'lv1Recharge', 'lv2Recharge', 'lv3Recharge', 'lv1Withdraw', 'lv2Withdraw', 'lv3Withdraw', 'first_level_users', 'second_level_users', 'third_level_users'));
    }


    public function history_all()
    {
        return view('app.main.history_all');
    }

    public function history_income()
    {
        return view('app.main.history_income');
    }


    public function ordered()
    {
        return redirect()->route('products', ['tab' => 'mine']);
    }

    public function checkin_history()
    {
        return view('app.main.checkin_history');
    }

    public function lucky()
    {
        return view('app.main.lucky');
    }

    public function checkin()
    {
        // check this user already check it
        $check = Checkin::where('user_id', Auth::user()->id)->orderByDesc('id')->first();
        if ($check){
            //check submit today
            $todayCheck = new Carbon($check->date);
            if ($todayCheck->isToday()){
                return redirect()->route('dashboard')->with('error', 'Already Checkin');
            }
        }

        $amo = rand(1, 6);

        //Create checkin record
        $model = new Checkin();
        $model->user_id = Auth::id();
        $model->date = Carbon::now();
        $model->amount = $amo;
        $model->save();

        //Added balance in user account
        User::where('id', Auth::user()->id)->update([
            'balance'=> Auth::user()->balance + $amo,
        ]);

        return redirect()->route('dashboard')->with('success', 'Congratulations daily checkin '.price($amo));
    }

    public function checkin_ledger()
    {
        $checkins = Checkin::where('user_id', Auth::id())->orderByDesc('id')->get();
        return view('app.main.checkin-ledger', compact('checkins'));
    }

    public function vip_commission()
    {
        return view('app.main.vip_commission');
    }

    public function team_commission_history()
    {
        return view('app.main.team_commission_history');
    }

    public function reword_history()
    {
        return view('app.main.reword_history');
    }

    public function commission()
    {
        return view('app.main.commission');
    }

    public function amount_history()
    {
        return view('app.main.amount_history');
    }

    public function package_details($id)
    {
        $package = Package::find($id);
        return view('app.main.package_details', compact('package'));
    }

    public function profile()
    {
        $user = Auth::user();
        $withdrawalAccountNumber = trim((string) ($user->gateway_address ?? ''));
        $hasWithdrawalAccount = $withdrawalAccountNumber !== '';
        $withdrawalOperator = $hasWithdrawalAccount
            ? app(WithdrawalOperatorCatalog::class)->findForPhoneAndCode(
                $user->phone_code ?? null,
                (string) ($user->gateway_method ?? '')
            )
            : null;
        $withdrawalAccountLabel = $withdrawalOperator['name'] ?? 'Compte enregistré';
        $maskedWithdrawalAccount = $hasWithdrawalAccount
            ? '•••• ' . substr($withdrawalAccountNumber, -4)
            : null;
        $referralCommissionTotal = UserLedger::query()
            ->where('user_id', $user->id)
            ->where('reason', 'commission')
            ->where('status', 'approved')
            ->sum('amount');

        $totalProductRevenue = UserLedger::query()
            ->where('user_id', $user->id)
            ->where('reason', 'daily_income')
            ->where('status', 'approved')
            ->sum('credit');

        return view('app.main.profile', compact(
            'referralCommissionTotal',
            'totalProductRevenue',
            'hasWithdrawalAccount',
            'withdrawalAccountLabel',
            'maskedWithdrawalAccount'
        ));
    }

    public function team()
    {
        return view('app.main.team.index');
    }


    public function recharge()
    {
        $activeCountryCodes = Schema::hasTable('payment_countries')
            ? PaymentCountry::where('is_active', true)->pluck('country_code')->all()
            : array_keys(config('ppaypros.countries', []));

        $ppayprosCountries = collect(config('ppaypros.countries', []))
            ->filter(function (array $country, string $countryCode) use ($activeCountryCodes) {
                return in_array(strtoupper($countryCode), $activeCountryCodes, true);
            })
            ->map(function (array $country, string $countryCode) {
                $country['country_code'] = $countryCode;
                $country['configured'] = filled($country['mch_no'] ?? null)
                    && filled($country['app_id'] ?? null)
                    && filled($country['private_key'] ?? null);

                return $country;
            });

        $countryCode = app(PpayprosClient::class)->countryCodeForPhoneCode(auth()->user()->phone_code ?? null);
        $methodsQuery = PaymentMethod::where('status', 'active');
        if (Schema::hasTable('payment_countries') && (!$countryCode || !PaymentCountry::where('country_code', $countryCode)->where('is_active', true)->exists())) {
            $methodsQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'country_code')) {
            $countryCode
                ? $methodsQuery->where('country_code', $countryCode)
                : $methodsQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'operation_type')) {
            $methodsQuery->whereIn('operation_type', ['deposit', 'both']);
        }
        $paymentMethods = $methodsQuery->orderBy('id')->get();

        return view('app.main.recharge.index', compact('ppayprosCountries', 'paymentMethods', 'countryCode'));
    }

    public function recharge_method()
    {
        $countryCode = app(PpayprosClient::class)->countryCodeForPhoneCode(auth()->user()->phone_code ?? null);
        $methodsQuery = PaymentMethod::where('status', 'active');
        if (Schema::hasTable('payment_countries') && (!$countryCode || !PaymentCountry::where('country_code', $countryCode)->where('is_active', true)->exists())) {
            $methodsQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'country_code')) {
            $countryCode
                ? $methodsQuery->where('country_code', $countryCode)
                : $methodsQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'operation_type')) {
            $methodsQuery->whereIn('operation_type', ['deposit', 'both']);
        }
        $paymentMethods = $methodsQuery->orderBy('id')->get();

        return view('app.main.recharge.index_method', compact('paymentMethods'));
    }

    public function deposit_confirm(Request $request){
        $minimumRechargeFcfa = (int) config('currency.minimum_recharge_fcfa', 3000);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . $minimumRechargeFcfa, 'max:1000000000'],
            'paymethod' => ['required', 'string', 'max:150'],
            'transaction_id' => ['required', 'string', 'max:128', 'unique:deposits,transaction_id'],
            'phone_number' => ['nullable', 'string', 'max:40'],
        ], [
            'amount.min' => 'Le dépôt minimum est de ' . number_format($minimumRechargeFcfa, 0, ',', ' ') . ' FCFA.',
        ]);

        $countryCode = app(PpayprosClient::class)->countryCodeForPhoneCode(Auth::user()->phone_code ?? null);
        $methodsQuery = PaymentMethod::where('status', 'active');
        if (Schema::hasTable('payment_countries') && (!$countryCode || !PaymentCountry::where('country_code', $countryCode)->where('is_active', true)->exists())) {
            $methodsQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'country_code')) {
            $countryCode
                ? $methodsQuery->where('country_code', $countryCode)
                : $methodsQuery->whereRaw('1 = 0');
        }
        if (Schema::hasColumn('payment_methods', 'operation_type')) {
            $methodsQuery->whereIn('operation_type', ['deposit', 'both']);
        }

        $method = $methodsQuery->where('name', $data['paymethod'])->first();
        if (!$method) {
            return back()->with('error', 'Ce moyen de paiement n’est pas disponible pour le pays de votre compte.');
        }

        $amount = round((float) $data['amount'], 4);
        if (
            $amount <= 0
            || ($method->minimum_recharge > 0 && $amount < (float) $method->minimum_recharge)
            || ($method->maximum_recharge > 0 && $amount > (float) $method->maximum_recharge)
        ) {
            return back()->with('error', 'Le montant ne respecte pas les limites du moyen de paiement.');
        }

        $model = new Deposit();
        $model->user_id = Auth::id();
        $model->method_name = $method->name;
        $model->order_id = (string) \Illuminate\Support\Str::uuid();
        $model->transaction_id = trim($data['transaction_id']);
        $model->number = $data['phone_number'] ?? null;
        $model->amount = $amount;
        $model->charge_amount = 0;
        $model->final_amount = $amount;
        $model->date = date('d-m-Y H:i:s');
        $model->status = 'pending';
        $model->save();
        return redirect()->route('user.recharge')->with('success', 'Successful');
    }

    public function deposit_history()
    {
        return view('app.main.deposit_history');
    }

    public function payment(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'amount' => 'required|numeric',
            'transaction_id' => 'required',
            'method_' => 'required',
        ]);

        if ($validate->fails()){
            return redirect()->back()->with('message', 'Incorrect Deposit');
        }

        $amount = round((float) $request->input('amount'), 4);
        $user_id = \auth()->id();
        $model = new Deposit();
        $model->user_id = $user_id;
        $model->method_name = $request->method_;
        $model->order_id = rand(0,999999).rand(0,999999);
        $model->transaction_id = $request->transaction_id;
        $model->amount = $amount;
        $model->final_amount = $amount;
        $model->date = date('d-m-Y H:i:s');
        $model->status = 'pending';
        $model->save();

        //Create user ledger
        $ledger = new UserLedger();
        $ledger->user_id = $user_id;
        $ledger->reason = 'user_deposit';
        $ledger->perticulation = 'user deposit using externals';
        $ledger->amount = $amount;
        $ledger->debit = $amount;
        $ledger->status = 'pending';
        $ledger->date = date('y-m-d');
        $ledger->save();
        return redirect()->back()->with('message', 'Deposit Success.');
    }

    public function update_profile(Request $request)
    {
        $user = User::find(Auth::id());
        $path = uploadImage(false, $request, 'photo', 'upload/profile/', 200, 200, $user->photo);
        $user->photo = $path ?? $user->photo;

        $user->update();
        return redirect()->route('my.profile')->with('success', 'Successful');
    }

    public function personal_details()
    {
        $user = Auth::user();
        $phone = trim((string) $user->phone);
        $phoneCode = trim((string) $user->phone_code);
        $phoneDisplay = $phone !== ''
            ? trim($phoneCode . ' ' . $phone)
            : '—';
        $storedEmail = trim((string) $user->email);
        $email = str_ends_with(strtolower($storedEmail), '@users.invalid')
            ? ''
            : $storedEmail;

        return view('app.main.update_personal_details', compact('phoneDisplay', 'email'));
    }

    public function personal_details_submit(Request $request)
    {
        $user = Auth::user();
        $emailInput = trim((string) $request->input('email', ''));
        $request->merge(['email' => $emailInput === '' ? null : $emailInput]);

        $validated = $request->validate([
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
        ]);

        if (!empty($validated['email'])) {
            $user->email = strtolower($validated['email']);
            $user->email_verified_at = null;
            $user->save();
        }

        return redirect()
            ->route('user.personal-details')
            ->with('success', 'Informations enregistrées.');
    }

     
    public function invite(){
        $user = Auth::user();

        //First Level Users
        $first_level_users = User::where('ref_by', $user->ref_id)->get();
        $first_level_users_ids = [];
        foreach ($first_level_users as $user){
            array_push($first_level_users_ids, $user->id);
        }

        //Second Level Users
        $second_level_users_ids = [];
        foreach ($first_level_users as $element) {
            $users = User::where('ref_by', $element->ref_id)->get();
            foreach ($users as $user){
                array_push($second_level_users_ids, $user->id);
            }
        }
        $second_level_users = User::whereIn('id', $second_level_users_ids)->get();

        //Third Level Users
        $third_level_users_ids = [];
        foreach ($second_level_users as $element) {
            $users = User::where('ref_by', $element->ref_id)->get();
            foreach ($users as $user){
                array_push($third_level_users_ids, $user->id);
            }
        }
        $third_level_users = User::whereIn('id', $third_level_users_ids)->get();
        $team_size = $first_level_users->count() + $second_level_users->count() + $third_level_users->count();

        //Get level wise user ids
        $first_ids = $first_level_users->pluck('id'); //first
        $second_ids = $second_level_users->pluck('id'); //Second
        $third_ids = $third_level_users->pluck('id'); //Third

        $lv1Recharge = Deposit::whereIn('user_id', $first_ids)->where('status', 'approved')->sum('amount');
        $lv2Recharge = Deposit::whereIn('user_id', $second_ids)->where('status', 'approved')->sum('amount');
        $lv3Recharge = Deposit::whereIn('user_id', $third_ids)->where('status', 'approved')->sum('amount');
        $lvTotalDeposit = $lv1Recharge + $lv2Recharge + $lv3Recharge;

        $lv1PendingRecharge = Deposit::whereIn('user_id', $first_ids)->where('status', 'pending')->sum('amount');
        $lv2PendingRecharge = Deposit::whereIn('user_id', $second_ids)->where('status', 'pending')->sum('amount');
        $lv3PendingRecharge = Deposit::whereIn('user_id', $third_ids)->where('status', 'pending')->sum('amount');
        $lvTotalPendingDeposit = $lv1PendingRecharge + $lv2PendingRecharge + $lv3PendingRecharge;

        $lv1Withdraw = Withdrawal::whereIn('user_id', $first_ids)->where('status', 'approved')->sum('amount');
        $lv2Withdraw = Withdrawal::whereIn('user_id', $second_ids)->where('status', 'approved')->sum('amount');
        $lv3Withdraw = Withdrawal::whereIn('user_id', $third_ids)->where('status', 'approved')->sum('amount');
        $lvTotalWithdraw = $lv1Withdraw + $lv2Withdraw + $lv3Withdraw;

        $activeMembers1 = Deposit::whereIn('user_id', $first_ids)->where('status', 'approved')->groupBy('user_id')->count();
        $activeMembers2 = Deposit::whereIn('user_id', $second_ids)->where('status', 'approved')->groupBy('user_id')->count();
        $activeMembers3 = Deposit::whereIn('user_id', $third_ids)->where('status', 'approved')->groupBy('user_id')->count();

        $totalInvestment = Purchase::whereIn('user_id', array_merge($first_ids->toArray(), $second_ids->toArray(), $third_ids->toArray()))->sum('amount');
        $totalLevelInvest1 = Purchase::whereIn('user_id', array_merge($first_ids->toArray()))->sum('amount');
        $totalLevelInvest2 = Purchase::whereIn('user_id', array_merge($second_ids->toArray()))->sum('amount');
        $totalLevelInvest3 = Purchase::whereIn('user_id', array_merge($third_ids->toArray()))->sum('amount');

        $levelTotalCommission1 = UserLedger::where('user_id', \auth()->id())->where('reason', 'commission')->where('step', 'first')->sum('amount');
        $levelTotalCommission2 = UserLedger::where('user_id', \auth()->id())->where('reason', 'commission')->where('step', 'second')->sum('amount');
        $levelTotalCommission3 = UserLedger::where('user_id', \auth()->id())->where('reason', 'commission')->where('step', 'third')->sum('amount');

        $activerecharge1 = Deposit::whereIn('user_id', $first_ids)->where('status', 'approved')->sum('amount');
        $activerecharge2 = Deposit::whereIn('user_id', $second_ids)->where('status', 'approved')->sum('amount');
        $activerecharge3 = Deposit::whereIn('user_id', $third_ids)->where('status', 'approved')->sum('amount');

        return view('app.main.invite', compact(
            'first_level_users',
            'second_level_users',
            'third_level_users',
            'team_size',
            'lvTotalDeposit',
            'lvTotalWithdraw',
            'lvTotalPendingDeposit',
            'lv1Recharge',
            'lv2Recharge',
            'lv3Recharge',
            'lv1Withdraw',
            'lv2Withdraw',
            'lv3Withdraw',
            'activeMembers1',
            'activeMembers2',
            'activeMembers3',
            'totalInvestment',
            'levelTotalCommission1',
            'levelTotalCommission2',
            'levelTotalCommission3',
            'totalLevelInvest1',
            'totalLevelInvest2',
            'totalLevelInvest3',
            'activerecharge1',
            'activerecharge2',
            'activerecharge3',
        ));
        
    }


    public function service()
    {
        $setting = Setting::query()->first();
        $telegramSupportUrl = $setting?->telegram;
        $telegramChannelUrl = $setting?->channel;

        return view('app.main.service', compact('telegramSupportUrl', 'telegramChannelUrl'));
    }
    public function add_bank()
    {
        $user = Auth::user();
        $countryName = config('countries.phone_codes.' . $user->phone_code, '');
        $operators = app(WithdrawalOperatorCatalog::class)->forPhoneCode($user->phone_code);

        return view('app.main.bank.index', compact('user', 'countryName', 'operators'));
    }

    public function add_bank_setup()
    {
        return $this->add_bank();
    }
    public function add_bank_setup_confirm(Request $request)
    {
        $user = Auth::user();
        $operator = app(WithdrawalOperatorCatalog::class)
            ->findForPhoneAndCode($user->phone_code, (string) $request->input('gateway_method'));

        $validate = Validator::make($request->all(), [
            'realname' => 'required|string|max:150',
            'gateway_method' => 'required|string|max:50',
            'gateway_address' => 'required|string|max:120',
        ]);

        if ($validate->fails()) {
            return redirect()->route('user.bank')->withErrors($validate->errors());
        }

        if (!$operator) {
            return redirect()->route('user.bank')
                ->withErrors(['gateway_method' => 'Cet opérateur n’est pas disponible dans le pays de votre compte.']);
        }

        $user->realname = $request->realname;
        $user->gateway_address = $request->gateway_address;
        $user->gateway_method = $request->gateway_method;
        $user->bank_name = $operator['name'];
        $user->update();
        return redirect()->route('user.bank')->with('success', 'Moyen de retrait enregistré.');
    }

    public function appreview()
    {
        return view('app.main.appreview');
    }

    public function rule()
    {
        return view('app.main.rule');
    }

    public function partner()
    {
        return view('app.main.partner');
    }

    public function setting_change_password(Request $request)
    {
        $data = $request->validate([
            'old_password' => ['required', 'string', 'max:255'],
            'new_password' => ['required', 'string', 'min:12', 'max:255', 'same:confirm_password'],
            'confirm_password' => ['required', 'string', 'max:255'],
        ]);

        $user = User::findOrFail(Auth::id());
        if (!Hash::check($data['old_password'], $user->password)) {
            return back()->withErrors(['old_password' => 'Mot de passe actuel incorrect.']);
        }

        $user->password = Hash::make($data['new_password']);
        $user->save();
        $request->session()->regenerate();

        return back()->with('success', 'Mot de passe modifié.');
    }

    public function download_apk()
    {
        $file = public_path('strg.apk');
        return response()->file($file, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Content-Disposition' => 'attachment; filename="strg.apk"',
        ]);
    }
}







