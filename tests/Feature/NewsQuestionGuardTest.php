<?php

// tests/Feature/NewsQuestionGuardTest.php
//
// Every sign-up form, old or new, has to ask "Can I email you Trinity news?"
// with NewsQuestion.vue, and the server has to insist on an answer (Paul,
// 1 Jan 2027). When it was a box to tick, most people missed it.

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Public pages that take an email address but don't sign anybody up.
const EMAIL_BUT_NOT_A_SIGN_UP = [
    'resources/js/components/groupEmails/AddPersonPopup.vue',     // admin: asks how they told Paul yes
    'resources/js/components/trinityTeam/TrinityPersonPopup.vue', // admin: Trinity staff
    'resources/js/pages/Contact.vue',                             // a message to Paul
    'resources/js/pages/ConstructorsDemo.vue',                    // shows the components
    'resources/js/pages/Dashboard.vue',                           // already signed in
    'resources/js/pages/auth/ChoosePassword.vue',                 // answered when joining the scheme
    'resources/js/pages/auth/ForgotPassword.vue',
    'resources/js/pages/auth/Login.vue',
    'resources/js/pages/auth/ResetPassword.vue',
    'resources/js/pages/settings/Profile.vue',                    // has its own email choices
];

test('every form that takes an email asks the news question', function () {
    $missing = collect(guardSources())
        ->filter(fn ($code, $path) => str_ends_with($path, '.vue')
            && ! str_starts_with($path, 'resources/js/pages/admin/')
            && ! in_array($path, EMAIL_BUT_NOT_A_SIGN_UP, true)
            && preg_match('/type="email"/', $code) === 1
            && ! str_contains($code, '<NewsQuestion'))
        ->keys()
        ->all();

    expect($missing)->toBe([]);
});

test('the server refuses a sign-up that leaves the news question out', function (string $url) {
    $this->postJson($url, ['name' => 'Ann', 'email' => 'ann@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['marketing_consent' => 'Please choose yes or no to Trinity news.']);
})->with(['/register', '/teacher-commission/join', '/lead-magnet/subscribe']);
