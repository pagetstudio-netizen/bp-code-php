<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_lists', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('bank_code')->unique();
            $table->string('gtr_bank_code')->nullable();
            $table->unsignedSmallInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_lists');
    }
};
