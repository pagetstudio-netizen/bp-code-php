<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('team tab uses a bounded mobile layout without forcing horizontal overflow', function () {
    $user = User::factory()->create(['ref_id' => 'TEAMRESP001']);

    $this->actingAs($user)
        ->get(route('team.share'))
        ->assertOk()
        ->assertSee('name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"', false)
        ->assertSee('width: 100%; max-width: 620px; min-width: 0;', false)
        ->assertSee('grid-template-columns: repeat(2, minmax(0, 1fr));', false)
        ->assertSee('@media (max-width: 360px)', false)
        ->assertSee('grid-template-columns: 1fr;', false)
        ->assertSee('Votre code d’invitation');
});
