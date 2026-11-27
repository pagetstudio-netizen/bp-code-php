<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN balance TYPE NUMERIC(20,4), ALTER COLUMN register_bonus TYPE NUMERIC(20,4)');
            DB::statement('ALTER TABLE settings ALTER COLUMN registration_bonus TYPE NUMERIC(20,4)');
            DB::statement('ALTER TABLE bonus_ledgers ALTER COLUMN amount TYPE NUMERIC(20,4)');
            DB::statement(
                'ALTER TABLE user_ledgers
                 ALTER COLUMN amount TYPE NUMERIC(20,4) USING amount::numeric(20,4),
                 ALTER COLUMN debit TYPE NUMERIC(20,4) USING debit::numeric(20,4),
                 ALTER COLUMN credit TYPE NUMERIC(20,4) USING credit::numeric(20,4)'
            );
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY balance DECIMAL(20,4) NOT NULL DEFAULT 0, MODIFY register_bonus DECIMAL(20,4) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE settings MODIFY registration_bonus DECIMAL(20,4) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE bonus_ledgers MODIFY amount DECIMAL(20,4) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE user_ledgers MODIFY amount DECIMAL(20,4) NOT NULL DEFAULT 0, MODIFY debit DECIMAL(20,4) NOT NULL DEFAULT 0, MODIFY credit DECIMAL(20,4) NOT NULL DEFAULT 0');
        } elseif ($driver !== 'sqlite') {
            throw new RuntimeException("Unsupported database driver for reward precision migration: {$driver}");
        }

        // This migration runs before the one-time legacy money conversion.
        $rate = 600;
        DB::table('settings')
            ->where('registration_bonus', 0)
            ->update(['registration_bonus' => 800 / $rate]);

        $rebate = DB::table('rebates')->orderBy('id')->first();
        if ($rebate) {
            DB::table('rebates')->where('id', $rebate->id)->update([
                'team_commission1' => 30,
                'team_commission2' => 3,
                'team_commission3' => 2,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('rebates')->insert([
                'team_commission1' => 30,
                'team_commission2' => 3,
                'team_commission3' => 2,
                'interest_commission1' => 0,
                'interest_commission2' => 0,
                'interest_commission3' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep precision and administrator-configured reward values on rollback.
    }
};
