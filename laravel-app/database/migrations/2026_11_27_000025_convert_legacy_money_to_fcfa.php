<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Before this migration, application balances were stored in legacy units
     * where one unit displayed as 600 FCFA.
     */
    private const LEGACY_TO_FCFA = 600;

    /**
     * Amounts in provider-specific minor units and percentages are deliberately
     * excluded. These fields are the application's own monetary values.
     */
    private const MONEY_COLUMNS = [
        'users' => [
            'balance',
            'income',
            'receive_able_amount',
            'checkin',
            'invest_balance',
            'reword_balance',
            'invest_cumulative_balance',
            'invest_cumulative_balance_received',
            'interest_cumulative_balance',
            'interest_cumulative_balance_received',
            'register_bonus',
        ],
        'settings' => [
            'minimum_withdraw',
            'maximum_withdraw',
            'checkin',
            'registration_bonus',
            'total_member_register_reword_amount',
            'minimum_recharge',
            'maximum_recharge',
        ],
        'packages' => [
            'price',
            'package_commission',
            'commission_with_avg_amount',
            'sponsor_income',
            'first_ref',
            'second_ref',
            'third_ref',
        ],
        'payment_methods' => [
            'minimum_recharge',
            'maximum_recharge',
            'minimum_withdraw',
            'maximum_withdraw',
        ],
        'deposits' => [
            'amount',
            'charge_amount',
            'final_amount',
        ],
        'withdrawals' => [
            'amount',
            'charge',
            'final_amount',
        ],
        'user_ledgers' => [
            'amount',
            'debit',
            'credit',
        ],
        'admin_ledgers' => [
            'amount',
            'debit',
            'credit',
        ],
        'bonuses' => [
            'amount',
        ],
        'bonus_ledgers' => [
            'amount',
        ],
        'purchases' => [
            'amount',
            'daily_income',
            'hourly',
            'total_income_snapshot',
        ],
        'commissions' => [
            'amount',
        ],
        'drows' => [
            'amount',
        ],
        'lucky_ledgers' => [
            'amount',
        ],
        'tasks' => [
            'amount',
        ],
        'funds' => [
            'price',
            'minimum_invest',
        ],
        'fund_invests' => [
            'price',
            'return_amount',
        ],
        'improvments' => [
            'amount_limit',
        ],
        'minings' => [
            'loss_amount',
        ],
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();
        if (!in_array($driver, ['pgsql', 'sqlite', 'mysql'], true)) {
            throw new RuntimeException("Unsupported database driver for FCFA conversion: {$driver}");
        }

        foreach (self::MONEY_COLUMNS as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $columns = array_values(array_filter(
                $columns,
                fn (string $column) => Schema::hasColumn($table, $column)
            ));
            if ($columns === []) {
                continue;
            }

            $this->widenColumns($driver, $table, $columns);
            $updates = [];
            foreach ($columns as $column) {
                $quotedColumn = $driver === 'mysql' ? "`{$column}`" : "\"{$column}\"";
                $updates[$column] = DB::raw(
                    "ROUND({$quotedColumn} * " . self::LEGACY_TO_FCFA . ', 4)'
                );
            }
            DB::table($table)->update($updates);
        }

        if (Schema::hasTable('withdrawals') && Schema::hasColumn('withdrawals', 'currency')) {
            DB::table('withdrawals')->update(['currency' => 'FCFA']);
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE withdrawals ALTER COLUMN currency SET DEFAULT 'FCFA'");
            } elseif ($driver === 'mysql') {
                DB::statement("ALTER TABLE `withdrawals` ALTER COLUMN `currency` SET DEFAULT 'FCFA'");
            }
        }

        // The legacy default was stored as round(800 / 600, 4), so normalize
        // that exact value instead of leaving the displayed bonus at 799.98.
        if (Schema::hasColumn('settings', 'registration_bonus')) {
            DB::table('settings')
                ->where('registration_bonus', round(800 / self::LEGACY_TO_FCFA, 4) * self::LEGACY_TO_FCFA)
                ->update(['registration_bonus' => 800]);
        }
    }

    private function widenColumns(string $driver, string $table, array $columns): void
    {
        if ($driver === 'sqlite') {
            // SQLite does not enforce DECIMAL precision or scale.
            return;
        }

        if ($driver === 'pgsql') {
            $alterations = array_map(
                fn (string $column) => 'ALTER COLUMN "' . $column . '" '
                    . 'TYPE NUMERIC(24,4) USING CAST("' . $column . '" AS NUMERIC(24,4))',
                $columns
            );
            DB::statement('ALTER TABLE "' . $table . '" ' . implode(', ', $alterations));
            return;
        }

        $alterations = [];
        foreach ($columns as $column) {
            $metadata = DB::select(
                "SHOW COLUMNS FROM `{$table}` LIKE ?",
                [$column]
            )[0] ?? null;
            if (!$metadata) {
                continue;
            }

            $nullable = strtoupper((string) $metadata->Null) === 'YES';
            $definition = 'DECIMAL(24,4)' . ($nullable ? ' NULL' : ' NOT NULL');
            if ($metadata->Default !== null) {
                $default = is_numeric($metadata->Default)
                    ? (string) $metadata->Default
                    : DB::getPdo()->quote((string) $metadata->Default);
                $definition .= ' DEFAULT ' . $default;
            }
            $alterations[] = "MODIFY `{$column}` {$definition}";
        }

        if ($alterations !== []) {
            DB::statement("ALTER TABLE `{$table}` " . implode(', ', $alterations));
        }
    }

    public function down(): void
    {
        // This is a one-way conversion; reversing it would reintroduce the
        // legacy currency model and would also downgrade values entered later.
    }
};
