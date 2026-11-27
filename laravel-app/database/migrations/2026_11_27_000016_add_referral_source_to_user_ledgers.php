<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('user_ledgers', 'get_balance_from_user_id')) {
            Schema::table('user_ledgers', function (Blueprint $table) {
                $table->unsignedBigInteger('get_balance_from_user_id')->nullable();
                $table->index('get_balance_from_user_id', 'user_ledgers_referral_source_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('user_ledgers', 'get_balance_from_user_id')) {
            Schema::table('user_ledgers', function (Blueprint $table) {
                $table->dropIndex('user_ledgers_referral_source_index');
                $table->dropColumn('get_balance_from_user_id');
            });
        }
    }
};
