<?php

// tests/Feature/ServerRenderingTest.php
//
// Public pages are sent ready-made, so search engines get words and not a blank
// page. Pages behind a login are left to the browser.

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

function pagesLeftToTheBrowser(): array
{
    return (new ReflectionProperty(HandleInertiaRequests::class, 'withoutSsr'))->getValue(app(HandleInertiaRequests::class));
}

test('every page behind a login is left to the browser', function () {
    $missed = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods()) && in_array('auth', $route->gatherMiddleware()))
        ->map(fn ($route) => $route->uri())
        ->reject(fn ($uri) => Str::is(pagesLeftToTheBrowser(), $uri))
        ->values()
        ->all();

    expect($missed)->toBe([]);
});

test('every page in the sitemap is sent ready-made', function () {
    preg_match_all('~<loc>https://musicexams\.help/?([^<]*)</loc>~', file_get_contents(resource_path('seo/sitemap.xml')), $urls);

    expect($urls[1])->not->toBeEmpty()
        ->and(array_filter($urls[1], fn ($path) => Str::is(pagesLeftToTheBrowser(), $path)))->toBe([]);
});
