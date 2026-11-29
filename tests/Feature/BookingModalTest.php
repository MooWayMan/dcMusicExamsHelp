<?php

// tests/Feature/BookingModalTest.php
//
// The booking window offers the four Trinity booking systems plus one card for
// exams Trinity only takes through the local representative (paper theory
// diplomas, organ, duet, group, teaching diplomas). That card emails Paul and
// is tracked as an enquiry, never as a booking conversion.

test('the through-the-rep card emails Paul and is not counted as a booking', function () {
    $modal = guardSources()['resources/js/components/BookingModal.vue'];

    expect($modal)->toContain("id: 'through-rep'")
        ->and($modal)->toContain("url: 'mailto:musicexams@musicexams.help")
        ->and($modal)->toContain("trackEvent('rep_email_click'")
        ->and($modal)->toContain("if (option.id === 'through-rep')");
});
