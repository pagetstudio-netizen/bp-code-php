<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'withdrawal_start_time')) {
                $table->string('withdrawal_start_time', 5)->default('11:00');
            }
            if (!Schema::hasColumn('settings', 'withdrawal_end_time')) {
                $table->string('withdrawal_end_time', 5)->default('17:00');
            }
            if (!Schema::hasColumn('settings', 'withdrawal_daily_limit')) {
                $table->unsignedSmallInteger('withdrawal_daily_limit')->default(1);
            }
        });
    }

    public function down(): void
    {
        // Keep saved withdrawal rules intact when rolling back application code.
    }
};
