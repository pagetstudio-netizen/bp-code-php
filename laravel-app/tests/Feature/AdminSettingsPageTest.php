<?php

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Support\Facades\Hash;

test('admin settings page renders when no settings record exists yet', function () {
    $admin = Admin::create([
        'name' => 'Primary Administrator',
        'email' => 'owner@example.invalid',
        'password' => Hash::make('DatabasePassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin, 'admin')
        ->get(route('admin.setting.index'));

    $response->assertOk()
        ->assertSee('Dépôt minimum (FCFA)')
        ->assertSee('Withdraw Switch')
        ->assertSee('value="inactive"', false);

    expect(Setting::query()->count())->toBe(0);
});
