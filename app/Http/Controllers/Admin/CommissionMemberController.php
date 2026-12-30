<?php

// app/Http/Controllers/Admin/CommissionMemberController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionMember;
use App\Models\CommissionPayment;
use App\Models\ExamContact;
use App\Services\CommissionLedger;
use App\Services\TeacherEntries;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Commission page: who to pay, entries to check, what has been paid, and
 * who has joined. Its buttons are CommissionPaymentController's.
 */
class CommissionMemberController extends Controller
{
    public function index(CommissionLedger $ledger, TeacherEntries $entries): Response
    {
        $all = $ledger->all();

        return Inertia::render('admin/CommissionMembers/Index', [
            'today' => $ledger->today()->toDateString(),
            'minimum' => (int) config('commission.minimum_payment_pence'),
            'toPay' => $all
                ->filter(fn (array $row) => $row['due'] !== 0)
                ->sortByDesc('due')
                ->map(fn (array $row) => [
                    'key' => $row['payee']->key,
                    'name' => $row['payee']->name,
                    'email' => $row['payee']->email,
                    'due' => $row['due'],
                    'first_payment' => $row['payments']->isEmpty(),
                    'exams' => collect($row['rows'])->where('due', '!=', 0)->map(fn (array $exam) => [
                        'id' => $exam['source_id'],
                        'candidate' => $exam['candidate'],
                        'exam' => implode(', ', array_filter([$exam['exam'], $exam['type']])),
                        'exam_date' => $exam['exam_date'],
                        'due' => $exam['due'],
                    ])->values(),
                ])
                ->values(),
            'toCheck' => $all
                ->flatMap(fn (array $row) => collect($row['rows'])
                    ->where('state', CommissionLedger::CHECK)
                    ->map(fn (array $exam) => [
                        'id' => $exam['entry_id'],
                        'candidate' => $exam['candidate'],
                        'exam' => "{$exam['exam']}, {$exam['type']}",
                        'exam_date' => $exam['exam_date'],
                        'member' => $row['payee']->name,
                        'why' => $exam['note'],
                        'can_count' => $exam['can_count'],
                    ]))
                ->values(),
            'paid' => CommissionPayment::query()->orderByDesc('paid_on')->orderByDesc('id')->get()
                ->map(fn (CommissionPayment $p) => [
                    'id' => $p->id,
                    'name' => $p->payee_name,
                    'paid_on' => $p->paid_on->format('d M Y'),
                    'total' => $p->total_pence,
                ]),
            'members' => $this->members($entries),
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function members(TeacherEntries $entries): Collection
    {
        return CommissionMember::query()
            ->orderByDesc('agreed_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CommissionMember $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'email' => $m->email,
                'joining_as' => $m->joining_as === CommissionMember::SCHOOL ? "School: {$m->school_name}" : 'Teacher',
                'pupils' => CommissionMember::PUPILS_PER_YEAR[$m->pupils_per_year] ?? $m->pupils_per_year,
                'joined' => $m->agreed_at->timezone('Europe/London')->format('d M Y'),
                'rules' => "Version {$m->rules_version}",
                'source' => $m->source ?? 'Not known',
                'new_to_120' => $this->isNew($m, $entries) ? 'Yes' : 'No',
            ]);
    }

    /** Had no exam through centre 120 before they joined. */
    private function isNew(CommissionMember $member, TeacherEntries $entries): bool
    {
        $contact = ExamContact::findByEmail($member->email);

        return $contact === null || ! $entries
            ->forContact($contact, Carbon::parse(TeacherEntries::HISTORY_START), Carbon::parse($member->agreed_at))
            ->reorder()
            ->exists();
    }
}
