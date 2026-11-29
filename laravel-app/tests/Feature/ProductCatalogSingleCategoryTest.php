<?php

use App\Models\User;
use App\Models\Package;
use App\Models\Purchase;
use App\Services\DailyProductEarningService;
use Carbon\Carbon;
use Database\Seeders\PackageCatalogSeeder;

afterEach(function () {
    Carbon::setTestNow();
});

test('the product catalog omits the daily-credit notice from product cards', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('products'));

    $response->assertOk()
        ->assertSee('Tous les produits')
        ->assertSee('Mes produits')
        ->assertSee('Cycle')
        ->assertSee('180 jours')
        ->assertSee('83 FCFA')
        ->assertSee('15 000 FCFA')
        ->assertSee('product_item-price', false)
        ->assertSee('white-space: nowrap', false)
        ->assertDontSee('Les gains sont crédités automatiquement toutes les 24 heures.')
        ->assertDontSee('Les arrondis respectent le total du cycle.')
        ->assertDontSee('Welfare Fund')
        ->assertDontSee('Activity Fund');

    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $productCardLink = '<a href="' . route('vip.details', $package->id) . '" class="product_card';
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

    $catalogHtml = $this->actingAs($user)->get(route('products'))->getContent();
    expect(str_contains($catalogHtml, $productCardLink))->toBeFalse()
        ->and(str_contains($catalogHtml, 'class="buy" href="' . route('vip.details', $package->id) . '"'))->toBeTrue();
});

test('the purchased-products tab omits the daily-credit notice', function () {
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
    $purchase->paid_cycles = 90;
    $purchase->total_cycles_snapshot = 180;
    $purchase->date = now()->addDay()->format('Y-m-d H:i:s');
    $purchase->validity = now()->addDays(180);
    $purchase->status = 'active';
    $purchase->save();

    $response = $this->actingAs($user)
        ->get(route('products', ['tab' => 'mine']));

    $response->assertOk()
        ->assertSee('Mes produits')
        ->assertDontSee('Les gains sont crédités automatiquement toutes les 24 heures.')
        ->assertDontSee('Les arrondis respectent le total du cycle.')
        ->assertSee('Prix d’achat')
        ->assertSee('Gains journaliers')
        ->assertSee('Cycle')
        ->assertSee('Revenu crédité')
        ->assertSee('6 FCFA')
        ->assertSee('Jours restants')
        ->assertSee('Date et heure d’achat')
        ->assertSee($purchase->created_at->format('d/m/Y à H:i'));

    $html = $response->getContent();
    $myProductsStart = strpos($html, 'id="my_products"');
    expect($myProductsStart)->not->toBeFalse();

    $myProductsHtml = substr($html, $myProductsStart);
    $purchaseCardLink = '<a href="' . route('vip.details', $package->id) . '" class="product_card position">';
    expect(substr_count($myProductsHtml, 'product-card-purchased'))->toBe(1)
        ->and(str_contains($myProductsHtml, $purchaseCardLink))->toBeFalse();
});

test('closed products stay visible as sold out and can be purchased after reopening', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create(['balance' => 3000]);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $package->status = 'inactive';
    $package->save();

    $this->actingAs($user)
        ->get(route('products'))
        ->assertOk()
        ->assertSee($package->name)
        ->assertSee('product-sold-out-icon', false)
        ->assertSee('product-status/sold-out.png')
        ->assertSee('alt="Épuisé"', false)
        ->assertSee('product-title-text', false)
        ->assertSee('product-buy-unavailable', false)
        ->assertSee('Épuisé');

    $closedProductLink = '<a class="buy" href="' . route('vip.details', $package->id) . '">';
    expect(str_contains($this->actingAs($user)->get(route('products'))->getContent(), $closedProductLink))->toBeFalse();

    $this->actingAs($user)
        ->get(route('vip.details', $package->id))
        ->assertOk()
        ->assertSee('Épuisé')
        ->assertDontSee('Acheter maintenant');

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('error', 'Ce produit est épuisé pour le moment.');

    expect((float) $user->fresh()->balance)->toBe(3000.0)
        ->and(Purchase::query()->where('user_id', $user->id)->where('package_id', $package->id)->count())->toBe(0);

    $package->status = 'active';
    $package->save();

    $this->actingAs($user)
        ->get(route('products'))
        ->assertOk()
        ->assertSee('product-status/available.png')
        ->assertSee('Acheter');

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Investment successful.');

    expect((float) $user->fresh()->balance)->toBe(0.0)
        ->and(Purchase::query()->where('user_id', $user->id)->where('package_id', $package->id)->count())->toBe(1);
});

