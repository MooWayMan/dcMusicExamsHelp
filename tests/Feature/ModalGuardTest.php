<?php

// tests/Feature/ModalGuardTest.php
//
// Popups are drawn by MyModalConstructor, added 18 Dec 2026 for the Prizes
// popup. These files drew their own full-page overlay before it existed. The
// list may only get shorter: moving one onto the constructor means deleting
// its line here.

const HAND_ROLLED_OVERLAY_BASELINE = [
    'resources/js/components/BookingModal.vue',
    'resources/js/components/CookieConsent.vue',
    'resources/js/components/NewsletterPopup.vue',
    'resources/js/pages/Dashboard.vue',
    'resources/js/pages/admin/ExamEntries/Index.vue',
    'resources/js/pages/admin/Labels/Index.vue',
    'resources/js/pages/admin/SessionLogs/Index.vue',
    'resources/js/pages/admin/Tasks/Index.vue',
];

/**
 * Files that cover the whole page with an overlay of their own. AppLayout's
 * is the image-protection veil, not a popup, and components/ui holds the
 * reka-ui primitives the constructors are not built on.
 */
function handRolledOverlayFiles(): array
{
    return array_values(array_filter(
        guardOffenders('/\bfixed inset-0\b/', [
            'resources/js/components/reusables/MyModalConstructor.vue',
            'resources/js/components/layouts/AppLayout.vue',
        ]),
        fn (string $path) => ! str_starts_with($path, 'resources/js/components/ui/'),
    ));
}

test('no new page draws its own popup overlay', function () {
    expect(array_values(array_diff(handRolledOverlayFiles(), HAND_ROLLED_OVERLAY_BASELINE)))->toBe([]);
});

test('the overlay baseline only lists files that still need moving', function () {
    expect(array_values(array_diff(HAND_ROLLED_OVERLAY_BASELINE, handRolledOverlayFiles())))->toBe([]);
});

test('the popup touches document only once it is in a browser', function () {
    $source = guardSources()['resources/js/components/reusables/MyModalConstructor.vue'];

    expect($source)
        ->not->toContain('immediate: true')
        ->toContain('onMounted(() => follow(props.open))');
});
