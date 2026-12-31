<?php

// app/Services/GroupEmails/EmailContent.php

namespace App\Services\GroupEmails;

use Illuminate\Validation\Rule;

/** What a group email can be made of: its blocks, its design, and the rules both are checked against. */
class EmailContent
{
    public const TYPES = ['heading', 'text', 'button', 'image', 'columns', 'divider', 'space'];

    public const TONES = ['white', 'soft', 'blue', 'dark'];

    public const DESIGN = [
        'header' => 'logo',
        'header_tone' => 'white',
        'button_colour' => 'accent-dark',
        'button_shape' => 'rounded',
        'font' => 'sans',
    ];

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'subject' => ['nullable', 'string', 'max:200'],
            'preview_text' => ['nullable', 'string', 'max:200'],
            'stream' => ['required', Rule::in(array_keys(Audience::STREAMS))],

            'audience' => ['required', 'array'],
            'audience.group' => ['required', Rule::in(array_keys(Audience::GROUPS))],
            'audience.role' => ['required', Rule::in(array_keys(Audience::ROLES))],
            'audience.list_id' => ['nullable', 'integer', 'exists:email_lists,id'],
            'audience.except_list_id' => ['nullable', 'integer', 'exists:email_lists,id'],
            'audience.skip_news' => ['sometimes', 'boolean'],

            'design' => ['required', 'array'],
            'design.header' => ['required', Rule::in(['logo', 'name', 'none'])],
            'design.header_tone' => ['required', Rule::in(self::TONES)],
            'design.button_colour' => ['required', Rule::in(['accent-dark', 'primary', 'success'])],
            'design.button_shape' => ['required', Rule::in(['rounded', 'square', 'pill'])],
            'design.font' => ['required', Rule::in(['sans', 'serif'])],

            'blocks' => ['present', 'array', 'max:60'],
            'blocks.*.id' => ['required', 'string', 'max:40'],
            'blocks.*.type' => ['required', Rule::in(self::TYPES)],
            'blocks.*.tone' => ['required', Rule::in(self::TONES)],
            'blocks.*.align' => ['required', Rule::in(['left', 'center'])],
            'blocks.*.size' => ['required', Rule::in(['small', 'medium', 'large'])],
            'blocks.*.text' => ['nullable', 'string', 'max:10000'],
            'blocks.*.url' => ['nullable', 'string', 'max:2000', 'regex:#^(https?://|mailto:|tel:)#i'],
            'blocks.*.image' => ['nullable', 'string', 'max:2000', 'regex:#^https?://#i'],
            'blocks.*.alt' => ['nullable', 'string', 'max:300'],
            'blocks.*.items' => ['nullable', 'array', 'max:3'],
            'blocks.*.items.*.image' => ['nullable', 'string', 'max:2000', 'regex:#^https?://#i'],
            'blocks.*.items.*.alt' => ['nullable', 'string', 'max:300'],
            'blocks.*.items.*.title' => ['nullable', 'string', 'max:200'],
            'blocks.*.items.*.text' => ['nullable', 'string', 'max:2000'],
            'blocks.*.items.*.label' => ['nullable', 'string', 'max:100'],
            'blocks.*.items.*.url' => ['nullable', 'string', 'max:2000', 'regex:#^(https?://|mailto:|tel:)#i'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'blocks.*.url.regex' => 'A link has to start with https://',
            'blocks.*.items.*.url.regex' => 'A link has to start with https://',
            'blocks.*.items.*.image.regex' => 'A picture address has to start with https://',
            'blocks.*.image.regex' => 'A picture address has to start with https://',
        ];
    }

    /**
     * What still has to be put right before this can be sent, in Paul's words.
     *
     * @return list<string>
     */
    public static function problems(string $subject, array $blocks): array
    {
        $problems = trim($subject) === '' ? ['It needs a subject.'] : [];

        $says = collect($blocks)->contains(fn ($b) => trim((string) ($b['text'] ?? '')) !== '' || $b['type'] === 'image' || $b['type'] === 'columns');

        if (! $says) {
            $problems[] = 'It has nothing in it yet.';
        }

        foreach ($blocks as $block) {
            if ($block['type'] === 'button' && (blank($block['text'] ?? null) || blank($block['url'] ?? null))) {
                $problems[] = 'A button needs both words and a link.';
            }

            if ($block['type'] === 'image' && blank($block['image'] ?? null)) {
                $problems[] = 'A picture block has no picture.';
            }

            foreach ($block['type'] === 'columns' ? ($block['items'] ?? []) : [] as $item) {
                if (filled($item['label'] ?? null) !== filled($item['url'] ?? null)) {
                    $problems[] = 'A link in a column needs both words and an address.';
                }
            }
        }

        return array_values(array_unique($problems));
    }
}
