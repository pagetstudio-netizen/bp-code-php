<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\User;

class DirectReferralInvestmentGate
{
    public function isBlocked(User $user): bool
    {
        if (!(bool) ($user->withdrawal_requires_invite ?? false)) {
            return false;
        }

        if (!filled($user->ref_id)) {
            return true;
        }

        $directReferralIds = User::query()
            ->where('ref_by', $user->ref_id)
            ->select('id');

        return !Purchase::query()
            ->whereIn('user_id', $directReferralIds)
            ->where('amount', '>', 0)
            ->exists();
    }
}
