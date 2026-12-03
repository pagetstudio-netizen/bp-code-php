<?php

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;

beforeEach(function () {
    // Exercise real CSRF checks, normally bypassed by Laravel in feature tests.
    $this->app->instance(VerifyCsrfToken::class, new class(
        $this->app,
        $this->app['encrypter'],
    ) extends VerifyCsrfToken {
        protected function runningUnitTests()
        {
            return false;
        }
    });
});

test('opening the logout URL displays a protected confirmation without signing out', function () {
    $this->actingAs(User::factory()->create())
        ->get('/logout')
        ->assertOk()
        ->assertSee('Voulez-vous vous déconnecter')
        ->assertSee('method="POST"', false)
        ->assertSee('name="_token"', false);

    $this->assertAuthenticated();
});

test('guests opening logout are redirected to login instead of a method error', function () {
    $this->get('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

test('valid logout invalidates the session and regenerates its token', function () {
    $token = str_repeat('a', 40);
    $this->actingAs(User::factory()->create())
        ->withSession(['_token' => $token, 'private_test_data' => 'remove-me'])
        ->post('/logout', ['_token' => $token])
        ->assertRedirect('/login')
        ->assertSessionMissing('private_test_data');

    $this->assertGuest();
    expect(session()->token())->not->toBe($token);
});

test('stale logout tokens recover through confirmation without bypassing CSRF', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['_token' => str_repeat('a', 40)])
        ->post('/logout', ['_token' => str_repeat('b', 40)])
        ->assertStatus(303)
        ->assertRedirect(route('logout.confirm'))
        ->assertSessionHas('error');

    $this->assertAuthenticated();
    $this->get('/logout')->assertOk()
        ->assertSee('Votre formulaire de déconnexion a expiré.');
});

test('expired guest logout tokens recover to login', function () {
    $this->post('/logout', ['_token' => 'expired'])
        ->assertStatus(303)
        ->assertRedirect(route('logout.confirm'));
    $this->get('/logout')->assertRedirect('/login');
    $this->assertGuest();
});
