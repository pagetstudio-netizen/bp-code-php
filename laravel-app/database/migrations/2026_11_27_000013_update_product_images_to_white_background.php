<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('packages')) {
            return;
        }

        $images = [
            'Revenus de produits A' => '/public/upload/package/revenus-produits-a.jpeg',
            'Revenus de produits B' => '/public/upload/package/revenus-produits-d.jpeg',
            'Revenus de produits C' => '/public/upload/package/revenus-produits-e.jpeg',
            'Revenus de produits D' => '/public/upload/package/revenus-produits-d.jpeg',
            'Revenus de produits E' => '/public/upload/package/revenus-produits-e.jpeg',
            'Revenus de produits F' => '/public/upload/package/revenus-produits-a.jpeg',
            'Revenus de produits G' => '/public/upload/package/revenus-produits-d.jpeg',
            'Revenus de produits H' => '/public/upload/package/revenus-produits-e.jpeg',
        ];

        foreach ($images as $name => $photo) {
            DB::table('packages')->where('name', $name)->update([
                'photo' => $photo,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep the white-background catalog images after a rollback.
    }
};
