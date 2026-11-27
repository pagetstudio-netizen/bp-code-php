<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use Illuminate\Console\Command;

class FailStaleDeposits extends Command
{
    protected $signature = 'deposits:fail-stale';

    protected $description = 'Marque échoués les dépôts sans confirmation après 30 minutes.';

    public function handle(): int
    {
        $failedCount = Deposit::query()
            ->whereIn('status', ['pending', 'inactive'])
            ->where('created_at', '<=', now()->subMinutes(30))
            ->update([
                'status' => 'failed',
                'feedback' => 'Échec automatique : aucune confirmation après 30 minutes.',
                'updated_at' => now(),
            ]);

        $this->info("{$failedCount} dépôt(s) en attente marqué(s) échoué(s).");

        return self::SUCCESS;
    }
}
