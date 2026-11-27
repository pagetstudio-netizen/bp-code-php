<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('deposits') || !Schema::hasColumn('deposits', 'status')) {
            return;
        }

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE deposits DROP CONSTRAINT IF EXISTS deposits_status_check');
        DB::statement("
            ALTER TABLE deposits
            ADD CONSTRAINT deposits_status_check
            CHECK (status IN ('pending', 'approved', 'rejected', 'failed'))
        ");
    }

    public function down(): void
    {
        // Preserve failed-deposit history and avoid blocking existing rows.
    }
};
