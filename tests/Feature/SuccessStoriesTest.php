<?php

// tests/Feature/SuccessStoriesTest.php
//
// The musicians and stories live once, in resources/js/data/successStories.ts.
// They name real people, so the wording has to stay true without anyone
// remembering to update it.

test('the success stories page draws from the shared data', function () {
    $page = guardSources()['resources/js/pages/SuccessStories.vue'];

    expect($page)->toContain('MUSICIAN_GROUPS')
        ->and($page)->toContain('TRINITY_STORIES')
        ->and($page)->toContain('have not endorsed it');
});

test('a musician is described in words that do not go out of date', function () {
    $data = guardSources()['resources/js/data/successStories.ts'];
    preg_match_all("/^\s+detail: '(.+)',$/m", $data, $details);

    expect($details[1])->not->toBeEmpty();
    foreach ($details[1] as $detail) {
        expect($detail)->not->toMatch('/\b(still|currently|now|nowadays|today|recently|at the moment)\b/i');
    }
});

test('every musician and story links to a secure public page', function () {
    $data = guardSources()['resources/js/data/successStories.ts'];

    $names = preg_match_all("/^\s+name: '/m", $data);
    $links = preg_match_all("/^\s+link: ('https:\/\/|`\\$\{TRINITY_STORIES_URL\}\/)/m", $data);

    expect($names)->toBeGreaterThan(0)->and($links)->toBe($names);
});

test('YouTube is embedded by VideoModal only, through its no-cookie address', function () {
    expect(guardOffenders('/youtube(-nocookie)?\.com\/embed/', ['resources/js/components/VideoModal.vue']))->toBe([])
        ->and(guardSources()['resources/js/components/VideoModal.vue'])->toContain('youtube-nocookie.com/embed/');
});
