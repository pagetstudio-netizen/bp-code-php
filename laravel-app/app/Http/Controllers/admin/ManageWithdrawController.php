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

class ManageWithdrawController extends Controller
{
    public function pendingWithdraw ()
    {
        $title = 'Pending';
        $withdraws = Withdrawal::with(['user', 'payment_method'])->where('status', 'pending')->orderByDesc('id')->get();
        return view('admin.pages.withdraw.list', compact('withdraws', 'title'));
    }

    public function rejectedWithdraw()
    {
        $title = 'Rejected';
        $withdraws = Withdrawal::with(['user', 'payment_method'])->where('status', 'rejected')->orderByDesc('id')->get();
        return view('admin.pages.withdraw.list', compact('withdraws', 'title'));
    }

    public function approvedWithdraw()
    {
        $title = 'Approved';
        $withdraws = Withdrawal::with(['user', 'payment_method'])->where('status', 'approved')->orderByDesc('id')->get();
        return view('admin.pages.withdraw.list', compact('withdraws', 'title'));
    }

    public function processWithdraw()
    {
        $title = 'Process';
        $withdraws = Withdrawal::with(['user', 'payment_method'])->where('status', 'processing')->orderByDesc('id')->get();
        return view('admin.pages.withdraw.list', compact('withdraws', 'title'));
    }

    public function withdrawStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'trx' => 'nullable|string|max:128',
            'note' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $id) {
            $withdraw = Withdrawal::query()->lockForUpdate()->findOrFail($id);

            if ($withdraw->status !== 'pending') {
                return;
            }

            if ($request->status === 'approved') {
                $withdraw->trx = $request->trx;
            } else {
                $user = User::query()->lockForUpdate()->findOrFail($withdraw->user_id);
                $refundAmount = (float) $withdraw->amount;
                $user->income = (float) $user->income + $refundAmount;
                $user->save();

                $ledger = new UserLedger();
                $ledger->user_id = $user->id;
                $ledger->reason = 'withdraw_refund';
                $ledger->perticulation = 'Withdrawal rejected by administrator';
                $ledger->amount = $refundAmount;
                $ledger->credit = $refundAmount;
                $ledger->status = 'approved';
                $ledger->save();
            }

            $withdraw->status = $request->status;
            $withdraw->admin_feedback = $request->note;
            $withdraw->save();
        });

        return redirect()->back()->with('success', 'Withdraw status change successfully.');
    }
}
