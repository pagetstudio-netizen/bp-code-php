<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('investor')->default(0);
            $table->string('realname')->nullable();
            $table->string('phone_code', 20)->nullable();
            $table->string('phone', 50)->nullable()->unique();
            $table->string('ip')->nullable();
            $table->string('username')->nullable();
            $table->decimal('balance', 20, 2)->default(0);
            $table->decimal('income', 20, 2)->default(0);
            $table->decimal('receive_able_amount', 20, 2)->default(0);
            $table->decimal('checkin', 20, 2)->default(0);
            $table->decimal('invest_balance', 20, 2)->default(0);
            $table->decimal('reword_balance', 20, 2)->default(0);
            $table->decimal('invest_cumulative_balance', 20, 2)->default(0);
            $table->decimal('invest_cumulative_balance_received', 20, 2)->default(0);
            $table->decimal('register_bonus', 20, 2)->default(0);
            $table->string('photo')->nullable();
            $table->string('gateway_method', 50)->nullable();
            $table->string('bank_name')->nullable();
            $table->text('gateway_address')->nullable();
            $table->string('gateway_number', 50)->nullable();
            $table->string('trx_password')->nullable();
            $table->string('code', 50)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('ban_unban', 20)->default('unban');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_phone_unique');
            $table->dropColumn([
                'investor',
                'realname',
                'phone_code',
                'phone',
                'ip',
                'username',
                'balance',
                'income',
                'receive_able_amount',
                'checkin',
                'invest_balance',
                'reword_balance',
                'invest_cumulative_balance',
                'invest_cumulative_balance_received',
                'register_bonus',
                'photo',
                'gateway_method',
                'bank_name',
                'gateway_address',
                'gateway_number',
                'trx_password',
                'code',
                'status',
                'ban_unban',
            ]);
        });
    }
};
