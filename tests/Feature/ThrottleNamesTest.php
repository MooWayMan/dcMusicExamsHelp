<?php

// tests/Feature/ThrottleNamesTest.php
//
// Laravel counts every unnamed `throttle:n,m` together for one visitor. On
// 31 Dec 2026 the anonymous page and button counter was found to be using up
// the public forms' five tries a minute, so looking round the site and then
// pressing "Join now" said "Too many tries".

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('looking round the site never uses up the tries on a form', function () {
    Mail::fake();

    for ($i = 0; $i < 20; $i++) {
        $this->postJson('/stats', ['kind' => 'page', 'path' => '/for-teachers']);
    }

    $this->postJson('/teacher-commission/join', [])->assertUnprocessable();
});

test('every numeric throttle on our own routes has a name', function () {
    $unnamed = collect(Route::getRoutes())
        ->flatMap(fn ($route) => collect($route->gatherMiddleware())
            ->filter(fn ($name) => is_string($name) && preg_match('/^throttle:\d+,\d+$/', $name))
            ->map(fn () => $route->uri()))
        // Fortify's own two, and the one API route, which shares with nothing.
        ->reject(fn ($uri) => str_starts_with($uri, 'email/') || str_starts_with($uri, 'api/'))
        ->values()
        ->all();

    expect($unnamed)->toBe([]);
});
