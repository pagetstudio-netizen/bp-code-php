<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackageCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $packages = [
                [
                    'letter' => 'A',
                    'legacy_name' => 'SkyNest Technologies',
                    'name' => 'Revenus de produits A',
                    'photo' => '/public/upload/package/revenus-produits-a.jpeg',
                    'price' => 3000,
                    'validity' => '180',
                    'commission_with_avg_amount' => 7500,
                    'category' => 'product',
                ],
                [
                    'letter' => 'B',
                    'legacy_name' => 'GreenWave Solutions',
                    'name' => 'Revenus de produits B',
                    'photo' => '/public/upload/package/revenus-produits-d.jpeg',
                    'price' => 12000,
                    'validity' => '180',
                    'commission_with_avg_amount' => 30000,
                    'category' => 'product',
                ],
                [
                    'letter' => 'C',
                    'legacy_name' => 'Quantum Nexus',
                    'name' => 'Revenus de produits C',
                    'photo' => '/public/upload/package/revenus-produits-e.jpeg',
                    'price' => 30000,
                    'validity' => '180',
                    'commission_with_avg_amount' => 60000,
                    'category' => 'product',
                ],
                [
                    'letter' => 'D',
                    'legacy_name' => 'AeroVista Dynamics',
                    'name' => 'Revenus de produits D',
                    'photo' => '/public/upload/package/revenus-produits-d.jpeg',
                    'price' => 90000,
                    'validity' => '180',
                    'commission_with_avg_amount' => 120000,
                    'category' => 'product',
                ],
                [
                    'letter' => 'E',
                    'legacy_name' => 'BlueOcean Ventures',
                    'name' => 'Revenus de produits E',
                    'photo' => '/public/upload/package/revenus-produits-e.jpeg',
                    'price' => 120000,
                    'validity' => '180',
                    'commission_with_avg_amount' => 132000,
                    'category' => 'product',
                ],
                [
                    'letter' => 'F',
                    'legacy_name' => 'SolarEdge Power',
                    'name' => 'Revenus de produits F',
                    'photo' => '/public/upload/package/revenus-produits-a.jpeg',
                    'price' => 180000,
                    'validity' => '180',
                    'commission_with_avg_amount' => 330000,
                    'category' => 'product',
                ],
            ];

            foreach ($packages as $package) {
                $existing = DB::table('packages')
                    ->whereIn('name', [$package['name'], $package['legacy_name']])
                    ->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', [$package['name']])
                    ->first();

                $attributes = [
                    'name' => $package['name'],
                    'title' => $package['name'],
                    'photo' => $package['photo'],
                    'category' => 'product',
                    'validity' => '180',
                    'updated_at' => now(),
                ];

                if ($package['letter'] === 'A') {
                    $attributes['price'] = $package['price'];
                    $attributes['commission_with_avg_amount'] = $package['commission_with_avg_amount'];
                }

                if ($existing) {
                    DB::table('packages')->where('id', $existing->id)->update($attributes);
                    continue;
                }

                DB::table('packages')->insert(array_merge([
                    'name' => $package['name'],
                    'title' => $package['name'],
                    'photo' => $package['photo'],
                    'price' => $package['price'],
                    'validity' => $package['validity'],
                    'commission_with_avg_amount' => $package['commission_with_avg_amount'],
                    'category' => $package['category'],
                    'code' => (string) Str::uuid(),
                    'package_commission' => 0,
                    'sponsor_income' => 0,
                    'first_ref' => 0,
                    'second_ref' => 0,
                    'third_ref' => 0,
                    'status' => 'active',
                    'is_default' => '0',
                    'description' => null,
                    'desc' => null,
                    'max_purchase_limit' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            $productF = DB::table('packages')->where('name', 'Revenus de produits F')->first();
            if (!$productF) {
                throw new \RuntimeException('The F package is required before creating G and H.');
            }

            $newProductDefaults = [
                'G' => ['price' => 220_000, 'status' => 'active'],
                'H' => ['price' => 350_000, 'status' => 'inactive'],
            ];

            foreach ($newProductDefaults as $letter => $defaults) {
                $name = "Revenus de produits {$letter}";
                $price = $defaults['price'];
                $photo = $letter === 'G'
                    ? '/public/upload/package/revenus-produits-d.jpeg'
                    : '/public/upload/package/revenus-produits-e.jpeg';
                $existing = DB::table('packages')->where('name', $name)->first();
                $now = now();

                if ($existing) {
                    DB::table('packages')->where('id', $existing->id)->update([
                        'title' => $name,
                        'photo' => $photo,
                        'price' => $price,
                        'validity' => $productF->validity,
                        'commission_with_avg_amount' => $productF->commission_with_avg_amount,
                        'updated_at' => $now,
                    ]);
                    continue;
                }

                $attributes = get_object_vars($productF);
                unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);
                $attributes['code'] = (string) Str::uuid();
                $attributes['name'] = $name;
                $attributes['title'] = $name;
                $attributes['photo'] = $photo;
                $attributes['price'] = $price;
                $attributes['status'] = $defaults['status'];
                $attributes['created_at'] = $now;
                $attributes['updated_at'] = $now;

                DB::table('packages')->insert($attributes);
            }

            DB::table('packages')
                ->where(function ($query) {
                    $query->whereNull('category')->orWhere('category', '!=', 'product');
                })
                ->update([
                    'category' => 'product',
                    'updated_at' => now(),
                ]);
        });
    }
}
