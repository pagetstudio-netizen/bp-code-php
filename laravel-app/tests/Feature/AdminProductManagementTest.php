<?php

use App\Models\Admin;
use App\Models\Package;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\PackageCatalogSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;

function productAdminForTest(): Admin
{
    return Admin::create([
        'name' => 'Product Administrator',
        'email' => 'products-admin@example.invalid',
        'password' => Hash::make('DatabasePassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);
}

test('admin can create and edit products only in the single product category', function () {
    $admin = productAdminForTest();

    $createResponse = $this->actingAs($admin, 'admin')
        ->post(route('admin.console.products.store'), [
            'name' => 'Produit de test',
            'price' => 9000,
            'duration' => 30,
            'commission_with_avg_amount' => 10800,
            'photo' => UploadedFile::fake()->image('product.png'),
            'reason' => 'Création du produit de test',
        ]);

    $createResponse->assertRedirect();
    $createdProduct = Package::query()->where('name', 'Produit de test')->firstOrFail();
    expect($createdProduct->category)->toBe('product');

    $photoPath = public_path(str_replace('/public/', '', $createdProduct->photo));
    if (is_file($photoPath)) {
        unlink($photoPath);
    }

    $editResponse = $this->actingAs($admin, 'admin')
        ->put(route('admin.console.products.update', $createdProduct->id), [
            'name' => 'Produit modifié',
            'price' => 12000,
            'duration' => 40,
            'commission_with_avg_amount' => 15000,
            'category' => 'activity',
            'reason' => 'Mise à jour du produit de test',
        ]);

    $editResponse->assertRedirect();
    expect($createdProduct->fresh()->category)->toBe('product')
        ->and($createdProduct->fresh()->name)->toBe('Produit modifié')
        ->and((float) $createdProduct->fresh()->price)->toBe(12000.0)
        ->and((float) $createdProduct->fresh()->commission_with_avg_amount)->toBe(7500.0);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.console.products.index'))
        ->assertOk()
        ->assertSee('Catégorie')
        ->assertSee('Produit modifié')
        ->assertSee('value="12000"', false)
        ->assertSee('value="15000"', false)
        ->assertDontSee('Limite maximale d’achats')
        ->assertDontSee('Bien-être');
});

test('admin can close and reopen a product without deleting it', function () {
    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $admin = productAdminForTest();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.console.products.index'))
        ->assertOk()
        ->assertSee('Fermer la vente')
        ->assertSee('product-status/sold-out.png');

    $this->actingAs($admin, 'admin')
        ->put(route('admin.console.products.availability', $package->id), ['status' => 'inactive'])
        ->assertRedirect()
        ->assertSessionHas('success', 'Le produit est fermé; il reste visible dans le catalogue.');

    expect($package->fresh()->status)->toBe('inactive')
        ->and(Package::query()->find($package->id))->not->toBeNull();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.console.products.index'))
        ->assertOk()
        ->assertSee('Ouvrir la vente')
        ->assertSee('product-status/available.png');

    $this->actingAs($admin, 'admin')
        ->put(route('admin.console.products.availability', $package->id), ['status' => 'active'])
        ->assertRedirect()
        ->assertSessionHas('success', 'Le produit est ouvert aux achats.');

    expect($package->fresh()->status)->toBe('active');
});

test('admin cannot create or edit products with the same displayed FCFA price', function () {
    $this->seed(PackageCatalogSeeder::class);
    $admin = productAdminForTest();
    $productB = Package::query()->where('name', 'Revenus de produits B')->firstOrFail();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.console.products.store'), [
            'name' => 'Prix visuellement dupliqué',
            'price' => 3000,
            'duration' => 180,
            'commission_with_avg_amount' => 25,
            'photo' => UploadedFile::fake()->image('duplicate-price.png'),
            'reason' => 'Vérification de prix dupliqué',
        ])
        ->assertSessionHasErrors('price');

    $this->actingAs($admin, 'admin')
        ->put(route('admin.console.products.update', $productB->id), [
            'name' => $productB->name,
            'price' => 3000,
            'duration' => 180,
            'commission_with_avg_amount' => 50,
            'reason' => 'Vérification de prix dupliqué',
        ])
        ->assertSessionHasErrors('price');

    expect(Package::query()->count())->toBe(8)
        ->and((float) $productB->fresh()->price)->toBe(12000.0);
});

test('admin can delete a product that has no attached purchase history', function () {
    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();

    $response = $this->actingAs(productAdminForTest(), 'admin')
        ->delete(route('admin.console.products.delete', $package->id), [
            'reason' => 'Produit créé par erreur',
        ]);

    $response->assertRedirect();
    expect(Package::query()->find($package->id))->toBeNull();
});

test('admin deletion deactivates a product with purchases and preserves their history', function () {
    $this->seed(PackageCatalogSeeder::class);
    $package = Package::query()->where('name', 'Revenus de produits A')->firstOrFail();
    $user = User::factory()->create();

    $purchase = new Purchase();
    $purchase->user_id = $user->id;
    $purchase->package_id = $package->id;
    $purchase->amount = 5;
    $purchase->daily_income = 0.4;
    $purchase->hourly = 0.4 / 24;
    $purchase->date = now()->addDay()->format('Y-m-d H:i:s');
    $purchase->validity = now()->addDays(30);
    $purchase->status = 'active';
    $purchase->save();

    $response = $this->actingAs(productAdminForTest(), 'admin')
        ->delete(route('admin.console.products.delete', $package->id), [
            'reason' => 'Fin de commercialisation',
        ]);

    $response->assertRedirect();
    expect($package->fresh()->status)->toBe('inactive')
        ->and(Purchase::query()->find($purchase->id))->not->toBeNull();
});
