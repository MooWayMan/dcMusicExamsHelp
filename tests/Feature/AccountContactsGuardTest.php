<?php

// tests/Feature/AccountContactsGuardTest.php
//
// Making a contact for an account happens in App\Services\AccountContacts and
// nowhere else. Keyed on the act: a contact created with the sign-up source.
// Comments are stripped by guardSources() in tests/Pest.php.

test('a contact for an account is made once, in AccountContacts', function () {
    expect(guardOffenders("/'account_signup'/", ['app/Services/AccountContacts.php']))->toBe([]);
});
