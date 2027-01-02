<?php

// tests/Feature/Admin/SuccessStoriesAdminTest.php

use App\Models\SuccessStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

uses(RefreshDatabase::class);

function musicianDetails(array $details = []): array
{
    return [...[
        'section' => 'soloists',
        'name' => 'Test Player',
        'letters' => 'FTCL',
        'subtitle' => 'Piano',
        'detail' => 'Has played with many orchestras.',
        'link' => 'https://example.com',
        'link_text' => 'Visit her website',
        'proof_url' => 'https://example.com/biography',
        'youtube' => '',
        'is_hidden' => false,
        'checked_on' => today()->toDateString(),
    ], ...$details];
}

function successStoriesAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('only an admin can see or change the success stories', function () {
    $id = SuccessStory::where('name', 'Ian Tracey')->sole()->id;
    $everyWay = [['get', ''], ['post', ''], ['put', "/{$id}"], ['patch', "/{$id}/hide"], ['delete', "/{$id}"]];

    foreach ($everyWay as [$verb, $path]) {
        $this->{$verb}("/admin/success-stories{$path}")->assertRedirect('/login');
    }

    $this->actingAs(User::factory()->create(['role' => 'teacher']));

    foreach ($everyWay as [$verb, $path]) {
        $this->{$verb}("/admin/success-stories{$path}")->assertForbidden();
    }

    expect(SuccessStory::find($id)->is_hidden)->toBeFalse();
});

test('the admin page shows everyone, with their proof', function () {
    $this->actingAs(successStoriesAdmin())->get('/admin/success-stories')->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/SuccessStories/Index')
        ->has('stories', 74)
        ->has('sections', 6)
        ->where('stories', fn ($stories) => collect($stories)->firstWhere('name', 'Ian Tracey')['proof_url'] === 'https://www.liturgicalmusicians.org/patron.html'
            && collect($stories)->firstWhere('name', 'Joseph')['youtube'] === 'https://youtu.be/fUZKNIWwl64'));
});

test('someone added goes to the end of their group on the public page', function () {
    $this->actingAs(successStoriesAdmin())->post('/admin/success-stories', musicianDetails())->assertSessionHasNoErrors();

    $this->get('/success-stories')->assertInertia(fn ($page) => $page
        ->where('groups.1.musicians', fn ($musicians) => collect($musicians)->last()['name'] === 'Test Player'));
});

test('someone can be changed, moved to another group, and deleted', function () {
    $this->actingAs(successStoriesAdmin());
    $ian = SuccessStory::where('name', 'Ian Tracey')->sole();

    $this->put("/admin/success-stories/{$ian->id}", musicianDetails(['name' => 'Ian Tracey', 'section' => 'orchestras', 'detail' => 'New words.']))
        ->assertSessionHasNoErrors();
    expect($ian->refresh()->detail)->toBe('New words.')
        ->and(SuccessStory::where('section', 'orchestras')->inOrder()->get()->last()->is($ian))->toBeTrue();

    $this->delete("/admin/success-stories/{$ian->id}");
    expect(SuccessStory::find($ian->id))->toBeNull();
});

test('the one-press buttons move, hide, show and mark as checked', function () {
    $this->actingAs(successStoriesAdmin());
    // Just the two of them, so the top and the bottom of the group are both tried.
    SuccessStory::where('section', 'military-bands')->whereNotIn('name', ['Rachel Smith', 'Andy Lightfoot'])->delete();
    $names = fn () => SuccessStory::where('section', 'military-bands')->inOrder()->pluck('name')->all();
    $andy = SuccessStory::where('name', 'Andy Lightfoot')->sole();
    $press = fn (string $action) => $this->patch("/admin/success-stories/{$andy->id}/{$action}")->assertSessionHasNoErrors();

    expect($names())->toBe(['Rachel Smith', 'Andy Lightfoot']);
    $press('down');
    expect($names())->toBe(['Rachel Smith', 'Andy Lightfoot']);
    $press('up');
    expect($names())->toBe(['Andy Lightfoot', 'Rachel Smith']);
    $press('up');
    expect($names())->toBe(['Andy Lightfoot', 'Rachel Smith']);

    $press('hide');
    expect($andy->refresh()->is_hidden)->toBeTrue();
    $press('show');
    expect($andy->refresh()->is_hidden)->toBeFalse();

    $andy->update(['checked_on' => '2026-01-01']);
    $press('checked');
    expect($andy->refresh()->checked_on->isToday())->toBeTrue();

    $this->patch("/admin/success-stories/{$andy->id}/explode")->assertNotFound();
});

test('a musician needs letters and proof, and nobody is listed twice', function () {
    $this->actingAs(successStoriesAdmin());

    $this->post('/admin/success-stories', musicianDetails(['letters' => '', 'proof_url' => '', 'link' => 'javascript:alert(1)', 'checked_on' => today()->addDay()->toDateString()]))
        ->assertSessionHasErrors(['letters', 'proof_url', 'link', 'checked_on']);
    $this->post('/admin/success-stories', musicianDetails(['letters' => 'PhD']))->assertSessionHasErrors('letters');
    $this->post('/admin/success-stories', musicianDetails(['name' => 'Ian Tracey']))->assertSessionHasErrors('name');
});

