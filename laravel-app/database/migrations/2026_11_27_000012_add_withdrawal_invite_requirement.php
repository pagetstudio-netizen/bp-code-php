<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'withdrawal_requires_invite')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('withdrawal_requires_invite')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'withdrawal_requires_invite')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('withdrawal_requires_invite');
            });
        }
    }
};
