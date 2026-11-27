<?php

use App\Models\Admin;
use App\Models\Rebate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('admin can create referral commission settings when no record exists', function () {
    $admin = Admin::create([
        'name' => 'Primary Administrator',
        'email' => 'rebate-admin@example.invalid',
        'password' => Hash::make('DatabasePassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    Rebate::query()->delete();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.rebate.index'))
        ->assertOk()
        ->assertSee('Create New')
        ->assertSee('value="30"', false)
        ->assertSee('value="3"', false)
        ->assertSee('value="2"', false);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.rebate.insert'), [
            'team_commission1' => 1,
            'team_commission2' => 2,
            'team_commission3' => 3,
            'interest_commission1' => 4,
            'interest_commission2' => 5,
            'interest_commission3' => 6,
        ])
        ->assertRedirect(route('admin.rebate.index'));

    $rebate = Rebate::query()->firstOrFail();
    expect((float) $rebate->team_commission1)->toBe(1.0)
        ->and((float) $rebate->team_commission2)->toBe(2.0)
        ->and((float) $rebate->team_commission3)->toBe(3.0)
        ->and((float) $rebate->interest_commission1)->toBe(4.0);
});
