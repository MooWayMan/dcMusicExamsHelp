<?php

// app/Models/SuccessStory.php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One card on the public Success Stories page: a professional musician who
 * holds a Trinity diploma, or one of Trinity's own candidate stories. They are
 * real people, so `proof_url` says where the letters were seen in public and
 * `checked_on` when somebody last looked. The proof address is never public.
 */
class SuccessStory extends Model
{
    public const TRINITY_STORIES = 'trinity-stories';

    /** Shown on the page in this order. */
    public const SECTIONS = [
        'orchestras' => 'In the orchestra',
        'soloists' => 'On the concert platform',
        'rock-pop-jazz' => 'Rock, pop and jazz',
        'military-bands' => 'Military bands',
        'teachers-composers' => 'Teaching and composing',
        self::TRINITY_STORIES => 'Stories from candidates and teachers',
    ];

    public const LETTERS = ['ATCL', 'LTCL', 'FTCL', 'LTCL FTCL', 'ATCL LTCL', 'ATCL FTCL', 'ATCL LTCL FTCL'];

    /** Where else a musician can be heard, and the only addresses each box takes. */
    public const MUSIC_SERVICES = [
        'spotify_url' => ['name' => 'Spotify', 'hosts' => ['open.spotify.com']],
        'apple_url' => ['name' => 'Apple Music', 'hosts' => ['music.apple.com', 'classical.music.apple.com']],
        'amazon_url' => ['name' => 'Amazon Music', 'hosts' => ['music.amazon.co.uk', 'music.amazon.com']],
    ];

    protected $fillable = [
        'section', 'name', 'letters', 'subtitle', 'detail', 'link', 'link_text',
        'proof_url', 'youtube_id', 'recording', 'spotify_url', 'apple_url', 'amazon_url', 'position', 'is_hidden', 'checked_on',
    ];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'position' => 'integer', 'checked_on' => 'date'];
    }

    public function scopeInOrder(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public static function nextPosition(string $section): int
    {
        return (int) self::where('section', $section)->max('position') + 1;
    }

    /** Swaps places with the card before (-1) or after (1) it in its section. */
    public function move(int $step): void
    {
        $cards = self::where('section', $this->section)->inOrder()->get()->values();
        $from = $cards->search(fn (self $card) => $card->is($this));
        $to = $from + $step;

        if (! $cards->has($to)) {
            return;
        }

        $order = $cards->all();
        [$order[$from], $order[$to]] = [$order[$to], $order[$from]];

        foreach ($order as $index => $card) {
            $card->update(['position' => $index + 1]);
        }
    }

    /** The video's id from any YouTube link, or null if it isn't one. */
    public static function youtubeId(string $link): ?string
    {
        $pattern = '~^(?:https?://)?(?:www\.|m\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})(?:[?&#/].*)?$~';

        return preg_match($pattern, trim($link), $match) === 1 ? $match[1] : null;
    }
}
