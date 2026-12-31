<?php
// app/Http/Controllers/Admin/StudentController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamContact;
use App\Models\Instrument;
use App\Models\Student;
use App\Services\EntryStudents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $family = $request->input('family');

        // Base filtered query — used for both the listing and the summary
        // counts so the totals at the top respond to the active filters.
        // (Bug fix: previously `summary.total` was an unfiltered global count.)
        $base = Student::query();

        if ($search) {
            $base->where(function ($q) use ($search) {
                $q->where('first_name', 'ilike', "%{$search}%")
                    ->orWhere('last_name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhereHas('examEntries.instrument', fn ($iq) => $iq->where('name', 'ilike', "%{$search}%"))
                    ->orWhereHas('examEntries', function ($eq) use ($search) {
                        $eq->where('candidate_name', 'ilike', "%{$search}%")
                            ->orWhere('teacher_name', 'ilike', "%{$search}%")
                            ->orWhere('school_name', 'ilike', "%{$search}%");
                    });
            });
        }

        if ($family) {
            // A student "belongs to" a family if any of their exam entries'
            // instruments are in that family (chips model — many-per-student).
            $base->whereHas('examEntries.instrument', fn ($q) => $q->where('family', $family));
        }

        // Listing query: clone base, attach eager loads + sort + count.
        // Per-entry teacher (exam_entries.teacher_contact_id) is the
        // authoritative source — order_contacts.teacher is the order-level
        // coordinator (Paul on F2F batches), which is wrong for individual
        // candidates. Backfilled 24 Apr in `exam-entries:link-teachers`.
        $query = (clone $base)
            ->with([
                'examEntries.instrument:id,name,family',
                'examEntries.teacherContact:id,name',
            ])
            ->withCount('examEntries');

        $sortBy = $request->input('sort', 'last_name');
        $sortDir = $request->input('direction', 'asc');
        $allowedSorts = ['first_name', 'last_name', 'exam_entries_count', 'created_at'];

        if ($sortBy === 'instrument') {
            // Order by the alphabetically-first instrument name across the
            // student's exam entries. Works as a stable tiebreaker for chips.
            $query->orderBy(
                Instrument::select('instruments.name')
                    ->join('exam_entries', 'exam_entries.instrument_id', '=', 'instruments.id')
                    ->whereColumn('exam_entries.student_id', 'students.id')
                    ->orderBy('instruments.name')
                    ->limit(1),
                $sortDir
            );
        } elseif ($sortBy === 'instrument_family') {
            $query->orderBy(
                Instrument::select('instruments.family')
                    ->join('exam_entries', 'exam_entries.instrument_id', '=', 'instruments.id')
                    ->whereColumn('exam_entries.student_id', 'students.id')
                    ->orderBy('instruments.family')
                    ->limit(1),
                $sortDir
            );
        } elseif ($sortBy === 'teacher') {
            // Same shape as instrument sort but joining through teacherContact.
            $query->orderBy(
                ExamContact::select('exam_contacts.name')
                    ->join('exam_entries', 'exam_entries.teacher_contact_id', '=', 'exam_contacts.id')
                    ->whereColumn('exam_entries.student_id', 'students.id')
                    ->orderBy('exam_contacts.name')
                    ->limit(1),
                $sortDir
            );
        } elseif (in_array($sortBy, $allowedSorts, true)) {
            $query->orderBy($sortBy, $sortDir);
        }

        $students = $query->orderBy('students.id')->paginate(20)->withQueryString();

        $students->through(function ($student) {
            $teacherContact = $this->resolveTeacherContact($student);

            // Distinct instruments across all exam entries — chips model.
            $instruments = $student->examEntries
                ->pluck('instrument')
                ->filter()
                ->unique('id')
                ->values()
                ->map(fn ($i) => [
                    'id'     => $i->id,
                    'name'   => $i->name,
                    'family' => $i->family,
                ]);

            return [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'full_name' => $student->full_name,
                'email' => $student->email,
                'teacher_name' => $teacherContact?->name ?? '—',
                'teacher_id' => $teacherContact?->id,
                'instruments' => $instruments,
                'exam_entries_count' => $student->exam_entries_count,
            ];
        });

        // Filter-aware summary counts. Each summary number reflects the
        // currently active search/family filter.
        $matchedIds = (clone $base)->pluck('students.id');

        $familyCount = Instrument::query()
            ->join('exam_entries', 'exam_entries.instrument_id', '=', 'instruments.id')
            ->whereIn('exam_entries.student_id', $matchedIds)
            ->distinct()
            ->count(DB::raw('instruments.family'));

        $summary = [
            'total'      => $matchedIds->count(),
            'with_exams' => (clone $base)->has('examEntries')->count(),
            'families'   => $familyCount,
        ];

        return Inertia::render('admin/Students/Index', [
            'students' => $students,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'family' => $family,
                'sort' => $sortBy,
                'direction' => $sortDir,
            ],
        ]);
    }

    /**
     * One student and every exam they have taken: across orders, teachers and
     * candidate numbers (Trinity issues a new number whenever a pupil is
     * booked afresh). Shows each date of birth the entries carry, so a
     * mistyped one can be spotted, and other students who may be the same
     * child (same first name and surname, no matching date of birth).
     */
    public function show(Student $student, EntryStudents $students): Response
    {
        $student->load([
            'examEntries' => fn ($q) => $q->with(['instrument:id,name', 'order:id,trinity_order_number', 'teacherContact:id,name'])
                ->orderByDesc('exam_date')
                ->orderByDesc('id'),
        ]);
        $teacher = $this->resolveTeacherContact($student);

        return Inertia::render('admin/Students/Show', [
            'student' => [
                'id' => $student->id,
                'full_name' => $student->full_name,
                'email' => $student->email,
                'teacher' => $teacher ? ['id' => $teacher->id, 'name' => $teacher->name] : null,
                'dates_of_birth' => $student->examEntries->pluck('date_of_birth')->filter()
                    ->map(fn ($d) => $d->format('d M Y'))->unique()->values(),
            ],
            'entries' => $student->examEntries->map(fn ($e) => [
                'id' => $e->id,
                'exam_date' => $e->exam_date?->format('d M Y') ?? '—',
                'subject_area' => $e->subject_area ?? '—',
                'instrument' => $e->instrument?->name ?? '—',
                'grade' => $e->grade ?? '—',
                'result' => $e->result_band ?? 'Pending',
                'score' => $e->score,
                'teacher_name' => $e->teacherContact?->name ?? $e->teacher_name ?? '—',
                'teacher_contact_id' => $e->teacher_contact_id,
                'order_id' => $e->order_id,
                'order_number' => $e->order?->trinity_order_number ?? '—',
                'candidate_number' => $e->candidate_number ?? '—',
            ])->values(),
            'possibleMatches' => $students->possibleMatches($student)
                ->map(fn ($s) => ['id' => $s->id, 'full_name' => $s->full_name])->values(),
        ]);
    }

    /**
     * Resolve a student's "main" teacher from the per-entry FK
     * (exam_entries.teacher_contact_id), which was the source of truth from
     * 24 Apr's exam-entries:link-teachers backfill onwards.
     *
     * Picks the most-frequent teacher across the student's entries (handles
     * the rare case where the same student has been entered by two different
     * teachers over time). Returns null when no entry has a teacher FK —
     * those students are surfaced as "—" in the table, not falsely attributed
     * to whoever happened to coordinate the F2F batch order.
     */
    private function resolveTeacherContact(Student $student): ?ExamContact
    {
        $teacherCounts = [];

        foreach ($student->examEntries as $entry) {
            $contact = $entry->teacherContact;

            if (! $contact) {
                continue;
            }

            // Defensive: only surface contacts who carry 'teacher' OR
            // 'school_admin' (Daniel Rogers / Pulse Music represents the
            // school's teachers). F2F imports historically stamped the
            // Trinity submitter (often a parent or self-applicant) into
            // exam_entries.teacher_contact_id; this filter keeps those out
            // of the Teacher column. See submitter_vs_teacher pending memory
            // for the import-side fix.
            if (! $contact->hasType('teacher') && ! $contact->hasType('school_admin')) {
                continue;
            }

            $teacherCounts[$contact->id] = [
                'contact' => $contact,
                'count'   => ($teacherCounts[$contact->id]['count'] ?? 0) + 1,
            ];
        }

        if ($teacherCounts === []) {
            return null;
        }

        uasort($teacherCounts, fn ($a, $b) => $b['count'] <=> $a['count']);

        return reset($teacherCounts)['contact'] ?? null;
    }
}