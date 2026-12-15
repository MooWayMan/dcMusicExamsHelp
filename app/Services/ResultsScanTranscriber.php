<?php

// app/Services/ResultsScanTranscriber.php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns a handwritten Trinity "Examination Report" PDF into the candidates JSON
 * that /admin/results-scan already understands — the step Paul previously did by
 * hand in Cowork. It posts the PDF to the Anthropic (Claude) Messages API, which
 * reads each report and returns one record per candidate.
 *
 * This is deliberately the ONLY new trust boundary: the model transcribes, but
 * ResultsScanParser still runs the arithmetic checks and Paul still reviews and
 * commits from the editable grid. Nothing here writes to the database.
 *
 * The Results Scan page sends ONE PAGE per request (resources/js/lib/pdfPages.ts
 * splits the scan in the browser), and the reading runs after the upload has
 * been answered (App\Jobs\ReadResultsScanPage). A request held open for the
 * reading ran past Laravel Cloud's time limit and came back as a 504
 * (10 Dec 2026), even for one page.
 *
 * The answer comes back through a tool with a fixed shape (record_reports), so
 * it is always valid data. A free-text reply that only LOOKED like JSON was
 * thrown away whole when anything in it was off.
 *
 * The key lives in config/services.php ('anthropic.key'). Blank key => disabled
 * (staging/local/test run blank), so this never fires by accident off-prod.
 */
class ResultsScanTranscriber
{
    /** Max PDF size accepted for a single transcription run. */
    public const MAX_BYTES = 25 * 1024 * 1024;

    public const NOT_CONFIGURED = 'Scan transcription is not configured — add an Anthropic API key first.';

    private const TOOL = 'record_reports';

    public function enabled(): bool
    {
        return (string) config('services.anthropic.key') !== '';
    }

