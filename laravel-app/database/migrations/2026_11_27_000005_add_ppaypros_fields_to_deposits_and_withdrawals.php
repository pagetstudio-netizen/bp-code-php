<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->string('provider', 32)->nullable()->index();
            $table->string('provider_country', 4)->nullable();
            $table->unsignedBigInteger('provider_amount_minor')->nullable();
            $table->string('provider_order_id', 64)->nullable()->index();
            $table->string('provider_status', 32)->nullable();
            $table->text('provider_pay_url')->nullable();
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->string('provider', 32)->nullable()->index();
            $table->string('provider_country', 4)->nullable();
            $table->unsignedBigInteger('provider_amount_minor')->nullable();
            $table->string('provider_order_id', 64)->nullable()->index();
            $table->string('provider_transfer_id', 64)->nullable();
            $table->string('provider_status', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn([
                'provider',
                'provider_country',
                'provider_amount_minor',
                'provider_order_id',
                'provider_status',
                'provider_pay_url',
            ]);
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropColumn([
                'provider',
                'provider_country',
                'provider_amount_minor',
                'provider_order_id',
                'provider_transfer_id',
                'provider_status',
            ]);
        });
    }
};
