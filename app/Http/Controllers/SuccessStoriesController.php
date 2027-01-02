<?php

// app/Http/Controllers/SuccessStoriesController.php

namespace App\Http\Controllers;

use App\Models\SuccessStory;
use Inertia\Inertia;
use Inertia\Response;

/** The public Success Stories page. The list itself is kept in admin. */
class SuccessStoriesController extends Controller
{
    public function __invoke(): Response
    {
        $cards = SuccessStory::query()->where('is_hidden', false)->inOrder()->get();
        $musicians = $cards->where('section', '!=', SuccessStory::TRINITY_STORIES);

        return Inertia::render('SuccessStories', [
            'groups' => collect(SuccessStory::SECTIONS)
                ->except(SuccessStory::TRINITY_STORIES)
                ->map(fn (string $title, string $id) => [
                    'id' => $id,
                    'title' => $title,
                    'musicians' => $musicians->where('section', $id)->map($this->card(...))->values(),
                ])
                ->filter(fn (array $group) => $group['musicians']->isNotEmpty())
                ->values(),
            'stories' => $cards->where('section', SuccessStory::TRINITY_STORIES)->map($this->card(...))->values(),
            // The oldest check, so the page never claims more than is true.
            'checked' => $musicians->min('checked_on')?->format('F Y'),
        ]);
    }

    private function card(SuccessStory $story): array
    {
        return [
            ...$story->only(['name', 'letters', 'subtitle', 'link', 'link_text', 'youtube_id', 'recording', 'spotify_url', 'apple_url', 'amazon_url']),
            // The glass card draws its detail as HTML, so it is made safe here.
            'detail' => e($story->detail),
        ];
    }
}
