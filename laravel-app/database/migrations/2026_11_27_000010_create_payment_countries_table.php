<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_countries', function (Blueprint $table) {
            $table->string('country_code', 4)->primary();
            $table->string('name', 80);
            $table->string('phone_code', 16);
            $table->string('currency', 8)->default('XOF');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('payment_countries')->insert([
            ['country_code' => 'BJ', 'name' => 'Bénin', 'phone_code' => '+229', 'currency' => 'XOF', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['country_code' => 'TG', 'name' => 'Togo', 'phone_code' => '+228', 'currency' => 'XOF', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['country_code' => 'CI', 'name' => 'Côte d’Ivoire', 'phone_code' => '+225', 'currency' => 'XOF', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['country_code' => 'CM', 'name' => 'Cameroun', 'phone_code' => '+237', 'currency' => 'XAF', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        // Keep country settings so a rollback cannot erase operational configuration.
    }
};
