<?php

// tests/Feature/WhatsNewTest.php
//
// The "What's New" cards on the homepage (resources/js/data/whatsNew.ts). Each
// one must lead somewhere, and there must never be so many that nobody reads them.

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('every What’s New card goes to a page that is there, and there are three at most', function () {
    $data = guardSources()['resources/js/data/whatsNew.ts'];
    $paths = guardSources()['resources/js/data/successStories.ts'];

    preg_match_all('/^    link: (.+),$/m', $data, $urls);
    expect(count($urls[1]))->toBeGreaterThan(0)->toBeLessThanOrEqual(3);

    foreach ($urls[1] as $url) {
        if ($url === 'SUCCESS_STORIES_PATH') {
            expect($paths)->toContain("SUCCESS_STORIES_PATH = '/success-stories'");
            $url = '/success-stories';
        }

        $this->get(strtok(trim($url, "'`"), '#'))->assertOk();
    }
});

test('the homepage shows What’s New', function () {
    expect(guardSources()['resources/js/pages/Welcome.vue'])->toContain('<WhatsNew />');
});

test('an AI picture on a What’s New card says so', function () {
    $data = guardSources()['resources/js/data/whatsNew.ts'];

    expect(substr_count($data, 'image: atcl.photo'))->toBe(substr_count($data, "imageNote: 'AI-generated picture'"));
});
