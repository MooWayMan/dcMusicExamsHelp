<?php

// tests/Feature/Admin/ResultsScanTranscribeTest.php
//
// The PDF → candidates transcription step on /admin/results-scan: an admin
// uploads one page of a Trinity report PDF and gets a ticket straight back;
// the app reads the page with the Anthropic vision API after that reply has
// gone, and the page collects the records from the ticket. They flow into the
// same checker grid the JSON upload uses. The external call is faked — we
// assert our request shape and response handling, never a real API hit.

use App\Jobs\ReadResultsScanPage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/** The model's answer through the record_reports tool, as the API sends it. */
function fakeClaudeReply(array $candidates): array
{
    return [
        'content' => [
            ['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'record_reports', 'input' => ['reports' => $candidates]],
        ],
    ];
}

/** Upload a page, then collect what the ticket says once the reading has run. */
function readScanPage(Tests\TestCase $test, $user, $pdf): Illuminate\Testing\TestResponse
{
    $token = $test->actingAs($user)
        ->post('/admin/results-scan/transcribe', ['file' => $pdf])
        ->assertStatus(202)
        ->json('token');

    return $test->actingAs($user)->getJson("/admin/results-scan/transcribe/{$token}");
}

function sampleScanRecords(): array
{
    return [[
        'subject' => 'Acoustic Guitar',
        'grade' => 'Grade 7',
        'candidate_name' => 'Dylan Freeman',
        'candidate_id' => '1273425',
        'order_number' => '1-16044465878',
        'exam_date' => '2026-07-10',
        'examiner_number' => '3300',
        'examiner_total' => 65,
        'general_comments' => '',
        'sections' => [
            ['label' => 'Graham: Anji', 'mark' => 19, 'max' => 22, 'comment' => ''],
            ['label' => 'Technical Work', 'mark' => 9, 'max' => 14, 'comment' => ''],
            ['label' => 'Sight Reading', 'mark' => 2, 'max' => 10, 'comment' => ''],
            ['label' => 'Aural', 'mark' => 35, 'max' => 10, 'comment' => ''],
        ],
    ]];
}

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    config(['services.anthropic.key' => 'test-key', 'services.anthropic.model' => 'claude-test']);
});

test('an admin can transcribe a report page into candidate records', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(fakeClaudeReply(sampleScanRecords()), 200),
    ]);

    $pdf = UploadedFile::fake()->create('RayLangley.pdf', 200, 'application/pdf');

    readScanPage($this, $this->admin, $pdf)
        ->assertOk()
        ->assertJsonPath('status', 'done')
        ->assertJsonPath('count', 1)
        ->assertJsonPath('candidates.0.candidate_name', 'Dylan Freeman')
        ->assertJsonPath('candidates.0.order_number', '1-16044465878');

    // The PDF went as a base64 document block, and the answer was asked for
    // through the record_reports tool so it always comes back as valid data.
    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/v1/messages')
            && $request['messages'][0]['content'][0]['type'] === 'document'
            && $request['messages'][0]['content'][0]['source']['media_type'] === 'application/pdf'
            && $request['tool_choice'] === ['type' => 'tool', 'name' => 'record_reports']
            && $request['tools'][0]['name'] === 'record_reports'
            && $request->hasHeader('x-api-key', 'test-key');
    });
});

test('the upload answers with a ticket and leaves the reading until after the reply', function () {
    Bus::fake();

    $pdf = UploadedFile::fake()->create('report.pdf', 100, 'application/pdf');

    $this->actingAs($this->admin)
        ->post('/admin/results-scan/transcribe', ['file' => $pdf])
        ->assertStatus(202)
        ->assertJsonStructure(['token']);

    Bus::assertDispatchedAfterResponse(ReadResultsScanPage::class);
});

test('until the page has been read the ticket says reading', function () {
    Bus::fake();

    $token = $this->actingAs($this->admin)
        ->post('/admin/results-scan/transcribe', ['file' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf')])
        ->json('token');

    $this->actingAs($this->admin)
        ->getJson("/admin/results-scan/transcribe/{$token}")
        ->assertOk()
        ->assertExactJson(['status' => 'reading']);
});

test('the reading never needs a queue worker', function () {
    expect(is_subclass_of(ReadResultsScanPage::class, \Illuminate\Contracts\Queue\ShouldQueue::class))->toBeFalse();
});

test('the instructions ask for the ticked test, never Sight Reading by default', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(fakeClaudeReply(sampleScanRecords()), 200),
    ]);

    readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))->assertOk();

    Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'][1]['text'], 'Test 1 (Musical Knowledge)')
        && str_contains($request['messages'][0]['content'][1]['text'], 'Never assume Sight Reading'));
});

test('the instructions say the total is handwritten, to check the adding up, and never to fill in a cut-off digit', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(fakeClaudeReply(sampleScanRecords()), 200),
    ]);

    readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'));

    Http::assertSent(function ($request) {
        $prompt = collect($request['messages'][0]['content'])->firstWhere('type', 'text')['text'];

        return str_contains($prompt, 'The printed 100 is the maximum, never the total')
            && str_contains($prompt, 'CHECK YOUR OWN ADDING UP')
            && str_contains($prompt, 'never fill in a digit');
    });
});

test('the transcribed records feed the existing checker (preview) unchanged', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(fakeClaudeReply(sampleScanRecords()), 200),
    ]);

    $rows = readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->json('candidates');

    // The Aural mark (35) exceeds its max of 10, so the checker must flag it —
    // proving the transcription output is the same shape preview() consumes.
    $preview = $this->actingAs($this->admin)
        ->postJson('/admin/results-scan/preview', ['candidates' => $rows])
        ->assertOk();

    expect($preview->json('candidates.0.flags'))->not->toBeEmpty();
});