    /**
     * Transcribe every report in the PDF to candidate records.
     *
     * @return array<int, array<string, mixed>>
     */
    public function transcribe(string $pdfBytes): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException(self::NOT_CONFIGURED);
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => (string) config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])
                ->timeout(200)
                ->acceptJson()
                ->post(rtrim((string) config('services.anthropic.base_url'), '/').'/v1/messages', [
                    'model' => (string) config('services.anthropic.model'),
                    'max_tokens' => 8000,
                    'tools' => [self::toolDefinition()],
                    'tool_choice' => ['type' => 'tool', 'name' => self::TOOL],
                    'messages' => [[
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'document',
                                'source' => [
                                    'type' => 'base64',
                                    'media_type' => 'application/pdf',
                                    'data' => base64_encode($pdfBytes),
                                ],
                            ],
                            ['type' => 'text', 'text' => self::PROMPT],
                        ],
                    ]],
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('It took too long to read.');
        }

        if ($response->failed()) {
            $detail = (string) ($response->json('error.message') ?? $response->status());
            throw new RuntimeException("The transcription service returned an error ({$detail}).");
        }

        try {
            foreach ((array) $response->json('content') as $block) {
                if (($block['type'] ?? null) === 'tool_use' && ($block['name'] ?? null) === self::TOOL) {
                    $input = $block['input'] ?? null;
                    try {
                        return $this->checkShape($this->reportsIn($input));
                    } catch (RuntimeException $e) {
                        throw new RuntimeException($e->getMessage().' '.$this->describe($input).' '.$this->excerpt($input));
                    }
                }
            }

            return $this->decode(trim((string) $response->json('content.0.text')));
        } catch (RuntimeException $e) {
            throw new RuntimeException($e->getMessage().' '.$this->whyItStopped($response->json('stop_reason'), $response->json('usage.output_tokens')));
        }
    }

    /**
     * Every report in the tool's answer, wherever the reader put it.
     *
     * The reader does not always send the declared shape. On 10 Dec 2026 every
     * page came back with the work done (~600 tokens) but in a layout the app
     * did not expect, and four rounds of guessing one layout at a time each
     * produced blank "Unnamed candidate" cards. So instead of guessing again,
     * this walks the whole answer: JSON sent as text is opened up, keys are
     * read in any case ("candidateName", "Candidate Name"), and anything that
     * carries a candidate name or a list of marks is a report, at any depth.
     * Something with neither is not a report and is never turned into an
     * empty candidate.
     *
     * @return array<int, array<string, mixed>>
     */
    private function reportsIn(mixed $node, int $depth = 0): array
    {
        if ($depth > 6) {
            return [];
        }

        $node = self::opened($node);
        if (! is_array($node)) {
            return [];
        }

        if (! array_is_list($node)) {
            $report = self::snakeKeys($node);
            if (self::looksLikeReport($report)) {
                $report['sections'] = self::sectionsOf($report['sections'] ?? []);

                return [$report];
            }
        }

        $found = [];
        foreach ($node as $child) {
            array_push($found, ...$this->reportsIn($child, $depth + 1));
        }

        return $found;
    }

    /** JSON sent as text, opened; anything else as it came. */
    private static function opened(mixed $value): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);

                return $decoded ?? $value;
            }
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<string, mixed>
     */
    private static function snakeKeys(array $row): array
    {
        $out = [];
        foreach ($row as $key => $value) {
            $out[is_string($key) ? Str::snake(str_replace(['-', ' '], '_', trim($key))) : $key] = $value;
        }

        return $out;
    }

    /** @param  array<string, mixed>  $row */
    private static function looksLikeReport(array $row): bool
    {
        $name = $row['candidate_name'] ?? null;
        $sections = self::opened($row['sections'] ?? null);

        return (is_string($name) && trim($name) !== '')
            || (is_array($sections) && $sections !== []);
    }

    /** @return array<int, array<string, mixed>> */
    private static function sectionsOf(mixed $sections): array
    {
        $sections = self::opened($sections);
        if (! is_array($sections)) {
            return [];
        }

        $rows = [];
        foreach (array_values($sections) as $section) {
            $section = self::opened($section);
            if (is_array($section)) {
                $rows[] = self::snakeKeys($section);
            }
        }

        return $rows;
    }

    /** The start of the tool's answer, word for word, for the on-screen message. */
    private function excerpt(mixed $input): string
    {
        $raw = is_string($input) ? $input : (string) json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return '(It began: '.Str::limit($raw, 300).')';
    }

    /** What the tool's answer looked like, for the on-screen message. */
    private function describe(mixed $input): string
    {
        if (! is_array($input)) {
            return '(Answer was '.get_debug_type($input).'.)';
        }

        $keys = array_slice(array_keys($input), 0, 6);
        $reports = $input['reports'] ?? null;

        return '(Answer had: '.($keys === [] ? 'nothing' : implode(', ', $keys))
            .($reports !== null ? '; reports was '.get_debug_type($reports) : '').'.)';
    }

    /**
     * Why the reader stopped, said on screen, so a page that keeps failing can
     * be diagnosed from the page itself rather than guessed at. Pages 1 and 3
     * of the 3 Dec Learn Music scan failed three different ways on 10 Dec
     * 2026 (timeout, garbled, empty); this tells us which.
     */
    private function whyItStopped(mixed $stopReason, mixed $outputTokens): string
    {
        $written = is_numeric($outputTokens) ? (int) $outputTokens : null;

        if ($stopReason === 'max_tokens') {
            return "(The reader ran on past its limit of {$written} tokens and was cut off.)";
        }

        $reason = is_string($stopReason) && $stopReason !== '' ? $stopReason : 'unknown';

        return $written === null
            ? "(Reader stopped: {$reason}.)"
            : "(Reader stopped: {$reason}, after {$written} tokens.)";
    }

    /** @return array<string, mixed> */
    private static function toolDefinition(): array
    {
        $text = ['type' => 'string'];
        $whole = ['type' => ['integer', 'null']];

        return [
            'name' => self::TOOL,
            'description' => 'Record every Trinity Examination Report in the document, one entry per candidate.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'reports' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'subject' => $text,
                                'grade' => $text,
                                'candidate_name' => $text,
                                'candidate_id' => $text,
                                'order_number' => $text,
                                'exam_date' => $text,
                                'examiner_number' => $text,
                                'examiner_total' => $whole,
                                'general_comments' => $text,
                                'sections' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'label' => $text,
                                            'mark' => $whole,
                                            'max' => ['type' => 'integer'],
                                            'comment' => $text,
                                        ],
                                        'required' => ['label', 'mark', 'max', 'comment'],
                                    ],
                                ],
                            ],
                            'required' => ['subject', 'grade', 'candidate_name', 'candidate_id', 'order_number', 'exam_date', 'examiner_number', 'examiner_total', 'general_comments', 'sections'],
                        ],
                    ],
                ],
                'required' => ['reports'],
            ],
        ];
    }

    /**
     * Pull the JSON array out of the model's reply, tolerating a stray code
     * fence or lead-in line, and shape-check it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function decode(string $text): array
    {
        // Strip ```json fences if present, then grab the outermost [...] block.
        $text = preg_replace('/^```(?:json)?|```$/m', '', $text) ?? $text;
        if (preg_match('/\[.*\]/s', $text, $m)) {
            $text = $m[0];
        }

        try {
            $rows = json_decode(trim($text), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException("Couldn't read the transcription result — please try again or fall back to the JSON upload.");
        }

        return $this->checkShape($this->reportsIn($rows));
    }

    /** @return array<int, array<string, mixed>> */
    private function checkShape(mixed $rows): array
    {
        if (! is_array($rows) || $rows === [] || ! array_is_list($rows)) {
            throw new RuntimeException('No report was found in the reader\'s answer — check the page is a Trinity exam report.');
        }

        return $rows;
    }

    /**
     * The transcription instruction. Mirrors the identity block + section layout
     * of a Trinity Examination Report and the exact keys ResultsScanParser reads.
     */
    private const PROMPT = <<<'TXT'
        You are transcribing handwritten Trinity College London "Examination Report" forms into JSON.
        The PDF may contain several reports (one per candidate). Return ONE JSON object per report.

        On each form the identity block is machine-printed (subject + grade, candidate name, Candidate ID,
        Centre, and an Order number at the foot). Every MARK is handwritten: each piece and each test/
        section has an awarded mark and a printed maximum (e.g. 22 for pieces, 14/10 for tests), and there
        is a handwritten overall Total out of 100.

        Record the reports with the record_reports tool, one entry per report, each shaped like this:
        {
          "subject": "<instrument only, e.g. 'Acoustic Guitar', 'Piano', 'Rock & Pop Vocals'>",
          "grade": "<e.g. 'Grade 7', 'Initial'>",
          "candidate_name": "<printed candidate name>",
          "candidate_id": "<printed Candidate ID digits>",
          "order_number": "<printed Order number, e.g. '1-16044465878'>",
          "exam_date": "<ISO yyyy-mm-dd if legible, else ''>",
          "examiner_number": "<printed examiner number>",
          "examiner_total": <the handwritten overall total out of 100, as an integer, or null if unreadable>,
          "general_comments": "<any 'General comments' text, else ''>",
          "sections": [
            { "label": "<piece title as written, 'Technical Work', or 'Test 1 (<ticked option>)' / 'Test 2 (<ticked option>)'>",
              "mark": <awarded mark as integer, or null if unreadable>,
              "max": <printed section maximum as integer> },
            ...one object per scored row on the form (all pieces AND all technical/supporting tests)...
          ]
        }

        Rules:
        - Include EVERY scored row so the section marks sum to the overall total. Do not include unscored
          rows (own composition prompts, marking-scheme text).
        - Add a "comment" field to each section with the examiner's handwritten remarks for that row if
          you can read them; if unsure, use "". Transcribe comments as best you can but NEVER invent marks.
        - Test 1 and Test 2 each print four options with a box: Sight Reading, Aural, Improvisation,
          Musical Knowledge. The examiner TICKS the one the candidate took. Label the row with the TICKED
          option, e.g. "Test 1 (Musical Knowledge)", "Test 2 (Aural)". Never assume Sight Reading; if no
          tick is visible, label it "Test 1" or "Test 2" alone.
        - Numbers must be integers or null. Do not guess a mark you cannot read — use null and it will be
          flagged for a human.
        - The overall total is the HANDWRITTEN number in the "Total:" box, written ABOVE the printed "100".
          The printed 100 is the maximum, never the total. If no handwritten total is visible, use null.
        - CHECK YOUR OWN ADDING UP before you record a report: the section marks must add up to the
          handwritten total. If they do not, look at both again — a mark above its printed maximum (e.g. 17
          on a row out of 14) is a misread. If they still disagree after a second look, record what is
          written; the examiner may have added up wrong, and that is for a human to see.
        - Copy printed numbers (Candidate ID, Order number, examiner number) digit for digit. If any digit is
          cut off at the edge of the scan or cannot be read, use "" for that field — never fill in a digit.
        TXT;
}
