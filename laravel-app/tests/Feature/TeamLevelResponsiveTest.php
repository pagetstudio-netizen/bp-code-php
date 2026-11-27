<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('team level details fit the viewport and stack summary cards on narrow phones', function () {
    $owner = User::factory()->create(['ref_id' => 'TEAMLEVEL01']);
    User::factory()->create(['ref_by' => $owner->ref_id]);

    $this->actingAs($owner)
        ->get(route('team.level', 1))
        ->assertOk()
        ->assertSee('Filleuls niveau 1')
        ->assertSee('name="viewport" content="width=device-width, initial-scale=1"', false)
        ->assertSee('box-sizing: border-box;', false)
        ->assertSee('grid-template-columns: repeat(2, minmax(0, 1fr));', false)
        ->assertSee('@media (max-width: 360px)', false)
        ->assertSee('grid-template-columns: 1fr;', false);
});
