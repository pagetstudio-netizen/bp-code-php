<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'withdraw_charge')) {
                $table->decimal('withdraw_charge', 5, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'minimum_withdraw')) {
                $table->decimal('minimum_withdraw', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'maximum_withdraw')) {
                $table->decimal('maximum_withdraw', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'w_time_status')) {
                $table->string('w_time_status', 16)->default('inactive');
            }
            if (!Schema::hasColumn('settings', 'checkin')) {
                $table->decimal('checkin', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'total_member_register_reword_amount')) {
                $table->decimal('total_member_register_reword_amount', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'total_member_register_reword')) {
                $table->unsignedInteger('total_member_register_reword')->default(0);
            }
            if (!Schema::hasColumn('settings', 'minimum_recharge')) {
                $table->decimal('minimum_recharge', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'maximum_recharge')) {
                $table->decimal('maximum_recharge', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('settings', 'channel')) {
                $table->string('channel', 255)->nullable();
            }
            if (!Schema::hasColumn('settings', 'telegram')) {
                $table->string('telegram', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep administrator settings intact when rolling back application code.
    }
};
