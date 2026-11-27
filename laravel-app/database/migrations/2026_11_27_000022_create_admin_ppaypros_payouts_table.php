<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_ppaypros_payouts')) {
            return;
        }

        Schema::create('admin_ppaypros_payouts', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_token')->unique();
            $table->string('merchant_order_id', 32)->unique();
            $table->string('transfer_id', 64)->nullable()->index();
            $table->char('country_code', 2)->index();
            $table->string('operator_code', 64);
            $table->string('operator_name', 64);
            $table->string('recipient_name', 64);
            $table->string('recipient_number_masked', 16);
            $table->string('note', 160)->nullable();
            $table->string('entry_type', 16);
            $table->unsignedBigInteger('amount_fcfa');
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('received_amount_minor')->nullable();
            $table->unsignedBigInteger('fee_amount_minor')->nullable();
            $table->unsignedBigInteger('total_amount_minor')->nullable();
            $table->unsignedTinyInteger('provider_state')->nullable();
            $table->string('status', 24)->default('submitting')->index();
            $table->text('provider_error')->nullable();
            $table->text('provider_voucher')->nullable();
            $table->foreignId('initiated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Keep payout history when rolling application code back.
    }
};
