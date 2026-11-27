<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DailyProductEarningService
{
    public function processDue(int $batchSize = 500): int
    {
        $batchSize = max(1, min(1000, $batchSize));
        $now = now();
        $purchaseIds = Purchase::query()
            ->where('status', 'active')
            ->where('date', '<=', $now->format('Y-m-d H:i:s'))
            ->orderBy('id')
            ->limit($batchSize)
            ->pluck('id');

        $processed = 0;
        foreach ($purchaseIds as $purchaseId) {
            $processed += DB::transaction(
                fn () => $this->creditPurchase($purchaseId),
                3
            );
        }

        return $processed;
    }

    private function creditPurchase(int $purchaseId): int
    {
        $purchase = Purchase::query()->lockForUpdate()->find($purchaseId);
        if (!$purchase || $purchase->status !== 'active') {
            return 0;
        }

        try {
            $dueAt = Carbon::parse($purchase->date);
        } catch (\Throwable $exception) {
            Log::warning('Daily product earning skipped because its due date is invalid.', [
                'purchase_id' => $purchase->id,
            ]);
            $purchase->status = 'inactive';
            $purchase->save();

            return 0;
        }

        $now = now();
        if ($dueAt->isAfter($now)) {
            return 0;
        }

        $user = User::query()->lockForUpdate()->find($purchase->user_id);
        $package = Package::query()->find($purchase->package_id);
        if (!$user || !$package) {
            $purchase->status = 'inactive';
            $purchase->save();

            return 0;
        }

        $validityDays = (int) $package->validity;
        if ($validityDays < 1) {
            $purchase->status = 'inactive';
            $purchase->save();

            return 0;
        }

        try {
            $expiresAt = $purchase->validity
                ? Carbon::parse($purchase->validity)
                : Carbon::parse($purchase->created_at ?? $purchase->date)->addDays($validityDays);
        } catch (\Throwable $exception) {
            Log::warning('Daily product earning skipped because its expiry date is invalid.', [
                'purchase_id' => $purchase->id,
            ]);
            $purchase->status = 'inactive';
            $purchase->save();

            return 0;
        }

        if ($dueAt->greaterThan($expiresAt)) {
            $purchase->status = 'inactive';
            $purchase->save();

            return 0;
        }

        $durationDays = max(1, (int) (
            $purchase->total_cycles_snapshot
            ?: ($purchase->created_at
                ? Carbon::parse($purchase->created_at)->diffInDays($expiresAt)
                : $validityDays)
        ));
        $paidCycles = max(0, (int) ($purchase->paid_cycles ?? 0));
        if ($purchase->total_income_snapshot !== null) {
            if ($paidCycles >= $durationDays) {
                $purchase->status = 'inactive';
                $purchase->save();

                return 0;
            }

            $totalCents = max(0, (int) round((float) $purchase->total_income_snapshot * 100));
            $baseCentsPerCycle = intdiv($totalCents, $durationDays);
            $remainderCents = $totalCents % $durationDays;
            $amountCents = $baseCentsPerCycle + ($paidCycles < $remainderCents ? 1 : 0);
            $amount = $amountCents / 100;
            $purchase->paid_cycles = $paidCycles + 1;
        } else {
            // Keep the original cent-rounded behavior for subscriptions created before payout snapshots existed.
            $amount = round((float) $purchase->daily_income, 2);
        }

        if (!is_finite($amount) || $amount <= 0) {
            $purchase->status = 'inactive';
            $purchase->save();

            return 0;
        }

        $user->balance = round((float) $user->balance + $amount, 2);
        $user->save();

        $nextDueAt = $dueAt->copy()->addDay();
        $purchase->date = $nextDueAt->format('Y-m-d H:i:s');
        if ($nextDueAt->greaterThan($expiresAt)) {
            $purchase->status = 'inactive';
        }
        $purchase->save();

        $ledger = new UserLedger();
        $ledger->user_id = $user->id;
        $ledger->reason = 'daily_income';
        $ledger->perticulation = $package->name . ' — crédit automatique quotidien';
        $ledger->amount = $amount;
        $ledger->credit = $amount;
        $ledger->debit = 0;
        $ledger->status = 'approved';
        $ledger->save();

        return 1;
    }
}