test('admin-gifted products show the product value instead of a zero purchase price', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create();
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $gift = new Purchase();
    $gift->user_id = $user->id;
    $gift->package_id = $package->id;
    $gift->amount = 0;
    $gift->daily_income = 25 / 180;
    $gift->total_income_snapshot = 25;
    $gift->total_cycles_snapshot = 180;
    $gift->paid_cycles = 0;
    $gift->date = now()->addDay();
    $gift->validity = now()->addDays(180);
    $gift->status = 'active';
    $gift->is_admin_gift = true;
    $gift->save();

    $response = $this->actingAs($user)
        ->get(route('products', ['tab' => 'mine']))
        ->assertOk();

    $html = $response->getContent();
    $myProductsStart = strpos($html, 'id="my_products"');
    expect($myProductsStart)->not->toBeFalse();

    $myProductsHtml = substr($html, $myProductsStart);
    expect(str_contains($myProductsHtml, '<p class="label">Prix du produit</p>'))->toBeTrue()
        ->and(str_contains($myProductsHtml, price($package->price)))->toBeTrue()
        ->and(str_contains($myProductsHtml, 'Valeur du produit offert'))->toBeFalse();
});

test('legacy free admin gifts show the product value even without the gift flag', function () {
    $this->seed(PackageCatalogSeeder::class);
    $user = User::factory()->create();
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $gift = new Purchase();
    $gift->user_id = $user->id;
    $gift->package_id = $package->id;
    $gift->amount = 0;
    $gift->daily_income = 25 / 180;
    $gift->total_income_snapshot = 25;
    $gift->total_cycles_snapshot = 180;
    $gift->paid_cycles = 0;
    $gift->date = now()->addDay();
    $gift->validity = now()->addDays(180);
    $gift->status = 'active';
    $gift->save();

    $response = $this->actingAs($user)
        ->get(route('products', ['tab' => 'mine']))
        ->assertOk();

    $html = $response->getContent();
    $myProductsStart = strpos($html, 'id="my_products"');
    expect($myProductsStart)->not->toBeFalse();

    $myProductsHtml = substr($html, $myProductsStart);
    expect(str_contains($myProductsHtml, '<p class="label">Prix du produit</p>'))->toBeTrue()
        ->and(str_contains($myProductsHtml, price($package->price)))->toBeTrue()
        ->and(str_contains($myProductsHtml, 'Valeur du produit offert'))->toBeFalse()
        ->and(str_contains($myProductsHtml, 'Prix d’achat'))->toBeFalse();
});

test('a product purchased today shows the full cycle days remaining', function () {
    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $user = User::factory()->create(['balance' => $package->price]);
    Carbon::setTestNow(Carbon::parse('2026-11-27 12:34:56'));

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Investment successful.');

    $html = $this->actingAs($user)
        ->get(route('products', ['tab' => 'mine']))
        ->assertOk()
        ->getContent();

    expect(preg_match('/<p class="label">Jours restants<\/p>\s*<p class="value">180 jours<\/p>/', $html))->toBe(1);
});

test('a user can buy the same product repeatedly while they have enough balance', function () {
    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $user = User::factory()->create(['balance' => 6000]);
    $purchaseTime = Carbon::parse('2026-11-27 12:34:56');
    Carbon::setTestNow($purchaseTime);

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Investment successful.');

    $this->actingAs($user)
        ->post(route('purchase.confirmation', $package->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Investment successful.');

    expect(Purchase::query()->where('user_id', $user->id)->where('package_id', $package->id)->count())->toBe(2)
        ->and((float) $user->fresh()->balance)->toBe(0.0)
        ->and(Purchase::query()->where('user_id', $user->id)->where('package_id', $package->id)->pluck('total_income_snapshot')->map(fn ($total) => (float) $total)->all())->toBe([15000.0, 15000.0]);

    $purchases = Purchase::query()->where('user_id', $user->id)->where('package_id', $package->id)->get();
    foreach ($purchases as $purchase) {
        expect(Carbon::parse($purchase->date)->equalTo($purchaseTime->copy()->addDay()))->toBeTrue()
            ->and(Carbon::parse($purchase->created_at)->equalTo($purchaseTime))->toBeTrue();
    }

    Carbon::setTestNow($purchaseTime->copy()->addHours(24)->subSecond());
    expect(app(DailyProductEarningService::class)->processDue())->toBe(0);

    Carbon::setTestNow($purchaseTime->copy()->addDay());
    expect(app(DailyProductEarningService::class)->processDue())->toBe(2);
    foreach ($purchases as $purchase) {
        expect(Carbon::parse($purchase->fresh()->date)->equalTo($purchaseTime->copy()->addDays(2)))->toBeTrue();
    }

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
