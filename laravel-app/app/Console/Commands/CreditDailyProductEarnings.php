<?php

namespace App\Console\Commands;

use App\Services\DailyProductEarningService;
use Illuminate\Console\Command;

class CreditDailyProductEarnings extends Command
{
    protected $signature = 'products:credit-daily-earnings {--limit=500}';

    protected $description = 'Crédite les gains des produits arrivés à échéance de 24 heures.';

    public function handle(DailyProductEarningService $service): int
    {
        $processed = $service->processDue((int) $this->option('limit'));
        $this->info("{$processed} crédit(s) quotidien(s) traité(s).");

        return self::SUCCESS;
    }
}
