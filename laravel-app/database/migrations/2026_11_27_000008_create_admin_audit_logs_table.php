<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->string('admin_email')->nullable();
            $table->string('action', 120)->index();
            $table->string('target_type', 80)->nullable();
            $table->string('target_id', 80)->nullable()->index();
            $table->string('outcome', 24)->default('success')->index();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        // Audit history is retained even if this feature is rolled back.
    }
};
