<?php

// tests/Feature/PasswordFieldsTest.php
//
// The words under the password box say what the live site really asks for.

test('the password help matches the live rules', function () {
    $words = file_get_contents(resource_path('js/lib/passwordRules.ts'));
    $rules = guardSources()['app/Providers/AppServiceProvider.php'];

    expect(preg_match('/Password::min\((\d+)\)/', $rules, $min))->toBe(1)
        ->and($words)->toContain("At least {$min[1]} characters");

    foreach (['mixedCase()' => 'a capital letter, a small letter', 'numbers()' => 'a number', 'symbols()' => 'a symbol'] as $rule => $said) {
        expect($rules)->toContain($rule)->and($words)->toContain($said);
    }
});

test('a new password is chosen in one place', function () {
    $pages = array_keys(array_filter(
        guardSources(),
        fn (string $code, string $path) => str_starts_with($path, 'resources/js/') && str_contains($code, 'name="password_confirmation"'),
        ARRAY_FILTER_USE_BOTH,
    ));

    expect($pages)->toEqualCanonicalizing([
        'resources/js/components/auth/PasswordFields.vue',
        // The settings page also asks for the current password.
        'resources/js/pages/settings/Security.vue',
    ]);
});

test('a password box can show what has been typed', function () {
    $box = guardSources()['resources/js/components/reusables/MyInputConstructor.vue'];

    expect($box)->toContain(':type="inputType"')->toContain("'Show password'");

    // A hand-typed box would have no eye. PasswordInput is the settings pages' own, which has one.
    expect(guardOffenders('/<input\b[^>]*type="password"/', []))->toBe([]);
});
