<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Hash;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $response = $this->post('/login', [
        'phone_code' => $user->phone_code,
        'phone' => $user->phone,
        'password' => 'StrongPassword123',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create(['password' => Hash::make('StrongPassword123')]);

    $this->post('/login', [
        'phone_code' => $user->phone_code,
        'phone' => $user->phone,
        'password' => 'WrongPassword123',
    ]);

    $this->assertGuest();
});

test('users can log out through the post logout route', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect('/login');
    $this->assertGuest();
});

test('Cameroon users can sign in with their nine digit number and a six character password', function () {
    User::factory()->create([
        'phone_code' => '+237',
        'phone' => '687123456',
        'password' => Hash::make('abc123'),
    ]);

    $this->post('/login', [
        'phone_code' => '+237',
        'phone' => '687123456',
        'password' => 'abc123',
    ])->assertRedirect(RouteServiceProvider::HOME);
    $this->assertAuthenticated();
});

test('failed login preserves phone and country but never the password and renders errors inline', function () {
    $this->from('/login')->post('/login', [
        'phone_code' => '+237',
        'phone' => '687123456',
        'password' => 'wrong-password',
    ])->assertRedirect('/login')
        ->assertSessionHasInput('phone_code', '+237')
        ->assertSessionHasInput('phone', '687123456')
        ->assertSessionMissing('_old_input.password');

    $this->get('/login')->assertOk()
        ->assertSee('Numéro, pays ou mot de passe incorrect.')
        ->assertSee('value="687123456"', false)
        ->assertDontSee('/toast.js', false);
    $this->assertGuest();
});

test('login rejects letters and invalid Cameroon phone lengths', function (string $phone) {
    $this->from('/login')->post('/login', [
        'phone_code' => '+237',
        'phone' => $phone,
        'password' => 'abc123',
    ])->assertRedirect('/login')->assertSessionHasErrors('phone');
    $this->assertGuest();
})->with(['text', '687test123', '68712345', '687123456789012']);
