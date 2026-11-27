<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Api\OnepayController;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminLedger;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManageWithdrawController extends Controller
{
    public function pendingWithdraw(Request $request)
    {
        return $this->withdrawList($request, 'pending', 'En attente');
    }

    public function allWithdraw(Request $request)
    {
        return $this->withdrawList($request, 'all', 'Tous');
    }

    public function rejectedWithdraw(Request $request)
    {
        return $this->withdrawList($request, 'rejected', 'Refusés');
    }

    public function approvedWithdraw(Request $request)
    {
        return $this->withdrawList($request, 'approved', 'Approuvés');
    }

    public function processWithdraw(Request $request)
    {
        return $this->withdrawList($request, 'processing', 'En traitement');
    }

    private function withdrawList(Request $request, string $status, string $title)
    {
        $countries = collect([
            (object) ['code' => 'BJ', 'name' => 'Bénin', 'phone_code' => '+229'],
            (object) ['code' => 'TG', 'name' => 'Togo', 'phone_code' => '+228'],
            (object) ['code' => 'CI', 'name' => 'Côte d’Ivoire', 'phone_code' => '+225'],
            (object) ['code' => 'CM', 'name' => 'Cameroun', 'phone_code' => '+237'],
        ]);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', Rule::in($countries->pluck('code')->all())],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = Withdrawal::with(['user', 'payment_method'])->orderByDesc('id');
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('trx', 'like', '%' . $search . '%')
                    ->orWhere('oid', 'like', '%' . $search . '%')
                    ->orWhere('provider_order_id', 'like', '%' . $search . '%')
                    ->orWhere('provider_transfer_id', 'like', '%' . $search . '%')
                    ->orWhere('provider_status', 'like', '%' . $search . '%')
                    ->orWhere('number', 'like', '%' . $search . '%')
                    ->orWhere('method_name', 'like', '%' . $search . '%')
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

        $withdraws = $query->paginate(25)->withQueryString();
        $statusCounts = [
            'pending' => Withdrawal::query()->where('status', 'pending')->count(),
            'processing' => Withdrawal::query()->where('status', 'processing')->count(),
            'approved' => Withdrawal::query()->where('status', 'approved')->count(),
            'rejected' => Withdrawal::query()->where('status', 'rejected')->count(),
            'all' => Withdrawal::query()->count(),
        ];

        return view('admin.pages.withdraw.list', compact('withdraws', 'title', 'filters', 'countries', 'status', 'statusCounts'));
    }

    public function withdrawStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'trx' => 'nullable|string|max:128',
            'note' => 'required|string|max:1000',
        ]);

        $result = DB::transaction(function () use ($request, $id) {
            $withdraw = Withdrawal::query()->lockForUpdate()->findOrFail($id);

            if ($withdraw->provider === 'ppaypros') {
                return 'provider';
            }
            if ($withdraw->status !== 'pending') {
                return 'not_pending';
            }

            if ($request->status === 'approved') {
                $withdraw->trx = $request->trx;
            } else {
                $user = User::query()->lockForUpdate()->findOrFail($withdraw->user_id);
                $refundAmount = round((float) $withdraw->amount, 2);
                if (!is_finite($refundAmount) || $refundAmount <= 0) {
                    return 'invalid_amount';
                }
                $user->balance = round((float) $user->balance + $refundAmount, 2);
                $user->save();

                $ledger = new UserLedger();
                $ledger->user_id = $user->id;
                $ledger->reason = 'withdraw_refund';
                $ledger->perticulation = 'Withdrawal rejected by administrator';
                $ledger->amount = $refundAmount;
                $ledger->credit = $refundAmount;
                $ledger->debit = 0;
                $ledger->status = 'approved';
                $ledger->save();
            }

            $withdraw->status = $request->status;
            $withdraw->admin_feedback = $request->note;
            $withdraw->save();
            return 'updated';
        });

        if ($result === 'provider') {
            return redirect()->back()->with('error', 'Les retraits PPayPros ne peuvent être validés que par la confirmation du fournisseur.');
        }
        if ($result !== 'updated') {
            return redirect()->back()->with('error', 'Le retrait n’était plus en attente. Aucun nouveau crédit n’a été ajouté.');
        }

        return redirect()->back()->with('success', 'Withdraw status change successfully.');
    }
}
