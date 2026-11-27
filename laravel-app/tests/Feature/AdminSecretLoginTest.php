<?php

use App\Models\Admin;
use Database\Seeders\PrimaryAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'admin.primary_login' => [
            'enabled' => true,
            'email' => 'owner@example.invalid',
            'phone' => '+22890123456',
            'pin' => '681294',
            'password' => 'StrongAdminPassword123',
        ],
    ]);
});

test('the primary admin signs in only with the configured secrets and linked account', function () {
    $admin = Admin::create([
        'name' => 'Primary Administrator',
        'email' => 'owner@example.invalid',
        'password' => Hash::make('DatabasePassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $response = $this->post(route('admin.login-submit'), [
        'auth_mode' => 'primary',
        'phone' => '+22890123456',
        'pin' => '681294',
        'password' => 'StrongAdminPassword123',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    expect(Auth::guard('admin')->id())->toBe($admin->id);
});

test('the primary admin seeder safely creates the secret-bound super-admin', function () {
    $this->seed(PrimaryAdminSeeder::class);

    $admin = Admin::query()->where('email', 'owner@example.invalid')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->type)->toBe('admin')
        ->and($admin->access_level)->toBe('super_admin')
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('StrongAdminPassword123', $admin->password))->toBeTrue();

    $this->seed(PrimaryAdminSeeder::class);

    expect(Admin::query()->where('email', 'owner@example.invalid')->count())->toBe(1);
});

test('delegated administrators can still sign in with their own database account', function () {
    $admin = Admin::create([
        'name' => 'Delegated Administrator',
        'email' => 'delegate@example.invalid',
        'password' => Hash::make('DelegatedPassword123'),
        'type' => 'admin',
        'access_level' => 'operations',
        'is_active' => true,
    ]);

    $response = $this->post(route('admin.login-submit'), [
        'auth_mode' => 'delegated',
        'email' => 'DELEGATE@example.invalid',
        'password' => 'DelegatedPassword123',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    expect(Auth::guard('admin')->id())->toBe($admin->id);
});

test('wrong primary secrets and non-super-admin account bindings are rejected', function () {
    Admin::create([
        'name' => 'Not the Primary Administrator',
        'email' => 'owner@example.invalid',
        'password' => Hash::make('DatabasePassword123'),
        'type' => 'admin',
        'access_level' => 'operations',
        'is_active' => true,
    ]);

    $response = $this->post(route('admin.login-submit'), [
        'auth_mode' => 'primary',
        'phone' => '+22890123456',
        'pin' => '111111',
        'password' => 'StrongAdminPassword123',
    ]);

    $response->assertSessionHasErrors('credentials');
    $this->assertGuest('admin');
});
