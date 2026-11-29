<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\User;

class WithdrawalProductGate
{
    public const BLOCKED_MESSAGE = 'Vous devez disposer d’un produit actif pour pouvoir effectuer un retrait.';

    public function isBlocked(User $user, bool $lockForUpdate = false): bool
    {
        $query = Purchase::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereNull('revoked_at')
            ->whereHas('package');

        if ($lockForUpdate) {
            return $query->lockForUpdate()->first() === null;
        }

        return !$query->exists();
    }
}