test('a plain-text reply holding the JSON is still read', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => json_encode(sampleScanRecords())]]], 200),
    ]);

    readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'done')
        ->assertJsonPath('candidates.0.candidate_name', 'Dylan Freeman');
});

test('a blank API key disables transcription with a friendly message', function () {
    config(['services.anthropic.key' => '']);
    Http::fake();

    $pdf = UploadedFile::fake()->create('report.pdf', 100, 'application/pdf');

    $this->actingAs($this->admin)
        ->post('/admin/results-scan/transcribe', ['file' => $pdf])
        ->assertStatus(422)
        ->assertJsonPath('error', 'Scan transcription is not configured — add an Anthropic API key first.');

    Http::assertNothingSent();
});

test('a garbled model reply ends as a failed reading with a reason, not a crash', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'sorry, no idea']]], 200),
    ]);

    readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertOk()
        ->assertJsonPath('status', 'failed')
        ->assertJsonStructure(['error']);
});

test('reports sent as JSON text, or as one report on its own, are still read', function (callable $input) {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'record_reports', 'input' => $input(sampleScanRecords())]],
            'stop_reason' => 'tool_use',
        ], 200),
    ]);

    readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'done')
        ->assertJsonPath('candidates.0.candidate_name', 'Dylan Freeman');
})->with([
    'list as JSON text' => [fn (array $r) => ['reports' => json_encode($r)]],
    'one report, not in a list' => [fn (array $r) => ['reports' => $r[0]]],
    'the report itself' => [fn (array $r) => $r[0]],
    'the list itself' => [fn (array $r) => $r],
    'each report as JSON text inside the list' => [fn (array $r) => ['reports' => array_map(fn ($x) => json_encode($x), $r)]],
    'each report wrapped one level deeper' => [fn (array $r) => ['reports' => array_map(fn ($x) => ['report' => $x], $r)]],
    'keys written in camel case' => [fn (array $r) => ['reports' => [[
        'candidateName' => $r[0]['candidate_name'],
        'orderNumber' => $r[0]['order_number'],
        'examinerTotal' => $r[0]['examiner_total'],
        'sections' => $r[0]['sections'],
    ]]]],
    'the marks list sent as JSON text' => [fn (array $r) => ['reports' => [array_merge($r[0], ['sections' => json_encode($r[0]['sections'])])]]],
]);

test('a report read in an unexpected layout keeps its marks and order', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'record_reports', 'input' => [
                'reports' => [json_encode(['report' => sampleScanRecords()[0]])],
            ]]],
            'stop_reason' => 'tool_use',
        ], 200),
    ]);

    $reading = readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'done')
        ->assertJsonPath('count', 1);

    expect($reading->json('candidates.0.order_number'))->toBe('1-16044465878')
        ->and($reading->json('candidates.0.sections'))->toHaveCount(4)
        ->and($reading->json('candidates.0.sections.0.mark'))->toBe(19);
});

test('rows with no name and no marks are never turned into candidates', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'record_reports', 'input' => [
                'reports' => [['name' => 'Holly May Barry', 'marks' => [19, 20]], []],
            ]]],
            'stop_reason' => 'tool_use',
            'usage' => ['output_tokens' => 600],
        ], 200),
    ]);

    $error = readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'failed')
        ->json('error');

    expect($error)->toContain('No report was found')
        ->and($error)->toContain('It began: {"reports":[{"name":"Holly May Barry"');
});

test('an answer that still cannot be read names what it held', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'record_reports', 'input' => ['candidates' => 'nope']]],
            'stop_reason' => 'tool_use',
            'usage' => ['output_tokens' => 600],
        ], 200),
    ]);

    $error = readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'failed')
        ->json('error');

    expect($error)->toContain('Answer had: candidates')
        ->and($error)->toContain('Reader stopped: tool_use, after 600 tokens');
});

test('a reading cut off at its length limit says so on screen', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'record_reports', 'input' => []]],
            'stop_reason' => 'max_tokens',
            'usage' => ['output_tokens' => 8000],
        ], 200),
    ]);

    $error = readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'failed')
        ->json('error');

    expect($error)->toContain('ran on past its limit of 8000 tokens');
});

test('a reading the API never answers says it took too long', function () {
    Http::fake(['api.anthropic.com/*' => Http::failedConnection('Operation timed out')]);

    readScanPage($this, $this->admin, UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'))
        ->assertJsonPath('status', 'failed')
        ->assertJsonPath('error', 'It took too long to read.');
});

test('an unknown or expired ticket says to drop the PDF again', function () {
    $this->actingAs($this->admin)
        ->getJson('/admin/results-scan/transcribe/'.Str::uuid())
        ->assertNotFound()
        ->assertJsonPath('error', 'This reading has run out. Drop the PDF again.');
});

test('a non-PDF upload is rejected by validation', function () {
    $txt = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');

    $this->actingAs($this->admin)
        ->post('/admin/results-scan/transcribe', ['file' => $txt])
        ->assertStatus(302); // redirected back with validation errors
});

test('guests cannot reach the transcribe endpoints', function () {
    $pdf = UploadedFile::fake()->create('report.pdf', 100, 'application/pdf');

    $this->post('/admin/results-scan/transcribe', ['file' => $pdf])
        ->assertRedirect('/login');
    $this->get('/admin/results-scan/transcribe/'.Str::uuid())
        ->assertRedirect('/login');
});

test('the index exposes whether transcription is enabled', function () {
    config(['services.anthropic.key' => 'test-key']);

    $this->actingAs($this->admin)
        ->get('/admin/results-scan')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('transcribeEnabled', true));
});
