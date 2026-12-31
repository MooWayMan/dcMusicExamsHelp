<?php

// app/Services/GroupEmails/EmailRenderer.php

namespace App\Services\GroupEmails;

use App\Models\GroupEmail;
use App\Models\Subscriber;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Turns a group email's blocks into the email itself. The preview in admin,
 * the test and the real send all come through here, so they can't differ.
 */
class EmailRenderer
{
    public const FIRST_NAME = '{first_name}';

    public function __construct(private EmailPreferences $preferences) {}

    public function subject(GroupEmail $email, ?Subscriber $to): string
    {
        return Str::squish($this->fill($email->subject, $to));
    }

    public function html(GroupEmail $email, ?Subscriber $to): string
    {
        return view('group-email.html', $this->data($email, $to))->render();
    }

    public function plainText(GroupEmail $email, ?Subscriber $to): string
    {
        $text = view('group-email.text', $this->data($email, $to))->render();

        return trim((string) preg_replace("/\n{3,}/", "\n\n", html_entity_decode($text, ENT_QUOTES | ENT_HTML5)))."\n";
    }

    /** @return array<string, mixed> */
    private function data(GroupEmail $email, ?Subscriber $to): array
    {
        $colours = config('group_emails.colours');
        $design = [...EmailContent::DESIGN, ...$email->design];

        return [
            'subject' => $this->subject($email, $to),
            'previewText' => $this->fill($email->preview_text, $to),
            'design' => $design,
            'colours' => $colours,
            'font' => $design['font'] === 'serif' ? "Georgia, 'Times New Roman', serif" : 'Arial, Helvetica, sans-serif',
            'radius' => ['rounded' => 10, 'square' => 0, 'pill' => 40][$design['button_shape']],
            'tones' => [
                'white' => ['bg' => $colours['surface'], 'text' => $colours['text'], 'soft' => $colours['text-soft'], 'link' => $colours['accent-dark'], 'line' => $colours['border']],
                'soft' => ['bg' => $colours['surface-soft'], 'text' => $colours['text'], 'soft' => $colours['text-soft'], 'link' => $colours['accent-dark'], 'line' => $colours['border']],
                'blue' => ['bg' => $colours['accent-dark'], 'text' => $colours['text-inverse'], 'soft' => $colours['text-inverse'], 'link' => $colours['text-inverse'], 'line' => $colours['text-inverse']],
                'dark' => ['bg' => $colours['primary'], 'text' => $colours['text-inverse'], 'soft' => $colours['text-inverse'], 'link' => $colours['text-inverse'], 'line' => $colours['text-soft']],
            ],
            'blocks' => collect($email->blocks)->map(fn (array $block, int $i) => [
                ...$block,
                // Where a band of colour starts and ends, so its words get even room above and below.
                'starts' => ($email->blocks[$i - 1]['tone'] ?? null) !== $block['tone'],
                'ends' => ($email->blocks[$i + 1]['tone'] ?? null) !== $block['tone'],
                'text' => $this->fill((string) ($block['text'] ?? ''), $to),
                'items' => collect($block['items'] ?? [])->map(fn (array $item) => [
                    ...$item,
                    'title' => $this->fill((string) ($item['title'] ?? ''), $to),
                    'text' => $this->fill((string) ($item['text'] ?? ''), $to),
                ])->all(),
            ])->all(),
            'why' => $email->stream === Audience::NEWS
                ? 'You’re getting this because you said yes to news from musicExams.help.'
                : 'You’re getting this because you have a musicExams.help account or are in the commission scheme.',
            'streamName' => Str::lower(Audience::STREAMS[$email->stream]),
            'unsubscribeUrl' => $to ? $this->preferences->pageUrl($to, $email->stream) : url('/'),
            'markdown' => fn (string $text, string $link) => $this->markdown($text, $link),
        ];
    }

    private function fill(string $text, ?Subscriber $to): string
    {
        $first = Str::of($to?->name ?? '')->squish()->before(' ')->toString();

        return str_replace(self::FIRST_NAME, $first !== '' ? $first : 'there', $text);
    }

    /** Bold, italics, lists and links. Anything else typed as HTML is shown as typed, never run. */
    private function markdown(string $text, string $link): HtmlString
    {
        $html = Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => "<br>\n"]]);

        return new HtmlString(str_replace(
            ['<p>', '<a ', '<ul>', '<ol>', '<li>'],
            [
                '<p style="margin:0 0 14px 0;">',
                '<a style="color:'.$link.';text-decoration:underline;" ',
                '<ul style="margin:0 0 14px 0;padding:0 0 0 22px;text-align:left;">',
                '<ol style="margin:0 0 14px 0;padding:0 0 0 22px;text-align:left;">',
                '<li style="margin:0 0 6px 0;">',
            ],
            $html,
        ));
    }
}
