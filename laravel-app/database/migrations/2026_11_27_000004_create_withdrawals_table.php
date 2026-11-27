<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('payment_method_id')->nullable()->index();
            $table->string('method_name')->nullable();
            $table->string('trx')->nullable();
            $table->text('account_info')->nullable();
            $table->string('number')->nullable();
            $table->decimal('amount', 20, 2)->default(0);
            $table->string('currency', 8)->default('FCFA');
            $table->decimal('charge', 20, 2)->default(0);
            $table->string('oid')->nullable()->index();
            $table->decimal('final_amount', 20, 2)->default(0);
            $table->string('status', 32)->default('pending')->index();
            $table->text('admin_feedback')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