test('a website with no https can still be saved, as Ian’s has none', function () {
    $this->actingAs(successStoriesAdmin())
        ->post('/admin/success-stories', musicianDetails(['link' => 'http://example.com']))
        ->assertSessionHasNoErrors();
});

test('an address typed without http is finished off with whichever one works', function () {
    Http::fake(fn (HttpRequest $request) => match (true) {
        str_starts_with($request->url(), 'https://modern.example') => Http::response('', 403),
        str_starts_with($request->url(), 'http://old.example') => Http::response('ok'),
        default => throw new ConnectionException('No answer'),
    });
    $this->actingAs(successStoriesAdmin());

    $this->post('/admin/success-stories', musicianDetails(['link' => 'old.example', 'proof_url' => 'modern.example/biography?page=2']))
        ->assertSessionHasNoErrors();

    $player = SuccessStory::where('name', 'Test Player')->sole();
    expect($player->link)->toBe('http://old.example')
        ->and($player->proof_url)->toBe('https://modern.example/biography?page=2');

    $this->put("/admin/success-stories/{$player->id}", musicianDetails(['link' => 'asleep.example']))->assertSessionHasNoErrors();
    expect($player->refresh()->link)->toBe('https://asleep.example');
});

test('an address typed in full is left alone, and nonsense is refused', function () {
    Http::fake();
    $this->actingAs(successStoriesAdmin());

    $this->post('/admin/success-stories', musicianDetails(['link' => 'http://iantracey.com']))->assertSessionHasNoErrors();
    $this->post('/admin/success-stories', musicianDetails(['name' => 'Other', 'link' => 'not a website']))->assertSessionHasErrors('link');

    Http::assertNothingSent();
    expect(SuccessStory::where('name', 'Test Player')->sole()->link)->toBe('http://iantracey.com');
});

test('a Trinity story needs no letters or proof, and keeps the video from any YouTube link', function () {
    $this->actingAs(successStoriesAdmin());
    $story = ['section' => 'trinity-stories', 'name' => 'Sam', 'letters' => '', 'proof_url' => ''];

    $this->post('/admin/success-stories', musicianDetails([...$story, 'youtube' => 'https://example.com/video']))->assertSessionHasErrors('youtube');
    $this->post('/admin/success-stories', musicianDetails([...$story, 'youtube' => 'https://www.youtube.com/watch?v=QkhtQZXwSRg&t=5s']))->assertSessionHasNoErrors();

    $sam = SuccessStory::where('name', 'Sam')->sole();
    expect($sam->youtube_id)->toBe('QkhtQZXwSRg')->and($sam->link_text)->toBeNull();
});

test('a musician’s recordings are saved, and a link in the wrong box is refused', function () {
    $this->actingAs(successStoriesAdmin());
    $spotify = 'https://open.spotify.com/album/4a6avGoQBY0FzBDQ9Yr7UP';

    $this->post('/admin/success-stories', musicianDetails(['apple_url' => $spotify, 'amazon_url' => 'https://open.spotify.com.evil.example/x', 'spotify_url' => 'javascript:alert(1)']))
        ->assertSessionHasErrors(['apple_url', 'amazon_url', 'spotify_url']);
    $this->post('/admin/success-stories', musicianDetails(['spotify_url' => $spotify, 'youtube' => 'https://youtu.be/fUZKNIWwl64', 'recording' => 'Piano music']))
        ->assertSessionHasNoErrors();

    expect(SuccessStory::where('name', 'Test Player')->sole()->only(['spotify_url', 'youtube_id', 'recording', 'apple_url']))
        ->toBe(['spotify_url' => $spotify, 'youtube_id' => 'fUZKNIWwl64', 'recording' => 'Piano music', 'apple_url' => null]);
});

test('YouTube links are read whichever way they are copied', function (string $link, ?string $id) {
    expect(SuccessStory::youtubeId($link))->toBe($id);
})->with([
    ['https://youtu.be/fUZKNIWwl64', 'fUZKNIWwl64'],
    ['https://youtu.be/fUZKNIWwl64?si=abc', 'fUZKNIWwl64'],
    ['https://www.youtube.com/watch?v=fUZKNIWwl64', 'fUZKNIWwl64'],
    ['https://m.youtube.com/watch?app=desktop&v=fUZKNIWwl64', 'fUZKNIWwl64'],
    ['https://www.youtube.com/embed/fUZKNIWwl64', 'fUZKNIWwl64'],
    ['https://www.youtube.com/shorts/fUZKNIWwl64', 'fUZKNIWwl64'],
    ['https://www.youtube.com/@TrinityVideoChannel', null],
    ['https://evil.example/youtu.be/fUZKNIWwl64', null],
]);

// The form's warnings and helps are worked out in the browser; this runs that code for real.
test('the form points out dated wording and offers button wordings', function () {
    $process = new Process(['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/storyWarnings.test.ts', 'tests/js/storyForm.test.ts'], base_path());
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput());
});
