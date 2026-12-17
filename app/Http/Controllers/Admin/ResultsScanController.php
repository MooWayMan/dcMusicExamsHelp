<?php

// app/Http/Controllers/Admin/ResultsScanController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ReadResultsScanPage;
use App\Models\ExamEntry;
use App\Services\EntryStudents;
use App\Models\ImportRun;
use App\Models\Instrument;
use App\Models\Order;
use App\Services\ResultsScanParser;
use App\Services\ResultsScanReadings;
use App\Services\ResultsScanTranscriber;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * /admin/results-scan — the F2F exam-report checker + importer.
 *
 * Paul's face-to-face results come as handwritten "Examination Report" scans.
 * A vision pass in Cowork transcribes each form to a small JSON (identity block
 * + section marks + the examiner's total); this screen then runs the checks he
 * used to do with a calculator, shows an editable grid, and — once he's happy —
 * fills the verified score/result/exam date onto the matching exam entries.
 *
 * preview() is read-only: it runs the checks and reports, per candidate,
 * whether the order and entry already exist so the grid can show what an import
 * would do. commit() is the only method that writes, and it is deliberately
 * non-destructive — it never overwrites a score/result an entry already has.
 */
class ResultsScanController extends Controller
{
    public function __construct(private ResultsScanParser $parser = new ResultsScanParser()) {}

    public function index(): InertiaResponse
    {
        return Inertia::render('admin/ResultsScan/Index', [
            'transcribeEnabled' => (new ResultsScanTranscriber())->enabled(),
        ]);
    }

    /**
     * Start reading one page of a handwritten Trinity report PDF. Answers at
     * once with a ticket; the reading runs after this reply has gone
     * (ReadResultsScanPage), because waiting for it ran past Laravel Cloud's
     * time limit (504). The page collects the result from reading().
     * Writes nothing to exam entries.
     */
    public function transcribe(Request $request, ResultsScanTranscriber $transcriber, ResultsScanReadings $readings): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.(ResultsScanTranscriber::MAX_BYTES / 1024)],
        ]);

        if (! $transcriber->enabled()) {
            return response()->json(['error' => ResultsScanTranscriber::NOT_CONFIGURED], 422);
        }

        $token = $readings->start();
        ReadResultsScanPage::dispatchAfterResponse($token, (string) file_get_contents($request->file('file')->getRealPath()));

        return response()->json(['token' => $token], 202);
    }

    /**
     * Where a page being read has got to: reading, done (with the candidate
     * records, the same shape the JSON upload gives) or failed (with why).
     */
    public function reading(string $token, ResultsScanReadings $readings): JsonResponse
    {
        $reading = $readings->find($token);

        if ($reading === null) {
            return response()->json(['error' => 'This reading has run out. Drop the PDF again.'], 404);
        }

        return response()->json($reading);
    }

    /**
     * Run the checks on the transcribed candidates and report their match
     * status against existing orders/entries. Nothing is written.
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'candidates' => 'required|array|min:1',
            'candidates.*' => 'array',
        ]);

        $checked = $this->parser->parse($validated['candidates']);

        foreach ($checked as $i => $c) {
            $checked[$i]['match'] = $this->matchStatus($c);
        }

        return response()->json([
            'candidates' => $checked,
            'count' => count($checked),
            'flagged' => count(array_filter($checked, static fn (array $c): bool => $c['flags'] !== [])),
        ]);
    }

    /**
     * Fill the verified results onto the matching exam entries. For each
     * candidate: find the order by its Trinity order number, find the entry by
     * candidate number (then name) within that order, and set score / result /
     * exam date ONLY where they're currently empty. When the order exists but
     * the candidate has no entry yet, create a minimal F2F entry. Orders we
     * can't find are reported, never guessed.
     */
    public function commit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'candidates' => 'required|array|min:1',
            'candidates.*' => 'array',
        ]);

        $checked = $this->parser->parse($validated['candidates']);

        $updated = 0;
        $created = 0;
        $skipped = 0;
        $warnings = [];

        DB::transaction(function () use ($checked, &$updated, &$created, &$skipped, &$warnings) {
            foreach ($checked as $c) {
                // Never import a candidate whose checks haven't cleared — a
                // failed total or an unreadable mark means the score can't be
                // trusted yet. Paul fixes it in the grid and re-imports.
                if (! $c['checks_pass']) {
                    $warnings[] = "{$c['candidate_name']}: still needs review — not imported.";
                    $skipped++;

                    continue;
                }

                $orderNumber = $c['order_number'];
                if ($orderNumber === '') {
                    $warnings[] = "{$c['candidate_name']}: no order number on the form — skipped.";
                    $skipped++;

                    continue;
                }

                $order = Order::where('trinity_order_number', $orderNumber)->first();
                if (! $order) {
                    $warnings[] = "Order {$orderNumber} ({$c['candidate_name']}) not found — import it on the Imports page first.";
                    $skipped++;

                    continue;
                }

                $instrumentId = $c['instrument']
                    ? Instrument::where('name', $c['instrument'])->value('id')
                    : null;

                $score = $c['verified_total'];
                $result = $c['band'];
                $examDate = $this->examDateFor($c, $order);
                if ($this->dateDisagrees($c, $order)) {
                    $warnings[] = "{$c['candidate_name']}: exam date read as {$c['exam_date']}, so the session's date {$examDate} was used.";
                }

                // The full report — piece names, per-section marks and the
                // examiner's transcribed comments — stored for teachers to see
                // later (none of this is on the digital results).
                $report = [
                    'subject' => $c['subject'],
                    'family' => $c['family'],
                    'grade' => $c['grade'],
                    'examiner_number' => $c['examiner_number'],
                    'exam_date' => $c['exam_date'],
                    'total' => $c['verified_total'],
                    'band' => $c['band'],
                    'general_comments' => $c['general_comments'],
                    'sections' => $c['sections'],
                    'source' => 'f2f_results_scan',
                    'captured_at' => now()->toDateString(),
                ];

                $entry = ExamEntry::where('order_id', $order->id)
                    ->where(function ($q) use ($c) {
                        $q->where('candidate_number', $c['candidate_id']);
                        if ($c['candidate_name'] !== '') {
                            $q->orWhereRaw('LOWER(candidate_name) = ?', [strtolower($c['candidate_name'])]);
                        }
                    })
                    ->first();

                if ($entry) {
                    // Already scored → leave it entirely alone (never overwrite
                    // a result). Only result-less entries get filled.
                    if ($entry->score !== null) {
                        $warnings[] = "{$c['candidate_name']}: already has a result — left untouched.";
                        $skipped++;

                        continue;
                    }

                    $fill = ['score' => $score, 'result' => $result, 'report' => $report];
                    if (empty($entry->exam_date) && $examDate) {
                        $fill['exam_date'] = $examDate;
                    }
                    if (empty($entry->grade) && $c['grade']) {
                        $fill['grade'] = $c['grade'];
                    }
                    if (empty($entry->instrument_id) && $instrumentId) {
                        $fill['instrument_id'] = $instrumentId;
                    }
                    if (empty($entry->delivery_method)) {
                        $fill['delivery_method'] = 'Default';
                    }

                    $entry->fill($fill)->save();
                    app(EntryStudents::class)->link($entry, $entry->teacher_contact_id);
                    $updated++;
                } else {
                    $newEntry = ExamEntry::create([
                        'order_id' => $order->id,
                        'candidate_number' => $c['candidate_id'] ?: null,
                        'candidate_name' => $c['candidate_name'],
                        'instrument_id' => $instrumentId,
                        'grade' => $c['grade'],
                        'subject_area' => $c['family'] === 'R&P' ? 'Rock and Pop' : 'Classical and Jazz',
                        'delivery_method' => 'Default',
                        'result' => $result,
                        'score' => $score,
                        'exam_date' => $examDate,
                        'report' => $report,
                        'source' => 'f2f_results_scan',
                    ]);
                    app(EntryStudents::class)->link($newEntry);
                    $created++;
                }
            }
        });

        ImportRun::create([
            'user_id' => $request->user()?->id,
            'type' => 'f2f_results_scan',
            'filename' => null,
            'summary' => [
                'candidates' => count($checked),
                'updated' => $updated,
                'created' => $created,
                'skipped' => $skipped,
            ],
        ]);

        return response()->json([
            'updated' => $updated,
            'created' => $created,
            'skipped' => $skipped,
            'warnings' => array_values(array_unique($warnings)),
        ]);
    }

    /**
     * Read-only lookup of whether a candidate's order/entry already exist, so
     * the grid can show "will update" vs "will create" vs "order missing".
     *
     * When the order isn't found, the Candidate ID is tried on its own: it is
     * printed on the form and Trinity never reuses it, so if exactly one order
     * holds that candidate, that order is offered as `suggested_order` for
     * Paul to accept with one press. It is never applied by itself. (LM_1.pdf,
     * 15 Dec 2026: the last digit of the order number was cut off the scan and
     * read as 6 instead of 8.)
     *
     * @param  array<string, mixed>  $c
     * @return array{order_found: bool, entry_found: bool, has_result: bool, suggested_order: string|null}
     */
    private function matchStatus(array $c): array
    {
        $order = $c['order_number'] !== ''
            ? Order::where('trinity_order_number', $c['order_number'])->first()
            : null;

        if (! $order) {
            return ['order_found' => false, 'entry_found' => false, 'has_result' => false, 'suggested_order' => $this->orderForCandidate($c['candidate_id']), 'date_mismatch' => false, 'order_date' => null];
        }

        $entry = ExamEntry::where('order_id', $order->id)
            ->where(function ($q) use ($c) {
                $q->where('candidate_number', $c['candidate_id']);
                if ($c['candidate_name'] !== '') {
                    $q->orWhereRaw('LOWER(candidate_name) = ?', [strtolower($c['candidate_name'])]);
                }
            })
            ->first();

        return [
            'order_found' => true,
            'entry_found' => (bool) $entry,
            'has_result' => $entry ? $entry->score !== null : false,
            'suggested_order' => null,
            'date_mismatch' => $this->dateDisagrees($c, $order),
            'order_date' => $order->requested_start_date?->toDateString(),
        ];
    }

    /**
     * Whether the exam date read off the form falls outside the session the
     * order is for. A face-to-face session runs within one week, so anything
     * more than 7 days from the order's requested start is a misread: Ruby
     * Taylor (3/12/26 read as 2025) and Gabriel Doyle (5 Dec read as 12 May),
     * 15 Dec 2026. No order date or no exam date = nothing to compare.
     *
     * @param  array<string, mixed>  $c
     */
    private function dateDisagrees(array $c, Order $order): bool
    {
        $examDate = $c['exam_date'] ? $this->parseDate($c['exam_date']) : null;
        $orderDate = $order->requested_start_date;

        if ($examDate === null || $orderDate === null) {
            return false;
        }

        return abs(Carbon::parse($examDate)->diffInDays($orderDate)) > 7;
    }

    /**
     * The date to store: the one on the form when it falls inside the
     * session (a session can run Monday to Friday, so the day matters), else
     * the session's own date, which the order already knows. Never a date
     * from another year or month because one digit was misread.
     *
     * @param  array<string, mixed>  $c
     */
    private function examDateFor(array $c, Order $order): ?string
    {
        $read = $c['exam_date'] ? $this->parseDate($c['exam_date']) : null;
        $session = $order->requested_start_date?->toDateString();

        if ($read === null || $this->dateDisagrees($c, $order)) {
            return $session ?? $read;
        }

        return $read;
    }

    /** The one order holding this Candidate ID, or null when none or several do. */
    private function orderForCandidate(string $candidateId): ?string
    {
        if ($candidateId === '') {
            return null;
        }

        $orders = ExamEntry::where('candidate_number', $candidateId)
            ->whereNotNull('order_id')
            ->with('order:id,trinity_order_number')
            ->get()
            ->pluck('order.trinity_order_number')
            ->filter()
            ->unique()
            ->values();

        return $orders->count() === 1 ? (string) $orders->first() : null;
    }

    private function parseDate(string $raw): ?string
    {
        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
