<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // This migration runs before the one-time legacy money conversion.
        $rate = 600;

        DB::table('settings')->update([
            'registration_bonus' => round(800 / $rate, 4),
        ]);
    }

    public function down(): void
    {
        // Keep the explicitly requested default until an administrator changes it in settings.
    }
};
