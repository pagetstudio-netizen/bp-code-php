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

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE deposits MODIFY status VARCHAR(32) NOT NULL DEFAULT 'pending'");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE deposits ALTER COLUMN status TYPE VARCHAR(32) USING status::text');
            DB::statement("ALTER TABLE deposits ALTER COLUMN status SET DEFAULT 'pending'");
        } elseif ($driver !== 'sqlite') {
            throw new RuntimeException('Unsupported database driver for deposit status migration: ' . $driver);
        }

        DB::table('deposits')->where('status', 'active')->update(['status' => 'approved']);
        DB::table('deposits')->where('status', 'inactive')->update(['status' => 'pending']);
    }

    public function down(): void
    {
        // Keep status history and provider-supported states when rolling back.
    }
};
