<?php

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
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

test('expired authentication forms recover without saving passwords or creating accounts', function (string $path) {
    $this->withSession(['_token' => str_repeat('a', 40)])
        ->post($path, [
            '_token' => 'expired',
            'phone' => '687123456',
            'phone_code' => '+237',
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
            'pin' => '1234',
        ])
        ->assertStatus(303)
        ->assertRedirect($path)
        ->assertSessionHasInput('phone', '687123456')
        ->assertSessionHasInput('phone_code', '+237')
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation')
        ->assertSessionMissing('_old_input.pin');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $this->get($path)->assertOk()
        ->assertSee('Votre session a expiré.')
        ->assertSee('name="_token"', false);
})->with(['/login', '/register']);

test('expired money forms never create a transaction or replay the action', function (string $routeName) {
    Http::preventStrayRequests();
    $user = User::factory()->create(['balance' => 5000]);

    $this->actingAs($user)->withSession(['_token' => str_repeat('a', 40)])
        ->from(route('user.withdraw'))
        ->post(route($routeName), ['_token' => 'expired', 'amount' => 3000, 'country' => 'TG'])
        ->assertStatus(303)
        ->assertRedirect(route('user.withdraw'))
        ->assertSessionHas('error');

    expect((float) $user->fresh()->balance)->toBe(5000.0);
    $this->assertDatabaseCount('withdrawals', 0);
    $this->assertDatabaseCount('deposits', 0);
    Http::assertNothingSent();
})->with(['user.withdraw.request', 'ppaypros.payment.initiate']);

test('expired sessions on protected forms recover directly to login', function () {
    $this->post(route('user.withdraw.request'), ['_token' => 'expired'])
        ->assertStatus(303)
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

test('recovery never redirects to an external referrer', function () {
    $this->actingAs(User::factory()->create())
        ->withHeader('Referer', 'https://untrusted.example/withdraw')
        ->post(route('user.withdraw.request'), ['_token' => 'expired'])
        ->assertStatus(303)
        ->assertRedirect(route('dashboard'));
});

test('recovery avoids a referrer that has no GET route', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('user.withdraw.request'))
        ->post(route('user.withdraw.request'), ['_token' => 'expired'])
        ->assertStatus(303)
        ->assertRedirect(route('dashboard'));
});

test('JSON clients receive an explicit expiry response without automatic retry', function () {
    $this->postJson('/register', ['_token' => 'expired'])
        ->assertStatus(419)
        ->assertJsonPath('code', 'SESSION_EXPIRED')
        ->assertJsonPath('retry', false);
    $this->assertDatabaseCount('users', 0);
});

test('expired administrator login returns to its login page', function () {
    $this->post(route('admin.login-submit'), ['_token' => 'expired'])
        ->assertStatus(303)
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('error');
});

test('registration can be retried normally with a fresh form after expiry', function () {
    $this->withSession(['_token' => str_repeat('a', 40)])
        ->post('/register', ['_token' => 'expired'])
        ->assertRedirect('/register');
    $this->get('/register')->assertOk();

    $this->post('/register', [
        '_token' => session()->token(),
        'phone_code' => '+237',
        'phone' => '687123456',
        'password' => 'abc123',
    ])->assertRedirect(\App\Providers\RouteServiceProvider::HOME);

    $this->assertAuthenticated();
    $this->assertDatabaseCount('users', 1);
});

test('authentication HTML is never cached with an old CSRF token', function (string $path) {
    $response = $this->get($path)->assertOk()
        ->assertHeader('Pragma', 'no-cache');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->toContain('private');
})->with(['/login', '/register']);
