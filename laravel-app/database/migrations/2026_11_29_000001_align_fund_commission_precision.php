<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('funds', 'commission')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement(
                'ALTER TABLE funds ALTER COLUMN commission TYPE NUMERIC(24,4) '
                .'USING commission::NUMERIC(24,4)'
            );
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE funds MODIFY commission DECIMAL(24,4) NOT NULL');
        } elseif ($driver !== 'sqlite') {
            throw new RuntimeException("Unsupported database driver for fund commission precision: {$driver}");
        }
    }

    public function down(): void
    {
        // Narrowing the stored precision could lose administrator-configured values.
    }
};
