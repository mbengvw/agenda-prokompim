<?php

use App\Models\User;

test('login form checks remember device by default', function () {
    $response = $this->get('/login');

    $response->assertOk();
    expect($response->getContent())->toMatch('/id="remember_me"[^>]*\schecked/');
});

test('remembered login sets a recaller cookie valid for 400 days', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $recaller = collect($response->baseResponse->headers->getCookies())
        ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));

    expect($recaller)->not->toBeNull();
    expect($recaller->getExpiresTime())->toBeGreaterThan(now()->addDays(399)->getTimestamp());
});

test('login without remember does not set a recaller cookie', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $hasRecaller = collect($response->baseResponse->headers->getCookies())
        ->contains(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));

    expect($hasRecaller)->toBeFalse();
});
