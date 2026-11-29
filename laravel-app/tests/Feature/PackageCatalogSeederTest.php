<?php

use Illuminate\Support\Facades\DB;

test('product catalog seeder upgrades the six offers and adds G and H idempotently', function () {
    $this->seed(\Database\Seeders\PackageCatalogSeeder::class);

    DB::table('packages')->where('name', 'Revenus de produits A')->update([
        'name' => 'SkyNest Technologies',
        'title' => 'SkyNest Technologies',
        'price' => 10,
        'commission_with_avg_amount' => 25,
    ]);
    DB::table('packages')->where('name', 'Revenus de produits B')->update([
        'name' => 'GreenWave Solutions',
        'title' => 'GreenWave Solutions',
        'price' => 21,
    ]);

    $this->seed(\Database\Seeders\PackageCatalogSeeder::class);
    $this->seed(\Database\Seeders\PackageCatalogSeeder::class);

    $packages = DB::table('packages')->orderBy('name')->get()->keyBy('name');

    expect($packages)->toHaveCount(8)
        ->and($packages->get('Revenus de produits A')->price)->toEqual(3000.0)
        ->and($packages->get('Revenus de produits A')->commission_with_avg_amount)->toEqual(7500.0)
        ->and($packages->get('Revenus de produits A')->validity)->toBe('180')
        ->and($packages->every(fn ($package) => (string) $package->validity === '180'))->toBeTrue()
        ->and($packages->get('Revenus de produits B')->price)->toEqual(21.0)
        ->and($packages->every(fn ($package) => $package->category === 'product'))->toBeTrue()
        ->and($packages->every(fn ($package) => in_array($package->photo, [
            '/public/upload/package/revenus-produits-a.jpeg',
            '/public/upload/package/revenus-produits-d.jpeg',
            '/public/upload/package/revenus-produits-e.jpeg',
        ], true)))->toBeTrue()
        ->and((int) round((float) $packages->get('Revenus de produits G')->price))->toBe(220000)
        ->and($packages->get('Revenus de produits G')->commission_with_avg_amount)->toEqual($packages->get('Revenus de produits F')->commission_with_avg_amount)
        ->and((int) round((float) $packages->get('Revenus de produits H')->price))->toBe(350000)
        ->and($packages->get('Revenus de produits H')->commission_with_avg_amount)->toEqual($packages->get('Revenus de produits F')->commission_with_avg_amount)
        ->and($packages->pluck('price')->map(fn ($price) => (int) round((float) $price))->unique()->count())->toBe(8);
});

test('new H products start closed and reseeding preserves an admin reopening', function () {
    $this->seed(\Database\Seeders\PackageCatalogSeeder::class);
    $hProduct = DB::table('packages')->where('name', 'Revenus de produits H')->first();

    expect($hProduct)->not->toBeNull()
        ->and($hProduct->status)->toBe('inactive');

    DB::table('packages')->where('id', $hProduct->id)->update(['status' => 'active']);
    $this->seed(\Database\Seeders\PackageCatalogSeeder::class);

    expect(DB::table('packages')->where('id', $hProduct->id)->value('status'))->toBe('active');
});
