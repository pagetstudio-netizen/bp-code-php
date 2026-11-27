<?php

use App\Models\User;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\Rebate;
use Database\Seeders\PackageCatalogSeeder;

test('the product catalog omits the daily-credit notice from product cards', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('products'));

    $response->assertOk()
        ->assertSee('Tous les produits')
        ->assertSee('Mes produits')
        ->assertSee('Cycle')
        ->assertSee('180 jours')
        ->assertSee('42 FCFA')
        ->assertDontSee('Les gains sont crédités automatiquement toutes les 24 heures.')
        ->assertDontSee('Les arrondis respectent le total du cycle.')
        ->assertDontSee('Welfare Fund')
        ->assertDontSee('Activity Fund');

    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $this->actingAs($user)
        ->get(route('vip.details', $package->id))
        ->assertOk()
        ->assertSee('Cycle')
        ->assertSee('180 jours')
        ->assertSee('Vous pouvez acheter plusieurs produits pour augmenter vos revenus.')
        ->assertSee('Les gains sont crédités automatiquement sur votre compte toutes les 24 heures.')
        ->assertSee('product-detail-image')
        ->assertSee('object-fit: contain')
        ->assertSee('Acheter maintenant')
        ->assertDontSee('Buy Share')
        ->assertDontSee('Daily Income')
        ->assertDontSee('Commission add after expired validity');
});

test('the purchased-products tab keeps the daily-credit notice', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create();
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = $package->price;
    $purchase->daily_income = 0.069444;
    $purchase->hourly = 0.0028935;
    $purchase->total_income_snapshot = 12.5;
    $purchase->paid_cycles = 0;
    $purchase->total_cycles_snapshot = 180;
    $purchase->date = now()->addDay()->format('Y-m-d H:i:s');
    $purchase->validity = now()->addDays(180);
    $purchase->status = 'active';
    $purchase->save();

    $this->actingAs($user)
        ->get(route('products', ['tab' => 'mine']))
        ->assertOk()
        ->assertSee('Mes produits')
        ->assertSee('Les gains sont crédités automatiquement toutes les 24 heures.')
        ->assertSee('Les arrondis respectent le total du cycle.');
});

test('a user can buy the same product repeatedly while they have enough balance', function () {
    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $user = User::factory()->create(['balance' => 10]);
    $rebate = new Rebate();
    $rebate->team_commission1 = 0;
    $rebate->team_commission2 = 0;
    $rebate->team_commission3 = 0;
    $rebate->interest_commission1 = 0;
    $rebate->interest_commission2 = 0;
    $rebate->interest_commission3 = 0;
    $rebate->save();

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Investment successful.');

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Investment successful.');

    expect(Purchase::query()->where('user_id', $user->id)->where('package_id', $package->id)->count())->toBe(2)
        ->and((float) $user->fresh()->balance)->toBe(0.0);

    $this->actingAs($user)
        ->get(route('vip.details', $package->id))
        ->assertOk()
        ->assertSee('Produits actifs achetés : 2')
        ->assertSee('Acheter maintenant')
        ->assertDontSee('Limité à')
        ->assertDontSee('La limite d’achats actifs');
});

test('the orders menu opens the user product list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('order'))
        ->assertRedirect(route('products', ['tab' => 'mine']));
});
