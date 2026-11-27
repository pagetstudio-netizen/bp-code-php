<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('deposits') && !Schema::hasColumn('deposits', 'provider_error')) {
            Schema::table('deposits', function (Blueprint $table) {
                $table->text('provider_error')->nullable();
            });
        }

        if (Schema::hasTable('withdrawals') && !Schema::hasColumn('withdrawals', 'provider_error')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->text('provider_error')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep provider error history when rolling application code back.
    }
};
