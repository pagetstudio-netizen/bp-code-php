<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Bonus;
use App\Models\Commission;
use App\Models\Deposit;
use App\Models\Mining;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Services\Ppaypros\PpayprosPaymentStatusService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManageUserController extends Controller
{
    public function customers()
    {
        $users = User::where('id', '!=', '1')->orderByDesc('id')->paginate(90);
        return view('admin.pages.users.users', compact('users'));
    }

    public function customersStatus($id)
    {
        $user = User::findOrFail($id);
        if ($user->status == 'active') {
            $user->status = 'inactive';
            $user->ban_unban = 'ban';
        } else {
            $user->status = 'active';
            $user->ban_unban = 'unban';
        }
        $user->update();
        return redirect()->route('admin.customer.index')->with('success', 'Successfully changed user status.');
    }

    public function user_acc_login(Request $request, $id)
    {
        $user = User::findOrFail($id);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Successfully logged in into user panel from admin panel.');
    }

    public function user_acc_password(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:users,id'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
        ]);

        $user = User::findOrFail($data['id']);
        $user->password = Hash::make($data['password']);
        $user->save();

        return response()->json(['status' => true, 'message' => 'User password updated.']);
    }

    public function pendingPayment(Request $request)
    {
        return $this->paymentList($request, 'pending', 'En attente');
    }

    public function allPayment(Request $request)
    {
        return $this->paymentList($request, 'all', 'Tous');
    }

    public function rejectedPayment(Request $request)
    {
        return $this->paymentList($request, 'rejected', 'Refusés');
    }

    public function approvedPayment(Request $request)
    {
        return $this->paymentList($request, 'approved', 'Approuvés');
    }

    private function paymentList(Request $request, string $status, string $title)
    {
        $countries = $this->countryOptions();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', Rule::in($countries->pluck('code')->all())],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $statusValues = $this->paymentStatusValues($status);
        $query = Deposit::with('user')->orderByDesc('id');
        if ($statusValues !== null) {
            $query->whereIn('status', $statusValues);
        }
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('transaction_id', 'like', '%' . $search . '%')
                    ->orWhere('order_id', 'like', '%' . $search . '%')
                    ->orWhere('provider_order_id', 'like', '%' . $search . '%')
                    ->orWhere('provider_status', 'like', '%' . $search . '%')
                    ->orWhere('number', 'like', '%' . $search . '%')
                    ->orWhere('method_number', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('phone', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%')
                            ->orWhere('ref_id', 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%')
                            ->orWhere('username', 'like', '%' . $search . '%');
                    });
            });
        }
        if (!empty($filters['country'])) {
            $phoneCode = $countries->firstWhere('code', $filters['country'])->phone_code;
            $query->whereHas('user', fn ($userQuery) => $userQuery->where('phone_code', $phoneCode));
        }
        if (!empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $payments = $query->paginate(25)->withQueryString();
        $statusCounts = [
            'pending' => Deposit::query()->whereIn('status', $this->paymentStatusValues('pending'))->count(),
            'approved' => Deposit::query()->whereIn('status', $this->paymentStatusValues('approved'))->count(),
            'rejected' => Deposit::query()->whereIn('status', $this->paymentStatusValues('rejected'))->count(),
            'all' => Deposit::query()->count(),
        ];

        return view('admin.pages.payment.list', compact('payments', 'title', 'filters', 'countries', 'status', 'statusCounts'));
    }

    private function paymentStatusValues(string $status): ?array
    {
        return match ($status) {
            'pending' => ['pending', 'inactive', 'processing'],
            'approved' => ['approved', 'active'],
            'rejected' => ['rejected', 'failed'],
            default => null,
        };
    }

    private function countryOptions()
    {
        $defaults = [
            ['code' => 'BJ', 'name' => 'Bénin', 'phone_code' => '+229'],
            ['code' => 'TG', 'name' => 'Togo', 'phone_code' => '+228'],
            ['code' => 'CI', 'name' => 'Côte d’Ivoire', 'phone_code' => '+225'],
            ['code' => 'CM', 'name' => 'Cameroun', 'phone_code' => '+237'],
        ];

        return collect($defaults)->map(fn (array $country) => (object) $country);
    }

    public function paymentStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return $data['status'] === 'approved'
            ? $this->paymentStatusApproved($request, $id)
            : $this->paymentStatusRejected($request, $id);
    }

    public function search()
    {
        return view('admin.pages.users.search');
    }

    public function searchSubmit(Request $request)
    {
        if ($request->search){
            $user = User::where('ref_id', $request->search)->orWhere('phone', $request->search)->first();
            if ($user){
                return view('admin.pages.users.search', compact('user'));
            }
        }
        return redirect()->route('admin.search.user')->with('error', 'OOPs User not found.');
    }

    public function purchaseRecord()
    {
        $users = User::where('invest_balance', '>', 0)->orderByDesc('id')->paginate(25);
        return view('admin.pages.users.purchase-record', compact('users'));
    }

    public function continue_mining()
    {
        $lists = Mining::orderByDesc('id')->paginate(20);
        return view('admin.pages.mining.index', compact('lists'));
    }

    //Bonus
    public function bonusCode(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:users,id'],
            'bonus' => ['required', 'string', 'max:100'],
        ]);
        $bonus = Bonus::where('code', $data['bonus'])->first();
        if ($bonus){
            if ($bonus->status == 'active'){
                User::whereKey($data['id'])->update(['bonus_code' => trim($data['bonus'])]);
                return response()->json(['status'=>true, 'message'=>'Successfully sent bonus code.']);
            }else{
                return response()->json(['status'=>true, 'message'=>'Bonus code not activate.']);
            }
        }else{
            return response()->json(['status'=>true, 'message'=>'Bonus not found.']);
        }
    }


    public function unban($id)
    {
        $user = User::findOrFail($id);
        $user->ban_unban = 'unban';
        $user->status = 'active';
        $user->save();
        return redirect()->back()->with('success', 'User Unban successful.');
    }


    public function ban($id)
    {
        $user = User::findOrFail($id);
        $user->ban_unban = 'ban';
        $user->status = 'inactive';
        $user->save();
        return redirect()->back()->with('success', 'User ban successful.');
    }

    public function paymentStatusRejected(Request $request, $id)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $result = DB::transaction(function () use ($id, $data) {
            $payment = Deposit::query()->lockForUpdate()->findOrFail($id);

            if ($payment->provider === 'ppaypros') {
                if (PpayprosPaymentStatusService::isProviderRejected($payment->provider_status)) {
                    return 'provider_rejected';
                }
                if ($payment->provider_status === 'paid') {
                    return 'provider_paid';
                }
            }
            if (!in_array($payment->status, ['pending', 'inactive', 'failed', 'processing'], true)) {
                return 'not_pending';
            }

            $payment->status = 'rejected';
            $payment->feedback = $data['reason'];
            $payment->save();

            return 'rejected';
        });

        if ($result === 'provider_rejected') {
            return back()->with('error', 'Le fournisseur a rejeté ce dépôt; il ne peut pas être annulé une seconde fois depuis le panel.');
        }
        if ($result === 'provider_paid') {
            return back()->with('error', 'Le fournisseur indique que le paiement est reçu; vérifiez son statut avant toute action manuelle.');
        }
        if ($result !== 'rejected') {
            return back()->with('error', 'Seul un dépôt en attente peut être refusé. Aucun solde n’a été modifié.');
        }

        return back()->with('success', 'Le dépôt a été refusé et son historique est conservé.');
    }

    public function paymentStatusPending(Request $request, $id)
    {
        return back()->with('error', 'Un dépôt traité ne peut pas être remis en attente depuis cette page.');
    }

    public function paymentStatusApproved(Request $request, $id)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $result = DB::transaction(function () use ($id, $data) {
            $payment = Deposit::query()->lockForUpdate()->findOrFail($id);

            if ($payment->provider === 'ppaypros') {
                if (PpayprosPaymentStatusService::isProviderRejected($payment->provider_status)) {
                    return 'provider_rejected';
                }
                if ($payment->provider_status === 'paid') {
                    return 'provider_paid';
                }
            }
            if (!in_array($payment->status, ['pending', 'inactive', 'failed', 'processing'], true)) {
                return 'not_pending';
            }

            $user = User::query()->lockForUpdate()->findOrFail($payment->user_id);
            $depositAmount = (float) $payment->amount;
            $amount = round($payment->final_amount !== null ? (float) $payment->final_amount : $depositAmount, 2);
            if (!is_finite($amount) || !is_finite($depositAmount) || $amount <= 0 || $amount > $depositAmount) {
                return 'invalid_amount';
            }
            $user->balance = (float) $user->balance + $amount;
            $user->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'payment_approved';
            $ledger->perticulation = ($payment->provider === 'ppaypros'
                ? 'Dépôt approuvé manuellement : '
                : 'Dépôt approuvé : ') . $data['reason'];
            $ledger->amount = $amount;
            $ledger->credit = $amount;
            $ledger->status = 'approved';
            $ledger->save();

            $payment->status = 'approved';
            $payment->feedback = $data['reason'];
            $payment->save();

            return 'approved';
        });

        if ($result === 'provider_rejected') {
            return back()->with('error', 'Le fournisseur a rejeté ce dépôt; aucune validation manuelle n’est possible.');
        }
        if ($result === 'provider_paid') {
            return back()->with('error', 'Le fournisseur indique que le paiement est reçu; vérifiez son statut avant toute action manuelle.');
        }
        if ($result === 'invalid_amount') {
            return back()->with('error', 'Le montant du dépôt est invalide. Aucun crédit n’a été ajouté.');
        }
        if ($result !== 'approved') {
            return back()->with('error', 'Seul un dépôt en attente peut être approuvé; aucun crédit supplémentaire n’a été ajouté.');
        }

        return back()->with('success', 'Le dépôt a été approuvé et le crédit enregistré une seule fois.');
    }

    public function add_balance(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'balance' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::query()->lockForUpdate()->findOrFail($data['user_id']);
            $amount = round(fcfa_to_usd((float) $data['balance']), 2);
            $user->balance = round((float) $user->balance + $amount, 2);
            $user->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'admin_balance_adjustment';
            $ledger->perticulation = $data['reason'];
            $ledger->amount = $amount;
            $ledger->credit = $amount;
            $ledger->debit = 0;
            $ledger->status = 'approved';
            $ledger->save();
        }, 3);

        return redirect()->back()->with('success', 'User balance added successful.');
    }

   public function minus_balance(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'balance' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        $sufficient = DB::transaction(function () use ($data) {
            $user = User::query()->lockForUpdate()->findOrFail($data['user_id']);
            $amount = round(fcfa_to_usd((float) $data['balance']), 2);
            if ($amount > (float) $user->balance) {
                return false;
            }

            $user->balance = round((float) $user->balance - $amount, 2);
            $user->save();

            $ledger = new UserLedger();
            $ledger->user_id = $user->id;
            $ledger->reason = 'admin_balance_adjustment';
            $ledger->perticulation = $data['reason'];
            $ledger->amount = $amount;
            $ledger->credit = 0;
            $ledger->debit = $amount;
            $ledger->status = 'approved';
            $ledger->save();

            return true;
        }, 3);

        if (!$sufficient) {
            return redirect()->back()->with('error', 'Balance must be less than or equal to the user balance.');
        }

        return redirect()->back()->with('success', 'User balance adjusted successfully.');
    }

    public function ppss(Request $request){
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'ppss' => ['required', 'string', 'min:12', 'max:255'],
        ]);
        $user = User::findOrFail($data['user_id']);
        $user->password = Hash::make($data['ppss']);
        $user->save();

        return redirect()->back()->with('success', 'Updated Password');
    }
}



