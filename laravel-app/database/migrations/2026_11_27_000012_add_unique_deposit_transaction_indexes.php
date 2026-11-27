<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('deposits')) {
            return;
        }

        $duplicateTransactionIds = DB::table('deposits')
            ->select('transaction_id')
            ->groupBy('transaction_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        $duplicateProviderOrderIds = Schema::hasColumn('deposits', 'provider_order_id')
            && DB::table('deposits')
                ->whereNotNull('provider_order_id')
                ->select('provider_order_id')
                ->groupBy('provider_order_id')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

        if ($duplicateTransactionIds || $duplicateProviderOrderIds) {
            throw new RuntimeException(
                'Deposit transaction identifiers contain duplicates. Resolve them before applying the unique-index security migration.'
            );
        }

        $hasProviderOrderId = Schema::hasColumn('deposits', 'provider_order_id');
        Schema::table('deposits', function (Blueprint $table) use ($hasProviderOrderId) {
            $table->unique('transaction_id', 'deposits_transaction_id_unique');
            if ($hasProviderOrderId) {
                $table->unique('provider_order_id', 'deposits_provider_order_id_unique');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('deposits')) {
            return;
        }

        $hasProviderOrderId = Schema::hasColumn('deposits', 'provider_order_id');
        Schema::table('deposits', function (Blueprint $table) use ($hasProviderOrderId) {
            $table->dropUnique('deposits_transaction_id_unique');
            if ($hasProviderOrderId) {
                $table->dropUnique('deposits_provider_order_id_unique');
            }
        });
    }
};
