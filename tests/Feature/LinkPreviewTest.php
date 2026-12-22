<?php

// tests/Feature/LinkPreviewTest.php
//
// LinkedIn, Facebook and WhatsApp build a link's preview from the HTML the
// server sends and never run the JavaScript. Until 22 Dec 2026 the preview tags
// were only added in the browser, so shared links had no picture.

test('the server sends the link preview tags on public pages', function (string $url) {
    $html = $this->get($url)->assertOk()->getContent();

    foreach (['property="og:title"', 'property="og:description"', 'property="og:image"', 'name="description"'] as $tag) {
        expect(substr_count($html, $tag))->toBe(1, "{$url} should send {$tag} once");
    }

    expect($html)->toContain('images/social-share.png');
})->with(['/', '/for-teachers', '/contact']);

test('the preview picture exists at the size the tags promise', function () {
    [$width, $height] = getimagesize(public_path('images/social-share.png'));

    expect([$width, $height])->toBe([1200, 627]);
});

test('every preview tag is handed over to Head.vue in the browser', function () {
    $blade = file_get_contents(resource_path('views/app.blade.php'));
    preg_match_all('/<meta (?:property="og:|name="(?:description|twitter:))[^\n]*>/', $blade, $tags);

    expect($tags[0])->not->toBeEmpty();
    foreach ($tags[0] as $tag) {
        expect($tag)->toContain('data-inertia=""');
    }
});

test('the fallback description matches the one in Head.vue', function () {
    preg_match("/shareDescription = '([^']+)'/", file_get_contents(resource_path('views/app.blade.php')), $match);

    expect($match[1] ?? '')->not->toBe('')
        ->and(file_get_contents(resource_path('js/components/layouts/Head.vue')))->toContain($match[1]);
});
