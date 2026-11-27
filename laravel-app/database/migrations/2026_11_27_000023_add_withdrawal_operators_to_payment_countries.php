<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payment_countries')) {
            return;
        }

        if (!Schema::hasColumn('payment_countries', 'withdrawal_operators')) {
            Schema::table('payment_countries', function (Blueprint $table) {
                $table->json('withdrawal_operators')->nullable();
            });
        }

        $operatorsByCountry = [
            'BJ' => [
                ['code' => 'bj_mtn_momo', 'name' => 'MTN MoMo', 'provider_code' => 'Bank'],
                ['code' => 'bj_moov_money', 'name' => 'Moov Money', 'provider_code' => 'Bank'],
                ['code' => 'bj_celtiis_cash', 'name' => 'Celtiis Cash', 'provider_code' => 'Bank'],
            ],
            'TG' => [
                ['code' => 'tg_mixx_yas', 'name' => 'Mixx by Yas', 'provider_code' => 'bank'],
                ['code' => 'tg_flooz', 'name' => 'Flooz', 'provider_code' => 'bank'],
            ],
            'CI' => [
                ['code' => 'ci_wave', 'name' => 'Wave', 'provider_code' => '6'],
            ],
            'CM' => [
                ['code' => 'cm_orange_money', 'name' => 'Orange Money', 'provider_code' => 'ORANGE'],
                ['code' => 'cm_mtn_momo', 'name' => 'MTN MoMo', 'provider_code' => 'MTN'],
            ],
        ];

        foreach ($operatorsByCountry as $countryCode => $operators) {
            DB::table('payment_countries')
                ->where('country_code', $countryCode)
                ->whereNull('withdrawal_operators')
                ->update([
                    'withdrawal_operators' => json_encode($operators, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Keep the configured operator choices when rolling application code back.
    }
};
