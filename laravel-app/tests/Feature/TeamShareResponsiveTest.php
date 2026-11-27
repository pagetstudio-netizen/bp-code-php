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

test('team level names remain readable on colored level headers', function () {
    $user = User::factory()->create(['ref_id' => 'TEAMHEADER001']);

    $this->actingAs($user)
        ->get(route('team'))
        ->assertOk()
        ->assertSee('Niveau 1')
        ->assertSee('Niveau 2')
        ->assertSee('Niveau 3')
        ->assertSee('.team-page__level-name {', false)
        ->assertSee('color: #ffffff;', false)
        ->assertSee('white-space: nowrap;', false);
});
