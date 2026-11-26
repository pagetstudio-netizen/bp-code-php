<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackageCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'SkyNest Technologies',
                'title' => 'SkyNest Technologies',
                'photo' => '/public/upload/package/1740865608NTo.webp',
                'price' => 10,
                'validity' => '30',
                'commission_with_avg_amount' => 25,
                'category' => 'fixed',
            ],
            [
                'name' => 'GreenWave Solutions',
                'title' => 'GreenWave Solutions',
                'photo' => '/public/upload/package/1740865697G4L.webp',
                'price' => 20,
                'validity' => '30',
                'commission_with_avg_amount' => 50,
                'category' => 'welfare',
            ],
            [
                'name' => 'Quantum Nexus',
                'title' => 'Quantum Nexus',
                'photo' => '/public/upload/package/1740865765Nnl.webp',
                'price' => 50,
                'validity' => '30',
                'commission_with_avg_amount' => 100,
                'category' => 'activity',
            ],
            [
                'name' => 'AeroVista Dynamics',
                'title' => 'AeroVista Dynamics',
                'photo' => '/public/upload/package/1740865823a3g.webp',
                'price' => 150,
                'validity' => '30',
                'commission_with_avg_amount' => 200,
                'category' => 'fixed',
            ],
            [
                'name' => 'BlueOcean Ventures',
                'title' => 'BlueOcean Ventures',
                'photo' => '/public/upload/package/1740899546jdI.webp',
                'price' => 200,
                'validity' => '30',
                'commission_with_avg_amount' => 220,
                'category' => 'fixed',
            ],
            [
                'name' => 'SolarEdge Power',
                'title' => 'SolarEdge Power',
                'photo' => '/public/upload/package/1740899630jcV.webp',
                'price' => 300,
                'validity' => '30',
                'commission_with_avg_amount' => 550,
                'category' => 'fixed',
            ],
        ];

        foreach ($packages as $package) {
            if (DB::table('packages')->where('name', $package['name'])->exists()) {
                continue;
            }

            $now = now();
            DB::table('packages')->insert(array_merge($package, [
                'code' => (string) Str::uuid(),
                'package_commission' => 0,
                'sponsor_income' => 0,
                'first_ref' => 0,
                'second_ref' => 0,
                'third_ref' => 0,
                'status' => 'active',
                'is_default' => '0',
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }
}
