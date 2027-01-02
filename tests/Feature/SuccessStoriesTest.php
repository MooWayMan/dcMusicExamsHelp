<?php

// tests/Feature/SuccessStoriesTest.php
//
// The public Success Stories page. It names real people, so what it must never
// do is show someone who has been hidden, or where Paul saw their letters.

use App\Models\SuccessStory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the page starts with everyone moved across from the old list', function () {
    $this->get('/success-stories')->assertOk()->assertInertia(fn ($page) => $page
        ->component('SuccessStories')
        ->has('groups', 5)
        ->where('groups.0.title', 'In the orchestra')
        ->where('groups.0.musicians.0.name', 'Paul Beniston')
        ->where('groups.0.musicians.0.letters', 'FTCL')
        ->where('groups', fn ($groups) => collect($groups)->sum(fn ($group) => count($group['musicians'])) === 68)
        ->has('stories', 6)
        ->where('stories.0.youtube_id', 'fUZKNIWwl64')
        ->where('checked', 'January 2027'));
});

test('someone hidden is not sent to the page at all', function () {
    SuccessStory::where('name', 'Ian Tracey')->sole()->update(['is_hidden' => true]);

    $this->get('/success-stories')->assertOk()->assertDontSee('Ian Tracey');
});

test('where the letters were seen is never public', function () {
    SuccessStory::where('name', 'Ian Tracey')->sole()->update(['proof_url' => 'https://example.com/secret-proof']);

    $this->get('/success-stories')->assertOk()->assertSee('Ian Tracey')->assertDontSee('secret-proof');
});

test('the page gives the oldest check, so it never claims more than is true', function () {
    SuccessStory::where('name', 'Ian Tracey')->sole()->update(['checked_on' => '2026-06-30']);

    $this->get('/success-stories')->assertInertia(fn ($page) => $page->where('checked', 'June 2026'));
});

test('a group with nobody in it is left out', function () {
    SuccessStory::where('section', 'military-bands')->delete();

    $this->get('/success-stories')->assertInertia(fn ($page) => $page
        ->has('groups', 4)
        ->where('groups', fn ($groups) => ! collect($groups)->pluck('id')->contains('military-bands')));
});

test('the wording is made safe before the card draws it as HTML', function () {
    SuccessStory::where('name', 'Paul Beniston')->sole()->update(['detail' => '<script>alert(1)</script> & more']);

    $this->get('/success-stories')->assertInertia(fn ($page) => $page
        ->where('groups.0.musicians.0.detail', '&lt;script&gt;alert(1)&lt;/script&gt; &amp; more'));
});

test('the page says nobody listed has endorsed it', function () {
    expect(guardSources()['resources/js/pages/SuccessStories.vue'])->toContain('have not endorsed it');
});

test('YouTube is embedded by VideoModal only, through its no-cookie address', function () {
    expect(guardOffenders('/youtube(-nocookie)?\.com\/embed/', ['resources/js/components/VideoModal.vue']))->toBe([])
        ->and(guardSources()['resources/js/components/VideoModal.vue'])->toContain('youtube-nocookie.com/embed/');
});

test('the three diplomas are written once, each with its photo', function () {
    $diplomas = guardSources()['resources/js/data/diplomas.ts'];
    preg_match_all("/photo: '([^']+)'/", $diplomas, $photos);

    expect(guardOffenders('/Licentiate of Trinity College London/', ['resources/js/data/diplomas.ts']))->toBe([])
        ->and($photos[1])->toHaveCount(3);

    foreach ($photos[1] as $photo) {
        expect(public_path($photo))->toBeFile();
    }
});

test('the diploma photos are labelled as AI, on the page and inside the files', function () {
    expect(guardSources()['resources/js/pages/SuccessStories.vue'])->toContain('AI-generated pictures')
        ->and(guardOffenders('/diploma\.photo\b/', ['resources/js/pages/SuccessStories.vue']))->toBe([]);

    foreach (['atcl', 'ltcl', 'ftcl'] as $letters) {
        expect(file_get_contents(public_path("images/diploma-{$letters}.webp")))->toContain('trainedAlgorithmicMedia');
    }
});

test('a diploma is never said to be equal to a whole degree', function () {
    expect(guardOffenders('/Equivalent to [^\'"\n]*degree/i', []))->toBe([]);
});

