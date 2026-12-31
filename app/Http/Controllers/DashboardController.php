<?php

// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use App\Mail\CorrectionRequestConfirmed;
use App\Mail\CorrectionRequestSubmitted;
use App\Mail\LinkRequestConfirmed;
use App\Mail\LinkRequestSubmitted;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\PrizeDraw;
use App\Models\Task;
use App\Services\CommissionLedger;
use App\Services\CommissionScheme;
use App\Services\TeacherEntries;
use App\Services\TeacherRewards;
use App\Support\EntryCredit;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use App\Support\PublicName;
use App\Services\EntryCertificates;

/**
 * Post-login dashboard for non-admin users (teachers, parents, self, school
 * admins). Admins still see this page but it just renders the existing admin
 * quick-links variant inside Dashboard.vue.
 *
 * For non-admins we look up their exam_entries by email — first via a matching
 * exam_contacts row (the canonical people system), falling back to direct
 * email match on exam_entries.applicant_email and exam_entries.teacher_contact
 * for users who registered before/without a contact link.
 *
 * If no entries match, we show a linkage form letting the user tell us which
 * email was used on their Trinity application; submitting it creates an admin
 * task on /admin/tasks for Paul to action.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly TeacherEntries $teacherEntries) {}

    /**
     * Resolve the requested date range, falling back to the full history.
     *
     * Without a range the candidate list grows without limit — a teacher who
     * has been with the centre for years would land on hundreds of rows.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function dateRange(Request $request): array
    {
        $parse = function (?string $value, Carbon $default): Carbon {
            $value = trim((string) $value);
            if ($value === '') {
                return $default;
            }
            try {
                return Carbon::parse($value);
            } catch (\Throwable) {
                return $default;
            }
        };

        $from = $parse($request->query('from'), Carbon::parse(TeacherEntries::HISTORY_START))->startOfDay();
        $to = $parse($request->query('to'), Carbon::now())->endOfDay();

        // A backwards range returns nothing and looks like a bug to the user.
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    public function index(Request $request, TeacherRewards $rewards, CommissionLedger $commission, CommissionScheme $scheme): Response
    {
        $user = $request->user();

        // Whose entries these are is decided in one place, shared with the
        // exports and the Piece tracker (App\Services\TeacherEntries).
        [$from, $to] = $this->dateRange($request);
        [$contact, $entriesCollection] = $this->teacherEntries->forUser($user, $from, $to);

        // Build a map of entry_id → existing pending correction task so the
        // dashboard can show "Correction sent" indicators and let the user
        // re-read their submitted note. Title pattern is set in
        // correctionRequest() below: "Correction request: {name} (#{id})".
        $correctionMap = [];
        if ($entriesCollection->isNotEmpty()) {
            $entryIds = $entriesCollection->pluck('id')->toArray();

            $tasks = Task::query()
                ->where('category', 'admin')
                ->where('status', 'pending')
                ->where('title', 'ILIKE', 'Correction request%')
                ->get();

            foreach ($tasks as $task) {
                if (preg_match('/\(#(\d+)\)$/', (string) $task->title, $m)) {
                    $entryId = (int) $m[1];
                    if (! in_array($entryId, $entryIds, true)) {
                        continue;
                    }
                    // Pull just the user's note out of the task detail.
                    $note = (string) $task->detail;
                    if (str_contains($note, "User's note:\n")) {
                        $note = trim(explode("User's note:\n", $note, 2)[1] ?? '');
                    }
                    $correctionMap[$entryId] = [
                        'submitted_at' => $task->created_at?->format('d M Y, H:i'),
                        'note' => $note,
                    ];
                }
            }
        }

        $entries = $entriesCollection->map(fn (ExamEntry $e) => $this->entryRow($e, $correctionMap[$e->id] ?? null));

        return Inertia::render('Dashboard', [
            'examEntries' => $entries,
            'hasLinkedContact' => $contact !== null || $entries->isNotEmpty(),
            'teacherPrizeDraw' => $this->buildTeacherPrizeDrawPayload($contact),
            'rewards' => $rewards->forContact($contact),
            'commission' => $commission->dashboard($user->email),
            'commissionRules' => $scheme->hasJoined($user) ? $scheme->rules() : null,
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'history_start' => TeacherEntries::HISTORY_START,
            ],
        ]);
    }

    /**
     * One row of the candidate list, as the page and the admin preview show it.
     *
     * @param  array{submitted_at: ?string, note: string}|null  $correction
     */
    private function entryRow(ExamEntry $e, ?array $correction): array
    {
        return [
            'id' => $e->id,
            'student_id' => $e->student_id,
            'instrument' => $e->instrument?->name,
            'candidate_number' => $e->candidate_number,
            'candidate_name' => $e->candidate_name,
            'date_of_birth' => $e->date_of_birth?->format('d M Y'),
            'grade' => $e->grade,
            'subject_area' => $e->subject_area,
            'delivery_method' => $e->delivery_method,
            // The band from the score (Distinction / Merit / Pass / Below Pass),
            // as every other page and this page's own chart use. The raw text
            // Trinity sent can say "Fail", which is not a word shown to
            // teachers, and a raw "Below Pass" used to count as Pending here.
            'result' => $e->result_band,
            'score' => $e->score,
            'exam_date' => $e->exam_date?->format('d M Y'),
            'pending_correction' => $correction,
            // The deciphered F2F report (piece names, marks, examiner comments)
            // when this candidate's paper report has been scanned in. Null for
            // digital exams and anything not yet captured.
            'report' => $e->report,
        ];
    }

    /**
     * Admin-only, read-only preview of the teacher dashboard AS a given
     * contact would see it — same page, same data resolution, but keyed off
     * the contact instead of the logged-in user. Lets Paul verify a teacher's
     * reports render correctly before that teacher has ever registered, with
     * no throwaway accounts to create and delete. Guarded by admin middleware
     * in routes/admin.php.
     */
    public function previewForContact(Request $request, ExamContact $contact, TeacherRewards $rewards, CommissionLedger $commission): Response
    {
        [$from, $to] = $this->dateRange($request);

        $entries = $this->teacherEntries->forContact($contact, $from, $to)->get()
            ->map(fn (ExamEntry $e) => $this->entryRow($e, null));

        return Inertia::render('Dashboard', [
            'examEntries' => $entries,
            'hasLinkedContact' => $entries->isNotEmpty(),
            'teacherPrizeDraw' => $this->buildTeacherPrizeDrawPayload($contact),
            'rewards' => $rewards->forContact($contact),
            'commission' => $commission->dashboard((string) $contact->email),
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'history_start' => TeacherEntries::HISTORY_START,
            ],
            'preview' => [
                'contact_id' => $contact->id,
                'contact_name' => $contact->name,
            ],
        ]);
    }

    /**
     * CSV of the signed-in teacher's candidates for the chosen range.
     * Streamed straight back — nothing is written to disk, so this can't be
     * affected by the container's storage being ephemeral.
     *
     * ⚠️ Takes NO contact parameter, deliberately. Who the export belongs to is
     * derived from the authenticated user and nothing else, so there is no id
     * in the URL for someone to change to a colleague's. The admin-only
     * variants below are the single exception, and they sit behind the admin
     * middleware in routes/admin.php.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        [$contact, $entries, $from, $to] = $this->exportData($request);

        return $this->csvResponse($entries, $from, $to);
    }

    /**
     * Admin-only: the same CSV for a named contact, used by the preview
     * dashboard so its buttons export the teacher being previewed rather than
     * the admin doing the previewing.
     */
    public function exportCsvForContact(Request $request, ExamContact $contact): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);

        return $this->csvResponse($this->teacherEntries->forContact($contact, $from, $to)->get(), $from, $to);
    }

    /**
     * @param  \Illuminate\Support\Collection<int,ExamEntry>  $entries
     */
    private function csvResponse($entries, Carbon $from, Carbon $to): StreamedResponse
    {
        $filename = 'musicexams-results-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($entries) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Candidate', 'Candidate #', 'Date of birth', 'Instrument',
                'Grade', 'Subject', 'Delivery', 'Exam date', 'Result', 'Score', 'Certificate',
            ]);

            foreach ($entries as $e) {
                fputcsv($out, [
                    $e->candidate_name,
                    $e->candidate_number,
                    $e->date_of_birth?->format('d/m/Y'),
                    $e->instrument?->name,
                    $e->grade,
                    $e->subject_area,
                    $e->delivery_method,
                    $e->exam_date?->format('d/m/Y'),
                    EntryCredit::isAwaitingResult($e) ? 'Awaiting' : ($e->result_band ?? $e->result),
                    $e->score,
                    $e->certificate_name,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * PDF of the same data, for teachers who'd rather print or forward it.
     * Same scoping rule as exportCsv() — derived from the authenticated user.
     */
    public function exportPdf(Request $request)
    {
        [$contact, $entries, $from, $to] = $this->exportData($request);

        return $this->pdfResponse($contact?->name ?? $request->user()->name, $entries, $from, $to);
    }

    /**
     * Admin-only PDF for a named contact — the preview dashboard's button.
     */
    public function exportPdfForContact(Request $request, ExamContact $contact)
    {
        [$from, $to] = $this->dateRange($request);

        return $this->pdfResponse(
            $contact->name,
            $this->teacherEntries->forContact($contact, $from, $to)->get(),
            $from,
            $to
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int,ExamEntry>  $entries
     */
    private function pdfResponse(string $name, $entries, Carbon $from, Carbon $to)
    {
        $pdf = Pdf::loadView('exports.teacher-results', [
            'contactName' => $name,
            'entries' => $entries,
            'from' => $from,
            'to' => $to,
        ])->setPaper('a4', 'portrait');

        $filename = 'musicexams-results-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * One candidate's certificate, for the signed-in teacher. Like the
     * exports, whose candidates these are comes from the signed-in user
     * alone (App\Services\TeacherEntries); an entry that is not theirs is a
     * 404, the same answer as one that does not exist.
     */
    public function certificate(Request $request, ExamEntry $entry, EntryCertificates $certificates)
    {
        [, $mine] = $this->teacherEntries->forUser(
            $request->user(),
            Carbon::parse(TeacherEntries::HISTORY_START),
            Carbon::now()->addYear(),
        );

        return $this->certificateResponse($entry, $mine, $certificates);
    }

    /** Admin-only: the same, for the teacher being previewed. */
    public function certificateForContact(ExamContact $contact, ExamEntry $entry, EntryCertificates $certificates)
    {
        $theirs = $this->teacherEntries->forContact(
            $contact,
            Carbon::parse(TeacherEntries::HISTORY_START),
            Carbon::now()->addYear(),
        )->get();

        return $this->certificateResponse($entry, $theirs, $certificates);
    }

    /** Every certificate in the dashboard's chosen range, as one ZIP. */
    public function certificatesZip(Request $request, EntryCertificates $certificates)
    {
        [, $entries, $from, $to] = $this->exportData($request);

        return $this->certificatesZipResponse($entries, $from, $to, $certificates);
    }

    /** Admin-only: the same, for the teacher being previewed. */
    public function certificatesZipForContact(Request $request, ExamContact $contact, EntryCertificates $certificates)
    {
        [$from, $to] = $this->dateRange($request);

        return $this->certificatesZipResponse(
            $this->teacherEntries->forContact($contact, $from, $to)->get(),
            $from,
            $to,
            $certificates,
        );
    }

    /** @param  \Illuminate\Support\Collection<int,ExamEntry>  $allowed */
    private function certificateResponse(ExamEntry $entry, $allowed, EntryCertificates $certificates)
    {
        abort_unless($allowed->contains('id', $entry->id), 404);

        $entry->load(['instrument:id,name', 'order:id,requested_start_date']);
        $pdf = $certificates->pdf($entry);
        abort_if($pdf === null, 404);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.EntryCertificates::fileName((string) $entry->candidate_name, (string) $entry->certificate_name).'"',
        ]);
    }

    /** @param  \Illuminate\Support\Collection<int,ExamEntry>  $scoped */
    private function certificatesZipResponse($scoped, Carbon $from, Carbon $to, EntryCertificates $certificates)
    {
        // The dashboard query selects only its table's columns, so load the
        // scoped entries in full for drawing (the order date sets the quarter).
        $entries = ExamEntry::with(['instrument:id,name', 'order:id,requested_start_date'])
            ->whereIn('id', $scoped->pluck('id'))
            ->whereNotNull('score')
            ->orderBy('candidate_name')
            ->get();

        $zip = $entries->isEmpty() ? null : $certificates->zip($entries);

        if ($zip === null) {
            return back()->with('error', 'There are no certificates to download for these dates yet.');
        }

        $filename = 'musicexams-certificates-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.zip';

        return response($zip, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($zip),
        ]);
    }

    /**
     * Shared resolution for both exports: who is asking, and what falls in
     * their chosen range. Scoped exactly like the dashboard itself, so an
     * export can never contain a candidate the page wouldn't show.
     *
     * @return array{0: ?ExamContact, 1: \Illuminate\Support\Collection, 2: Carbon, 3: Carbon}
     */
    private function exportData(Request $request): array
    {
        $user = $request->user();
        [$from, $to] = $this->dateRange($request);

        [$contact, $entries] = $this->teacherEntries->forUser($user, $from, $to);

        return [$contact, $entries, $from, $to];
    }

    /**
     * Payload for the "Quarterly Teacher Prize Draw" card on the teacher
     * dashboard. Returns:
     *
     *   - quarters: one row per quarter that has either a real teacher
     *     PrizeDraw or is the current quarter (so we always at least show
     *     the current quarter as "not yet drawn"). Sorted newest first.
     *   - my_current_quarter_tickets: live count of the signed-in user's
     *     non-CANCELLED entries in the current quarter — climbs week by
     *     week as they enter more candidates, before any draw runs.
     *
     * Winner names come from App\Support\PublicName::drawWinner(): a
     *   school in full; a person full if opted in, otherwise "First L".
     */
    private function buildTeacherPrizeDrawPayload(?ExamContact $contact): array
    {
        $now = Carbon::now();
        $currentYear = (int) $now->year;
        $currentQuarter = (int) ceil($now->month / 3);

        // 1. All teacher draws ever run, newest first.
        $draws = PrizeDraw::query()
            ->where('type', 'teacher')
            ->orderByDesc('year')
            ->orderByDesc('quarter')
            ->get();

        // 2. Build keyed map so we can interleave the "current quarter,
        // not yet drawn" placeholder cleanly.
        $rows = [];
        $seen = [];

        foreach ($draws as $draw) {
            $key = "{$draw->year}-{$draw->quarter}";
            $seen[$key] = true;

            $rows[] = [
                'quarter' => (int) $draw->quarter,
                'year' => (int) $draw->year,
                'label' => "Q{$draw->quarter} {$draw->year}",
                'drawn_at' => $draw->created_at?->format('d M Y'),
                'has_winner' => true,
                'winner_display_name' => PublicName::drawWinner($draw->winner_name),
                'winner_entries' => (int) ($draw->winner_entries ?? 0),
                'total_tickets' => (int) ($draw->total_tickets ?? 0),
            ];
        }

        // 3. Always surface the current quarter even if no draw has
        // happened yet — gives signed-in teachers something live to
        // engage with ("not yet drawn — you have 4 tickets so far").
        $currentKey = "{$currentYear}-{$currentQuarter}";
        if (! isset($seen[$currentKey])) {
            array_unshift($rows, [
                'quarter' => $currentQuarter,
                'year' => $currentYear,
                'label' => "Q{$currentQuarter} {$currentYear}",
                'drawn_at' => null,
                'has_winner' => false,
                'winner_display_name' => null,
                'winner_entries' => 0,
                'total_tickets' => 0,
            ]);
        }

        // 4. Live ticket count for the signed-in user — only meaningful
        // before a draw is run for the current quarter.
        $myTickets = $this->countUserTicketsInCurrentQuarter(
            $contact,
            $currentYear,
            $currentQuarter,
        );

        return [
            'quarters' => $rows,
            'my_current_quarter_tickets' => $myTickets,
            'current_quarter_label' => "Q{$currentQuarter} {$currentYear}",
        ];
    }

    /**
     * Count the user's non-CANCELLED exam entries in the given quarter,
     * matched by `exam_entries.teacher_name = $contact->name` (the same
     * string-name pattern QuarterEndController uses to build draw tickets).
     */
    private function countUserTicketsInCurrentQuarter(
        ?ExamContact $contact,
        int $year,
        int $quarter,
    ): int {
        if (! $contact) {
            return 0;
        }

        $startMonth = ($quarter - 1) * 3 + 1;
        $start = Carbon::create($year, $startMonth, 1)->startOfDay();
        $end = $start->copy()->addMonths(3)->subDay()->endOfDay();

        return ExamEntry::query()
            ->with('order:id,requested_start_date')
            ->where(function ($q) use ($contact) {
                // Matching teacher_name alone told a teacher "you have 0
                // tickets" while the candidate list directly below showed
                // their pending entries: the enrolment-list import writes
                // teacher_name = null, because Trinity doesn't name a teacher
                // until results arrive. Same blind spot as App\Support\
                // EntryCredit, in the one place where it costs a prize.
                //
                // Counting rows, not summing conditions — a teacher who is
                // both the named teacher and the submitter on one entry still
                // holds a single ticket for it.
                $q->whereRaw('LOWER(TRIM(teacher_name)) = ?', [strtolower(trim((string) $contact->name))])
                    ->orWhere('teacher_contact_id', $contact->id)
                    ->orWhere('submitter_contact_id', $contact->id);
            })
            ->whereResultPossible()
            ->get()
            ->filter(function (ExamEntry $e) use ($start, $end) {
                $date = $e->exam_date ?? $e->order?->requested_start_date;
                return $date && Carbon::parse($date)->between($start, $end);
            })
            ->count();
    }


    /**
     * Handle the "I might have used a different email on Trinity" form.
     * Creates an admin task on /admin/tasks rather than emailing — keeps the
     * action visible alongside Paul's other work.
     */
    public function linkRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'alternative_email' => ['required', 'email', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        $detail = "User {$user->name} (id {$user->id}, role {$user->role}) registered with "
            ."{$user->email} but says their Trinity application used "
            ."{$data['alternative_email']}.";

        if (! empty($data['note'])) {
            $detail .= "\n\nUser note:\n".$data['note'];
        }

        $detail .= "\n\nNext step: link the user to the matching exam_contacts row "
            ."(or create one) so their dashboard surfaces their exam entries.";

        $task = Task::create([
            'title' => "Link {$user->email} to Trinity email {$data['alternative_email']}",
            'detail' => $detail,
            'priority' => 'medium',
            'status' => 'pending',
            'category' => 'admin',
        ]);

        // Two emails — admin notification (Paul) + receipt to the user.
        // Failures are logged but never block the redirect: the Task row
        // still exists so the work won't be lost.
        try {
            Mail::to('musicexams@musicexams.help')->send(
                new LinkRequestSubmitted(
                    task: $task,
                    user: $user,
                    alternativeEmail: $data['alternative_email'],
                    note: $data['note'] ?? null,
                )
            );
        } catch (\Exception $e) {
            Log::error('LinkRequestSubmitted email failed: '.$e->getMessage());
        }

        try {
            Mail::to($user->email)->send(
                new LinkRequestConfirmed(
                    user: $user,
                    alternativeEmail: $data['alternative_email'],
                )
            );
        } catch (\Exception $e) {
            Log::error('LinkRequestConfirmed email failed: '.$e->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Thanks — we\'ve got it. We\'ll link your account and email you when it\'s done.');
    }

    /**
     * "Report a correction" form — teacher spotted a wrong spelling or DOB on
     * one of their candidate rows. We don't edit the row directly (that's
     * deferred to a proper CRUD next session) — instead we create an admin
     * task on /admin/tasks with the entry details + user's note so Paul can
     * action it manually.
     *
     * Authorization: an entry "belongs to" a user if it shares their email
     * via applicant_email OR via teacher_contact_id (looking up the contact's
     * email). Admins can report on any entry.
     */
    public function correctionRequest(Request $request, ExamEntry $entry): RedirectResponse
    {
        $user = $request->user();

        if (! $this->userOwnsEntry($user, $entry)) {
            throw new AuthorizationException(
                'You can only report corrections for your own candidates.'
            );
        }

        $data = $request->validate([
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $detail = "Correction reported by {$user->name} ({$user->email}, role {$user->role}).\n\n"
            ."Entry: #{$entry->id}\n"
            ."Candidate: {$entry->candidate_name} ({$entry->candidate_number})\n"
            ."Current DOB: ".($entry->date_of_birth?->format('d M Y') ?? '—')."\n"
            ."Grade / subject: {$entry->grade} / {$entry->subject_area}\n"
            ."Exam date: ".($entry->exam_date?->format('d M Y') ?? '—')."\n\n"
            ."User's note:\n{$data['note']}";

        $task = Task::create([
            'title' => "Correction request: {$entry->candidate_name} (#{$entry->id})",
            'detail' => $detail,
            'priority' => 'medium',
            'status' => 'pending',
            'category' => 'admin',
        ]);

        // Two emails — admin notification (Paul) + receipt to the user.
        // Failures are logged but never block the redirect: the Task row
        // still exists so the work won't be lost.
        try {
            Mail::to('musicexams@musicexams.help')->send(
                new CorrectionRequestSubmitted(
                    task: $task,
                    user: $user,
                    entry: $entry,
                )
            );
        } catch (\Exception $e) {
            Log::error('CorrectionRequestSubmitted email failed: '.$e->getMessage());
        }

        try {
            Mail::to($user->email)->send(
                new CorrectionRequestConfirmed(
                    user: $user,
                    entry: $entry,
                )
            );
        } catch (\Exception $e) {
            Log::error('CorrectionRequestConfirmed email failed: '.$e->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Thanks — we\'ve logged your correction and will action it shortly.');
    }

    private function userOwnsEntry(\App\Models\User $user, ExamEntry $entry): bool
    {
        // Admin can report on anyone's entry.
        if ($user->isAdmin()) {
            return true;
        }

        // Direct match via applicant_email captured at order time.
        if ($entry->applicant_email && strcasecmp($entry->applicant_email, $user->email) === 0) {
            return true;
        }

        // Indirect match via teacher_contact_id → exam_contacts row sharing
        // the user's email (canonical or via contact_emails).
        if ($entry->teacher_contact_id) {
            $hasMatchingContact = ExamContact::query()
                ->where('id', $entry->teacher_contact_id)
                ->where(function ($q) use ($user) {
                    $q->where('email', $user->email)
                        ->orWhereHas('emails', fn ($eq) => $eq->where('email', $user->email));
                })
                ->exists();

            if ($hasMatchingContact) {
                return true;
            }
        }

        return false;
    }
}
