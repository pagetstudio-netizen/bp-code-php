<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        $numericPattern = '^[+-]?([0-9]+([.][0-9]*)?|[.][0-9]+)$';

        if ($driver === 'pgsql') {
            $invalidAmounts = DB::table('deposits')
                ->whereRaw("btrim(amount) !~ ?", [$numericPattern])
                ->count();

            if ($invalidAmounts > 0) {
                throw new RuntimeException('Deposit amounts must be numeric before converting the column.');
            }

            DB::statement('ALTER TABLE deposits ALTER COLUMN amount TYPE NUMERIC(20,2) USING btrim(amount)::NUMERIC(20,2)');
            return;
        }

        if ($driver === 'mysql') {
            $invalidAmounts = DB::table('deposits')
                ->whereRaw('TRIM(amount) NOT REGEXP ?', [$numericPattern])
                ->count();

            if ($invalidAmounts > 0) {
                throw new RuntimeException('Deposit amounts must be numeric before converting the column.');
            }

            DB::statement('ALTER TABLE deposits MODIFY amount DECIMAL(20,2) NOT NULL');
            return;
        }

        if ($driver === 'sqlite') {
            return;
        }

        throw new RuntimeException("Unsupported database driver for deposit amount conversion: {$driver}");
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE deposits ALTER COLUMN amount TYPE VARCHAR(255) USING amount::text');
            return;
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE deposits MODIFY amount VARCHAR(255) NOT NULL');
            return;
        }

        if ($driver === 'sqlite') {
            return;
        }

        throw new RuntimeException("Unsupported database driver for deposit amount rollback: {$driver}");
    }
};