test('each teaching diploma finds the fee for both its units', function () {
    $fees = guardSources()['resources/js/data/examFees.ts'];
    preg_match_all("/feeName: '([^']+)'/", guardSources()['resources/js/data/diplomas.ts'], $names);

    expect($names[1])->toHaveCount(2);

    // Every year's schedule has a Unit 1 and a Unit 2 under that name.
    foreach ($names[1] as $name) {
        expect(substr_count($fees, "diploma: '{$name}', unit:"))->toBe(2 * preg_match_all('/^    year: \d{4},$/m', $fees));
    }
});

test('the links to the two kinds of diploma go to a part of the page that is there', function () {
    expect(guardSources()['resources/js/data/diplomas.ts'])->toContain("TEACHING_DIPLOMAS_ID = 'teaching-diplomas'")
        ->and(guardSources()['resources/js/pages/ExamGuideGrades.vue'])->toContain(':id="TEACHING_DIPLOMAS_ID"', ':id="PERFORMANCE_DIPLOMAS_ID"')
        ->and(guardSources()['resources/js/data/searchIndex.ts'])->toContain('/exam-guide/grades-explained#teaching-diplomas');
});

test('teachers are told they can take any diploma, not only a teaching one', function () {
    expect(guardSources()['resources/js/data/whatsNew.ts'])->toContain('#${PERFORMANCE_DIPLOMAS_ID}')->not->toContain('TEACHING_DIPLOMAS_ID')
        ->and(guardSources()['resources/js/pages/ExamGuideGrades.vue'])->toContain('Your diploma doesn’t have to be in teaching.');
});

test('a musician’s recordings reach the page, and only ones from the real services', function () {
    $this->get('/success-stories')->assertInertia(fn ($page) => $page
        ->where('groups.1.musicians.0.name', 'Ian Tracey')
        ->where('groups.1.musicians.0.youtube_id', 'Efyp0nja5Zg')
        ->where('groups.1.musicians.0.spotify_url', 'https://open.spotify.com/album/4a6avGoQBY0FzBDQ9Yr7UP')
        ->where('groups.1.musicians.0.apple_url', 'https://music.apple.com/gb/album/691332219')
        ->where('groups.1.musicians.0.amazon_url', null));

    // Every name in the list matched somebody, and each says what you will hear.
    $heard = SuccessStory::whereNotNull('recording')->get();
    expect($heard)->toHaveCount(34)
        ->and($heard->filter(fn ($story) => ! $story->youtube_id && ! $story->spotify_url && ! $story->apple_url)->all())->toBe([]);
});

test('YouTube is offered last, and a service without a link has no button', function () {
    $process = new Symfony\Component\Process\Process(['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/musicServices.test.ts'], base_path());
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput());

    $popup = guardSources()['resources/js/components/ListenPopup.vue'];
    expect(strpos($popup, 'in links'))->toBeLessThan(strpos($popup, 'hasVideo"'));
});

test('every card is ready to show: once each, secure links, and wording that will stay true', function () {
    $musicians = SuccessStory::where('section', '!=', SuccessStory::TRINITY_STORIES)->get();

    expect($musicians->pluck('name')->duplicates()->all())->toBe([]);

    foreach ($musicians as $musician) {
        expect(SuccessStory::LETTERS)->toContain($musician->letters)
            ->and($musician->proof_url)->not->toBeEmpty()
            ->and($musician->detail)->not->toMatch('/\b(still|currently|now|today|recently)\b/i');

        // Paul's one exception: Ian Tracey's own site has no secure version.
        if ($musician->name !== 'Ian Tracey') {
            expect($musician->link)->toStartWith('https://');
        }
    }
});

test('the concert platform opens with a mix of instruments, not a row of organs and pianos', function () {
    $this->get('/success-stories')->assertInertia(fn ($page) => $page
        ->where('groups.1.musicians', fn ($musicians) => collect($musicians)->take(9)->countBy('subtitle')->max() <= 2
            && collect($musicians)->take(9)->pluck('name')->contains('Boyan Ivanov')));
});

test('a card’s icon is its own instrument, not the same one all the way down', function () {
    $process = new Symfony\Component\Process\Process(['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/instruments.test.ts'], base_path());
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput())
        ->and(guardSources()['resources/js/pages/SuccessStories.vue'])->toContain('instrumentIcon(musician.subtitle');
});
