<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'withdrawals_blocked')) {
                $table->boolean('withdrawals_blocked')->default(false);
            }
            if (!Schema::hasColumn('users', 'withdrawal_block_reason')) {
                $table->string('withdrawal_block_reason')->nullable();
            }
            if (!Schema::hasColumn('users', 'is_promoter')) {
                $table->boolean('is_promoter')->default(false);
            }
        });

        Schema::table('purchases', function (Blueprint $table) {
            if (!Schema::hasColumn('purchases', 'daily_income')) {
                $table->decimal('daily_income', 20, 4)->default(0);
            }
            if (!Schema::hasColumn('purchases', 'hourly')) {
                $table->decimal('hourly', 20, 6)->default(0);
            }
            if (!Schema::hasColumn('purchases', 'validity')) {
                $table->timestamp('validity')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'is_admin_gift')) {
                $table->boolean('is_admin_gift')->default(false);
            }
            if (!Schema::hasColumn('purchases', 'gifted_by_admin_id')) {
                $table->unsignedBigInteger('gifted_by_admin_id')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'gift_reason')) {
                $table->text('gift_reason')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'revoked_by_admin_id')) {
                $table->unsignedBigInteger('revoked_by_admin_id')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'revoked_at')) {
                $table->timestamp('revoked_at')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'revocation_reason')) {
                $table->text('revocation_reason')->nullable();
            }
        });

        Schema::table('packages', function (Blueprint $table) {
            if (!Schema::hasColumn('packages', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('packages', 'desc')) {
                $table->text('desc')->nullable();
            }
            if (!Schema::hasColumn('packages', 'category')) {
                $table->string('category', 32)->default('fixed');
            }
            if (!Schema::hasColumn('packages', 'max_purchase_limit')) {
                $table->unsignedInteger('max_purchase_limit')->default(1);
            }
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_methods', 'country_code')) {
                $table->string('country_code', 4)->nullable()->index();
            }
            if (!Schema::hasColumn('payment_methods', 'operation_type')) {
                $table->string('operation_type', 16)->default('both');
            }
            if (!Schema::hasColumn('payment_methods', 'tag')) {
                $table->string('tag', 64)->nullable();
            }
            if (!Schema::hasColumn('payment_methods', 'address')) {
                $table->string('address', 255)->nullable();
            }
            if (!Schema::hasColumn('payment_methods', 'type')) {
                $table->string('type', 64)->nullable();
            }
        });

        Schema::table('admins', function (Blueprint $table) {
            if (!Schema::hasColumn('admins', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('admins', 'access_level')) {
                $table->string('access_level', 24)->default('support');
            }
        });

        if (Schema::hasColumn('admins', 'type') && Schema::hasColumn('admins', 'access_level')) {
            \Illuminate\Support\Facades\DB::table('admins')
                ->where('type', 'super_admin')
                ->update(['access_level' => 'super_admin']);
        }
    }

    public function down(): void
    {
        // Keep additive administrative metadata and audit context to avoid deleting records.
    }
};
