<?php

// tests/Feature/GroupEmailDesignTest.php
//
// Things about group emails that are written in two places because they have
// to be: an email can't use the site's CSS, and the designer's choices are
// drawn in the browser but checked on the server. These fail if they drift.

use App\Services\GroupEmails\EmailContent;

function cssTokenHex(string $token): string
{
    $css = file_get_contents(resource_path('css/app.css'));
    preg_match('/:root\s*\{(.*?)\n\}/s', preg_replace('#/\*.*?\*/#s', '', $css), $root);
    preg_match('/--brand-'.preg_quote($token, '/').':\s*hsl\((\d+) ([\d.]+)% ([\d.]+)%\)/', $root[1], $m);
    [$h, $s, $l] = [(float) $m[1], $m[2] / 100, $m[3] / 100];

    $channel = function (int $n) use ($h, $s, $l) {
        $k = fmod($n + $h / 30, 12);

        return (int) round(255 * ($l - $s * min($l, 1 - $l) * max(-1, min($k - 3, 9 - $k, 1))));
    };

    return sprintf('#%02x%02x%02x', $channel(0), $channel(8), $channel(4));
}

test('the email colours are the site’s own brand colours', function () {
    foreach (config('group_emails.colours') as $token => $hex) {
        expect($hex)->toBe(cssTokenHex($token), "brand-{$token} is ".cssTokenHex($token));
    }
});

test('the designer offers exactly what the server accepts', function () {
    $options = file_get_contents(resource_path('js/lib/emailOptions.ts'));
    $offered = function (string $name) use ($options) {
        preg_match("/export const {$name}:.*?= \[(.*?)\n\]/s", $options, $list);
        preg_match_all("/value: '([^']+)'/", $list[1], $values);

        return $values[1];
    };
    $accepted = fn (string $rule) => array_map(
        fn ($v) => trim($v, '"'),
        explode(',', substr((string) EmailContent::rules()[$rule][1], 3)),
    );

    expect($offered('TONES'))->toBe($accepted('blocks.*.tone'))
        ->and($offered('ALIGNS'))->toBe($accepted('blocks.*.align'))
        ->and($offered('SIZES'))->toBe($accepted('blocks.*.size'))
        ->and($offered('HEADERS'))->toBe($accepted('design.header'))
        ->and($offered('BUTTON_COLOURS'))->toBe($accepted('design.button_colour'))
        ->and($offered('BUTTON_SHAPES'))->toBe($accepted('design.button_shape'))
        ->and($offered('FONTS'))->toBe($accepted('design.font'));
});

test('who may be emailed is decided in one place', function () {
    expect(guardOffenders("/whereNotNull\(\s*'(subscribers\.)?service_updates_at'/", ['app/Services/GroupEmails/Audience.php']))->toBe([]);
});

test('links in the email preview open a new tab', function () {
    $run = new Symfony\Component\Process\Process(
        ['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/emailPreview.test.ts'],
        base_path(),
    );
    $run->run();

    expect($run->isSuccessful())->toBeTrue($run->getOutput().$run->getErrorOutput());
});
