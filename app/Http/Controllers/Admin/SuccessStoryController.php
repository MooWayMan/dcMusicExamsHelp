<?php

// app/Http/Controllers/Admin/SuccessStoryController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;
use App\Support\WebAddress;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Who is on the public Success Stories page, and what it says about them. */
class SuccessStoryController extends Controller
{
    /** The one-press buttons beside each card. */
    public const ACTIONS = ['up', 'down', 'hide', 'show', 'checked'];

    public function index(): Response
    {
        return Inertia::render('admin/SuccessStories/Index', [
            'sections' => collect(SuccessStory::SECTIONS)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'trinitySection' => SuccessStory::TRINITY_STORIES,
            'letters' => array_map(fn (string $letters) => ['value' => $letters, 'label' => $letters], SuccessStory::LETTERS),
            'today' => today()->toDateString(),
            'stories' => SuccessStory::query()->inOrder()->get()->map(fn (SuccessStory $story) => [
                ...$story->only(['id', 'section', 'name', 'letters', 'subtitle', 'detail', 'link', 'link_text', 'proof_url', 'recording', 'spotify_url', 'apple_url', 'amazon_url', 'is_hidden']),
                'youtube' => $story->youtube_id ? "https://youtu.be/{$story->youtube_id}" : null,
                'checked' => $story->checked_on->format('j M Y'),
                'checked_on' => $story->checked_on->toDateString(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $details = $this->details($request);
        $story = SuccessStory::create([...$details, 'position' => SuccessStory::nextPosition($details['section'])]);

        return back()->with('success', "{$story->name} has been added.");
    }

    public function update(Request $request, SuccessStory $successStory): RedirectResponse
    {
        $details = $this->details($request, $successStory);

        if ($details['section'] !== $successStory->section) {
            $details['position'] = SuccessStory::nextPosition($details['section']);
        }

        $successStory->update($details);

        return back()->with('success', "{$successStory->name} has been updated.");
    }

    public function act(SuccessStory $successStory, string $action): RedirectResponse
    {
        match ($action) {
            'up' => $successStory->move(-1),
            'down' => $successStory->move(1),
            'hide' => $successStory->update(['is_hidden' => true]),
            'show' => $successStory->update(['is_hidden' => false]),
            'checked' => $successStory->update(['checked_on' => today()]),
        };

        return back()->with('success', match ($action) {
            'up', 'down' => "{$successStory->name} has been moved.",
            'hide' => "{$successStory->name} is off the page.",
            'show' => "{$successStory->name} is on the page.",
            'checked' => "{$successStory->name} is marked as checked today.",
        });
    }

    public function destroy(SuccessStory $successStory): RedirectResponse
    {
        $successStory->delete();

        return back()->with('success', "{$successStory->name} has been deleted.");
    }

    private function details(Request $request, ?SuccessStory $story = null): array
    {
        $isMusician = $request->input('section') !== SuccessStory::TRINITY_STORIES;

        $request->merge([
            'link' => WebAddress::complete($request->input('link')),
            'proof_url' => WebAddress::complete($request->input('proof_url')),
        ]);

        $details = $request->validate([
            'section' => ['required', Rule::in(array_keys(SuccessStory::SECTIONS))],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('success_stories')->where('section', $request->input('section'))->ignore($story),
            ],
            'letters' => [Rule::requiredIf($isMusician), 'nullable', Rule::in(SuccessStory::LETTERS)],
            'subtitle' => ['required', 'string', 'max:100'],
            'detail' => ['required', 'string', 'max:400'],
            'link' => ['required', 'url:http,https', 'max:500'],
            'link_text' => ['nullable', 'string', 'max:60'],
            'proof_url' => [Rule::requiredIf($isMusician), 'nullable', 'url:http,https', 'max:500'],
            'youtube' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
                if (SuccessStory::youtubeId($value) === null) {
                    $fail('That doesn’t look like a YouTube video link.');
                }
            }],
            'recording' => ['nullable', 'string', 'max:150'],
            ...collect(SuccessStory::MUSIC_SERVICES)->map(fn (array $service) => [
                'nullable', 'url:https', 'max:300', function (string $attribute, mixed $value, Closure $fail) use ($service) {
                    if (! in_array(parse_url($value, PHP_URL_HOST), $service['hosts'], true)) {
                        $fail("That doesn’t look like a link from {$service['name']}.");
                    }
                },
            ])->all(),
            'is_hidden' => ['required', 'boolean'],
            'checked_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'name.unique' => 'They are already in this group.',
            'letters.required' => 'Choose their letters.',
            'subtitle.required' => $isMusician ? 'What do they play?' : 'Which exam did they take?',
            'link.url' => 'That doesn’t look like a web address.',
            'proof_url.url' => 'That doesn’t look like a web address.',
            'proof_url.required' => 'Paste the page where you saw their letters.',
            'checked_on.before_or_equal' => 'This can’t be in the future.',
        ]);

        $youtube = $details['youtube'] ?? null;
        unset($details['youtube']);

        return [
            ...$details,
            'letters' => $isMusician ? $details['letters'] : null,
            'proof_url' => $isMusician ? $details['proof_url'] : null,
            // A Trinity story's button always says "Read Joseph's story".
            'link_text' => $isMusician ? ($details['link_text'] ?? null) : null,
            'youtube_id' => $youtube ? SuccessStory::youtubeId($youtube) : null,
            // Only musicians have recordings to hear; a Trinity story has its video.
            ...($isMusician ? [] : array_fill_keys(['recording', ...array_keys(SuccessStory::MUSIC_SERVICES)], null)),
        ];
    }
}
