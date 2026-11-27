<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchases')) {
            return;
        }

        if (!Schema::hasColumn('purchases', 'total_income_snapshot')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->decimal('total_income_snapshot', 20, 2)->nullable();
            });
        }

        if (!Schema::hasColumn('purchases', 'paid_cycles')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->unsignedInteger('paid_cycles')->default(0);
            });
        }

        if (!Schema::hasColumn('purchases', 'total_cycles_snapshot')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->unsignedInteger('total_cycles_snapshot')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('purchases')) {
            return;
        }

        $columns = [];
        if (Schema::hasColumn('purchases', 'total_income_snapshot')) {
            $columns[] = 'total_income_snapshot';
        }
        if (Schema::hasColumn('purchases', 'paid_cycles')) {
            $columns[] = 'paid_cycles';
        }
        if (Schema::hasColumn('purchases', 'total_cycles_snapshot')) {
            $columns[] = 'total_cycles_snapshot';
        }

        if ($columns) {
            Schema::table('purchases', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
