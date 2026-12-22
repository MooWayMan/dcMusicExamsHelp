<?php

// tests/Feature/ListReturnGuardTest.php
//
// A link back to an admin list returns to the list as it was left (search,
// filter, sort, page). Before 17 Dec 2026 the Students breadcrumb on a
// student's page was a plain href="/admin/students", so every visit cleared
// the search. A list page that calls useRememberListUrl('/admin/x') is one
// whose filters matter; no other admin page may link to it with a fixed href.

function rememberedLists(): array
{
    return collect(guardSources())
        ->filter(fn ($code, $path) => str_starts_with($path, 'resources/js/pages/admin/'))
        ->flatMap(function ($code) {
            preg_match_all("#useRememberListUrl\('(/admin/[a-z-]+)'\)#", $code, $m);

            return $m[1];
        })
        ->unique()
        ->values()
        ->all();
}

test('the Students, Orders and Schools lists remember where they were left', function () {
    expect(rememberedLists())->toContain('/admin/students', '/admin/orders', '/admin/schools');
});

test('no admin page links back to a remembered list with a fixed href', function () {
    foreach (rememberedLists() as $list) {
        $pattern = '#\shref="'.preg_quote($list, '#').'"#';
        $offenders = collect(guardSources())
            ->filter(fn ($code, $path) => str_starts_with($path, 'resources/js/pages/admin/') && preg_match($pattern, $code) === 1)
            ->keys()
            ->all();

        expect($offenders)->toBe([], "Use useListReturnHref('{$list}') instead of href=\"{$list}\"");
    }
});

test('the list address is stored in one place', function () {
    expect(guardOffenders("#'list-return:'#", ['resources/js/composables/useListReturn.ts']))->toBe([]);
});
