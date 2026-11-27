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
        } elseif ($driver === 'sqlite') {
            $this->rebuildSqliteTable(true);
            return;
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
        } elseif ($driver === 'sqlite') {
            $this->rebuildSqliteTable(false);
            return;
        } else {
            throw new RuntimeException("Unsupported database driver for the bonus ledger rollback: {$driver}");
        }

        Schema::table('bonus_ledgers', function (Blueprint $table) {
            $table->dropColumn(['amount', 'date']);
        });
    }

    private function rebuildSqliteTable(bool $includeRegistrationFields): void
    {
        Schema::rename('bonus_ledgers', 'bonus_ledgers_legacy');
        Schema::create('bonus_ledgers', function (Blueprint $table) use ($includeRegistrationFields) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $bonusId = $table->unsignedBigInteger('bonus_id');
            if ($includeRegistrationFields) {
                $bonusId->nullable();
                $table->decimal('amount', 20, 2)->default(0);
                $table->string('date')->nullable();
            }
            $table->string('bonus_code');
            $table->timestamps();
        });

        if ($includeRegistrationFields) {
            DB::statement(
                'INSERT INTO bonus_ledgers (id, user_id, bonus_id, bonus_code, amount, date, created_at, updated_at)
                 SELECT id, user_id, bonus_id, bonus_code, 0, NULL, created_at, updated_at
                 FROM bonus_ledgers_legacy'
            );
        } else {
            DB::statement(
                'INSERT INTO bonus_ledgers (id, user_id, bonus_id, bonus_code, created_at, updated_at)
                 SELECT id, user_id, bonus_id, bonus_code, created_at, updated_at
                 FROM bonus_ledgers_legacy'
            );
        }
        Schema::drop('bonus_ledgers_legacy');
    }
};
