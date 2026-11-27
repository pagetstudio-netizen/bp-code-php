<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const AMOUNT_COLUMNS = [
        'minimum_withdraw',
        'maximum_withdraw',
        'minimum_recharge',
        'maximum_recharge',
        'checkin',
        'total_member_register_reword_amount',
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $columns = implode(",\n", array_map(
                fn (string $column) => "ALTER COLUMN {$column} TYPE NUMERIC(20,4) USING {$column}::numeric(20,4)",
                self::AMOUNT_COLUMNS,
            ));
            DB::statement("ALTER TABLE settings\n{$columns}");
            return;
        }

        if ($driver === 'mysql') {
            $columns = implode(",\n", array_map(
                fn (string $column) => "MODIFY {$column} DECIMAL(20,4) NOT NULL DEFAULT 0",
                self::AMOUNT_COLUMNS,
            ));
            DB::statement("ALTER TABLE settings\n{$columns}");
            return;
        }

        if ($driver === 'sqlite') {
            // SQLite does not enforce DECIMAL scale, so four-place values are already preserved.
            return;
        }

        throw new RuntimeException("Unsupported database driver for FCFA settings precision migration: {$driver}");
    }

    public function down(): void
    {
        // Keep the higher precision so a rollback cannot reintroduce FCFA rounding.
    }
};
