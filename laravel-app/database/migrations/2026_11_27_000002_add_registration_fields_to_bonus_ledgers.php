<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE bonus_ledgers ALTER COLUMN bonus_id DROP NOT NULL');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE bonus_ledgers MODIFY bonus_id BIGINT UNSIGNED NULL');
        } else {
            throw new RuntimeException("Unsupported database driver for the bonus ledger migration: {$driver}");
        }

        Schema::table('bonus_ledgers', function (Blueprint $table) {
            $table->decimal('amount', 20, 2)->default(0);
            $table->string('date')->nullable();
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (DB::table('bonus_ledgers')->whereNull('bonus_id')->exists()) {
            throw new RuntimeException('Cannot restore bonus_id as required while signup ledger rows have no bonus.');
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE bonus_ledgers ALTER COLUMN bonus_id SET NOT NULL');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE bonus_ledgers MODIFY bonus_id BIGINT UNSIGNED NOT NULL');
        } else {
            throw new RuntimeException("Unsupported database driver for the bonus ledger rollback: {$driver}");
        }

        Schema::table('bonus_ledgers', function (Blueprint $table) {
            $table->dropColumn(['amount', 'date']);
        });
    }
};
