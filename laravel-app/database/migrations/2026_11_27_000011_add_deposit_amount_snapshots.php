<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('deposits', 'charge_amount')) {
                $table->decimal('charge_amount', 20, 2)->default(0);
            }
            if (!Schema::hasColumn('deposits', 'final_amount')) {
                $table->decimal('final_amount', 20, 2)->nullable();
            }
        });

    }

    public function down(): void
    {
        // Preserve deposit calculations and financial records on rollback.
    }
};
