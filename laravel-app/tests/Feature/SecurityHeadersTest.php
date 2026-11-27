<?php

use Illuminate\Support\Facades\Config;

it('adds browser security headers without blocking the preview', function () {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('restricts API CORS responses to configured origins', function () {
    Config::set('cors.allowed_origins', [
        'https://trusted.example',
        'https://another-trusted.example',
    ]);

    $untrusted = $this->withHeader('Origin', 'https://untrusted.example')
        ->getJson('/api/user');

    expect($untrusted->headers->get('Access-Control-Allow-Origin'))->toBeNull();

    $trusted = $this->withHeader('Origin', 'https://trusted.example')
        ->getJson('/api/user');

    expect($trusted->headers->get('Access-Control-Allow-Origin'))
        ->toBe('https://trusted.example');
});
