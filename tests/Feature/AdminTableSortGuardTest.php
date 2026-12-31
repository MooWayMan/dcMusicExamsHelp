<?php

// tests/Feature/AdminTableSortGuardTest.php
//
// Every admin table can be sorted by its headings (Paul, 31 Dec 2026, on
// finding the Prizes tables could not be). MyTableConstructor sorts by
// default, so a table only loses it by switching it off. These files still do;
// the list may only get shorter. The ones showing a page at a time need the
// whole list sorted before it is split into pages, not just the switch removed.

const ADMIN_TABLES_WITHOUT_SORT = [
    'resources/js/components/commission/admin/CommissionChecks.vue',
    'resources/js/components/commission/admin/CommissionPaidList.vue',
    'resources/js/components/commission/admin/CommissionPayList.vue',
    'resources/js/components/commission/admin/CommissionSignUps.vue',
    'resources/js/components/reconciliation/SessionPayments.vue',
    'resources/js/pages/admin/SiteStats/Index.vue',
];

function adminTablesWithoutSort(): array
{
    return collect(guardOffenders('/<MyTableConstructor\b[^>]*:sortable="false"/s', []))
        ->filter(fn (string $path) => str_contains($path, '/admin/')
            || str_starts_with($path, 'resources/js/components/reconciliation/'))
        ->sort()
        ->values()
        ->all();
}

test('no new admin table switches sorting off', function () {
    expect(array_values(array_diff(adminTablesWithoutSort(), ADMIN_TABLES_WITHOUT_SORT)))->toBe([]);
});

test('the list of admin tables without sorting only names ones still to do', function () {
    expect(array_values(array_diff(ADMIN_TABLES_WITHOUT_SORT, adminTablesWithoutSort())))->toBe([]);
});
