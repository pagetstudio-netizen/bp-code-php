<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Purchase extends Model
{
    use HasFactory;

    public function scheduleDailyEarningsFrom(Carbon $purchasedAt, int $cycleDays): void
    {
        $purchasedAt = $purchasedAt->copy();
        $this->created_at = $purchasedAt;
        $this->date = $purchasedAt->copy()->addDay()->format('Y-m-d H:i:s');
        $this->validity = $purchasedAt->copy()->addDays(max(1, $cycleDays))->format('Y-m-d H:i:s');
    }

    public function creditedIncomeCentsForCycles(int $completedCycles): ?int
    {
        if ($this->total_income_snapshot === null) {
            return null;
        }

        $totalCycles = max(1, (int) ($this->total_cycles_snapshot ?? 0));
        $completedCycles = min($totalCycles, max(0, $completedCycles));
        $totalCents = max(0, (int) round((float) $this->total_income_snapshot * 100));
        $baseCentsPerCycle = intdiv($totalCents, $totalCycles);
        $remainderCents = $totalCents % $totalCycles;

        return ($baseCentsPerCycle * $completedCycles) + min($completedCycles, $remainderCents);
    }

    public function getCreditedIncomeAttribute(): ?float
    {
        $creditedCents = $this->creditedIncomeCentsForCycles((int) ($this->paid_cycles ?? 0));

        return $creditedCents === null ? null : $creditedCents / 100;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}
