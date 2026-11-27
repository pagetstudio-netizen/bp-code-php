<?php

use App\Models\Admin;
use App\Models\Rebate;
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
        ->assertSee('value="inactive"', false)
        ->assertSee('value="800"', false)
        ->assertSee('value="30"', false)
        ->assertSee('value="3"', false)
        ->assertSee('value="2"', false);

    expect(Setting::query()->count())->toBe(0);
    expect((float) Rebate::query()->firstOrFail()->team_commission1)->toBe(30.0);
});
