<?php

// app/Services/CommissionLedger.php

namespace App\Services;

use App\Models\CommissionPayment;
use App\Models\ExamEntry;
use App\Support\CommissionPayee;
use App\Support\Grade;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * What each scheme member has earned. Reads only: every page that shows a
 * commission figure (the teacher's dashboard, the pay list) asks here, and
 * App\Services\CommissionPayments records what was paid.
 *
 * It is worked out fresh each time from the exam entries and what has already
 * been paid, so a refund, or a session growing from 9 pupils to 10, puts
 * itself right in the next payment. Money is in pence.
 *
 * The rules are config/commission_rules.php; the figures config/commission.php.
 */
final class CommissionLedger
{
    /** Paul has to look at it before it can count. */
    public const CHECK = 'check';

    /** Counts, but Trinity has not confirmed it yet. */
    public const WAITING = 'waiting';

    /** Counts and Trinity has confirmed it: to be paid. */
    public const CONFIRMED = 'confirmed';

    public const PAID = 'paid';

    /** Face-to-face, below the smallest group that earns. */
    public const TOO_FEW = 'too_few';

    public const NOT_COUNTED = 'not_counted';

    /** Paul's answers to a CHECK. */
    public const DECISIONS = ['count', 'skip'];

    public const PRETEND_TODAY = 'commission-demo-today';

    // Trinity subjects outside the scheme: theory, drama and English language.
    private const NOT_MUSIC = '/theory|drama|speech|acting|shakespeare|musical theatre|choral speaking|performance arts|communication skills|spoken english|english language|esol|\bgese\b|\bise\b/i';

    /**
     * Today in the UK. While the demo exams (commission:demo) are in, it is
     * the pretend date they are set around. Never on the live site.
     */
    public function today(): CarbonImmutable
    {
        $pretend = app()->isProduction() ? null : Cache::get(self::PRETEND_TODAY);

        return CarbonImmutable::parse($pretend ?? now())->timezone('Europe/London');
    }

    /**
     * Every member and their exams.
     *
     * @return Collection<string, array{payee: CommissionPayee, rows: list<array<string, mixed>>, payments: Collection<int, CommissionPayment>, due: int, waiting: int, paid: int}>
     */
    public function all(?CarbonInterface $today = null): Collection
    {
        $today = $today ? CarbonImmutable::parse($today)->timezone('Europe/London') : $this->today();
        $payees = CommissionPayee::all();

        if ($payees->isEmpty()) {
            return collect();
        }

        $entries = $this->entries();
        $payments = CommissionPayment::with('exams')->orderByDesc('paid_on')->orderByDesc('id')->get();
        $usedPermits = $this->possiblePermitUses($entries);

        $owned = $entries->groupBy(fn (ExamEntry $e) => $this->ownerOf($e, $payees)?->key ?? '');

        return $payees->map(function (CommissionPayee $payee) use ($owned, $payees, $payments, $usedPermits, $today) {
            $theirs = $payments->filter(fn (CommissionPayment $p) => $payee->received($p))->values();
            $rows = $this->rows($payee, $owned->get($payee->key, collect()), $payees, $theirs, $usedPermits, $today);

            return [
                'payee' => $payee,
                'rows' => $rows,
                'payments' => $theirs,
                'due' => array_sum(array_column($rows, 'due')),
                'waiting' => array_sum(array_column(array_filter($rows, fn ($r) => $r['state'] === self::WAITING), 'pence')),
                'paid' => (int) $theirs->sum('total_pence'),
            ];
        });
    }

    /**
     * One signed-in member's commission, or null when they have not joined.
     *
     * @return array<string, mixed>|null
     */
    public function forEmail(string $email, ?CarbonInterface $today = null): ?array
    {
        return $this->all($today)->first(fn (array $row) => $row['payee']->hasEmail($email));
    }

    /**
     * The dashboard card. Says nothing about how Paul is paid.
     *
     * @return array<string, mixed>|null
     */
    public function dashboard(string $email): ?array
    {
        $mine = $email !== '' ? $this->forEmail($email) : null;

        if ($mine === null) {
            return null;
        }

        return [
            'year' => (int) config('commission.year'),
            'minimum' => (int) config('commission.minimum_payment_pence'),
            'due' => $mine['due'],
            'waiting' => $mine['waiting'],
            'paid' => $mine['paid'],
            'rows' => array_map(fn (array $r) => [
                'id' => $r['entry_id'],
                'candidate' => $r['candidate'],
                'exam' => $r['exam'],
                'type' => $r['type'],
                'percent' => $r['percent'],
                'exam_date' => $r['exam_date'],
                'pence' => $r['pence'],
                'state' => $r['state'],
                // Why something is being checked is Paul's note to himself.
                'note' => $r['state'] === self::CHECK ? '' : $r['note'],
            ], array_values(array_filter($mine['rows'], fn (array $r) => $r['entry_id'] !== null))),
        ];
    }

    /** @return Collection<int, ExamEntry> entries dated in the scheme's year */
    private function entries(): Collection
    {
        $year = (int) config('commission.year');

        return ExamEntry::query()
            ->join('orders', 'exam_entries.order_id', '=', 'orders.id')
            ->whereNull('orders.deleted_at')
            ->whereRaw('COALESCE(exam_entries.exam_date, orders.requested_start_date) BETWEEN ? AND ?', ["{$year}-01-01", "{$year}-12-31"])
            ->select('exam_entries.*')
            ->with(['order', 'instrument:id,name'])
            ->orderByRaw('COALESCE(exam_entries.exam_date, orders.requested_start_date)')
            ->orderBy('exam_entries.id')
            ->get()
            ->filter(fn (ExamEntry $e) => $this->isMusic($e))
            ->values();
    }

    /**
     * Who the commission belongs to: the applicant; failing that whoever
     * submitted the booking; failing that (a parent booked) the teacher Paul
     * has linked to the pupil.
     *
     * @param  Collection<string, CommissionPayee>  $payees
     */
    private function ownerOf(ExamEntry $entry, Collection $payees): ?CommissionPayee
    {
        return $payees->first(fn (CommissionPayee $p) => $p->isApplicantOn($entry))
            ?? $payees->first(fn (CommissionPayee $p) => $p->submitted($entry))
            ?? $payees->first(fn (CommissionPayee $p) => $p->teaches($entry));
    }

    /**
     * @param  Collection<int, ExamEntry>  $entries
     * @param  Collection<string, CommissionPayee>  $payees
     * @param  Collection<int, CommissionPayment>  $payments
     * @param  array<int, true>  $usedPermits
     * @return list<array<string, mixed>>
     */
    private function rows(CommissionPayee $payee, Collection $entries, Collection $payees, Collection $payments, array $usedPermits, CarbonImmutable $today): array
    {
        $paidLines = $payments->flatMap->exams->whereNotNull('exam_entry_id')->groupBy('exam_entry_id');
        $rows = $entries->map(fn (ExamEntry $e) => $this->row($e, $payee, $payees, $usedPermits))->all();
        $rows = $this->withFaceToFaceRates($rows);

        foreach ($rows as &$row) {
            $lines = $paidLines->pull($row['entry_id']);
            $row = $this->settled($row, (int) $lines?->sum('amount_pence'), $today);

            if ($row['state'] === self::PAID) {
                $payment = $payments->first(fn (CommissionPayment $p) => $p->id === $lines->first()->commission_payment_id);
                $row['note'] = 'Paid '.$payment->paid_on->format('j M Y');
            }
        }
        unset($row);

        // Paid before, but the entry is no longer theirs: take it back.
        foreach ($paidLines as $lines) {
            $paid = (int) $lines->sum('amount_pence');
            if ($paid !== 0) {
                $line = $lines->first();
                $rows[] = [
                    'entry_id' => null,
                    'source_id' => $line->exam_entry_id,
                    'candidate' => $line->candidate_name,
                    'exam' => $line->exam,
                    'type' => '', // already in the line's own exam text
                    'exam_date' => $line->exam_date?->format('j M Y'),
                    'pence' => 0,
                    'state' => self::NOT_COUNTED,
                    'note' => 'Paid before, but no longer counts',
                    'due' => -$paid,
                ];
            }
        }

        return $rows;
    }

    /**
     * One entry, before what has been paid is taken into account.
     *
     * @param  Collection<string, CommissionPayee>  $payees
     * @param  array<int, true>  $usedPermits
     * @return array<string, mixed>
     */
    private function row(ExamEntry $entry, CommissionPayee $payee, Collection $payees, array $usedPermits): array
    {
        $method = $this->method($entry);
        [$state, $note] = $this->standing($entry, $payee, $payees, $usedPermits, $method);
        $date = $this->examDate($entry);

        return [
            'entry_id' => $entry->id,
            'source_id' => $entry->id,
            'candidate' => (string) $entry->candidate_name,
            'show_full_name' => (bool) $entry->show_full_name,
            'exam' => trim(($entry->instrument?->name ?? '').' '.Grade::label($entry->grade)) ?: 'Exam',
            'type' => $this->typeLabel($entry, $method),
            'exam_date' => $date->format('j M Y'),
            'exam_on' => $date,
            'fee_pence' => (int) round((float) $entry->fee * 100),
            'digital' => $method === 'digital',
            'session' => $method === 'digital' ? null : $this->session($entry, $date),
            'confirmed' => $entry->isCommissionPaid(),
            'percent' => $method === 'digital' ? (int) config('commission.digital_percent') : 0,
            'pence' => 0,
            'state' => $state,
            'note' => $note,
            'due' => 0,
            // Paul can only say "count it" when there is something to work out.
            'can_count' => $method !== null && (float) $entry->fee > 0,
        ];
    }

    /**
     * Whether an entry counts, may count, or needs Paul to look.
     *
     * @param  Collection<string, CommissionPayee>  $payees
     * @param  array<int, true>  $usedPermits
     * @return array{0: string, 1: string}
     */
    private function standing(ExamEntry $entry, CommissionPayee $payee, Collection $payees, array $usedPermits, ?string $method): array
    {
        if ($entry->notes === ExamEntry::NOTE_CANCELLED) {
            return [self::NOT_COUNTED, 'Fee refunded'];
        }
        if ($entry->commission_decision === 'skip') {
            return [self::NOT_COUNTED, 'Doesn’t count'];
        }
        if ($entry->booked_on && $entry->booked_on->toDateString() < $payee->joinedOn->toDateString()) {
            return [self::NOT_COUNTED, 'Booked before you joined'];
        }
        // These two have to be put right on the entry: there is nothing to
        // work the commission out from.
        if ($method === null) {
            return [self::CHECK, 'It doesn’t say whether this is digital or face-to-face'];
        }
        if ((float) $entry->fee <= 0) {
            return [self::CHECK, 'No exam fee recorded'];
        }
        if ($entry->commission_decision !== 'count') {
            $submitter = $payees->first(fn (CommissionPayee $p) => $p->submitted($entry));

            $doubt = match (true) {
                ! $entry->booked_on => 'No booking date, so I can’t tell if it was booked after they joined',
                isset($usedPermits[$entry->id]) => 'May be a re-entry permit, which has already earned its commission',
                $submitter !== null && $submitter->key !== $payee->key => "{$submitter->name} submitted the booking and has joined too",
                default => null,
            };

            if ($doubt !== null) {
                return [self::CHECK, $doubt];
            }
        }

        return [self::WAITING, ''];
    }

    /**
     * Face-to-face pays by how many of their pupils count in one session, and
     * the rate is for all of them.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function withFaceToFaceRates(array $rows): array
    {
        $counts = array_count_values(array_filter(array_map(
            fn (array $r) => $r['state'] === self::WAITING ? $r['session'] : null,
            $rows,
        )));
        $smallest = min(array_column(config('commission.face_to_face'), 'from'));

        return array_map(function (array $row) use ($counts, $smallest) {
            if ($row['state'] !== self::WAITING) {
                return $row;
            }
            if (! $row['digital']) {
                $count = $counts[$row['session']];
                $row['percent'] = $this->faceToFacePercent($count);

                if ($row['percent'] === 0) {
                    return ['state' => self::TOO_FEW, 'note' => "{$count} of the {$smallest} ".(str_starts_with($row['session'], 'rock') ? 'Rock & Pop' : 'Classical & Jazz').' pupils you need in this session'] + $row;
                }
            }
            $row['pence'] = (int) round($row['fee_pence'] * $row['percent'] / 100);

            return $row;
        }, $rows);
    }

    private function faceToFacePercent(int $count): int
    {
        foreach (config('commission.face_to_face') as $band) {
            if ($count >= $band['from'] && ($band['to'] === null || $count <= $band['to'])) {
                return $band['percent'];
            }
        }

        return 0;
    }

    /**
     * Take what has been paid off what is owed. An exam is owed once Trinity
     * has confirmed it and its month has ended.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function settled(array $row, int $paid, CarbonImmutable $today): array
    {
        if ($row['state'] === self::CHECK) {
            return $row; // nothing moves until Paul has looked
        }

        if ($row['state'] !== self::WAITING) {
            return ['due' => -$paid] + $row;
        }

        $owed = $row['confirmed'] && $row['exam_on']->endOfMonth()->lt($today);

        if ($paid !== 0 && $paid === $row['pence']) {
            return ['state' => self::PAID] + $row;
        }
        if ($owed) {
            return ['state' => self::CONFIRMED, 'note' => '', 'due' => $row['pence'] - $paid] + $row;
        }

        return ['note' => $row['confirmed'] ? 'Waiting: paid after the end of the month' : 'Waiting for Trinity to confirm it'] + $row;
    }

    /**
     * Entries that look like a re-entry permit being used: the same candidate
     * on the same instrument, dated after an entry marked RE_ENTRY. A permit
     * lasts twelve months, and the exam booked on it can fall a little later,
     * so eighteen are allowed. It pays no second commission.
     *
     * @param  Collection<int, ExamEntry>  $entries
     * @return array<int, true>
     */
    private function possiblePermitUses(Collection $entries): array
    {
        $permits = ExamEntry::query()
            ->where('exam_entries.notes', ExamEntry::NOTE_RE_ENTRY)
            ->with('order')
            ->get()
            ->filter(fn (ExamEntry $e) => $e->order !== null)
            ->groupBy(fn (ExamEntry $e) => $this->pupilAndInstrument($e));

        return $entries
            ->filter(fn (ExamEntry $e) => $e->notes !== ExamEntry::NOTE_RE_ENTRY
                && $permits->get($this->pupilAndInstrument($e), collect())->contains(
                    fn (ExamEntry $permit) => $this->examDate($e)->gt($this->examDate($permit))
                        && $this->examDate($e)->lte($this->examDate($permit)->addMonths(18)),
                ))
            ->mapWithKeys(fn (ExamEntry $e) => [$e->id => true])
            ->all();
    }

    private function pupilAndInstrument(ExamEntry $entry): string
    {
        return mb_strtolower(trim((string) $entry->candidate_name)).'|'.$entry->instrument_id;
    }

    private function examDate(ExamEntry $entry): CarbonImmutable
    {
        return CarbonImmutable::parse($entry->exam_date ?? $entry->order->requested_start_date);
    }

    /**
     * Classical & Jazz and Rock & Pop are separate sessions. Liverpool and
     * Wirral, and their different days, are one: centre 120 runs one session
     * a term, so the term is what they share.
     */
    private function session(ExamEntry $entry, CarbonImmutable $date): string
    {
        return ($this->isRockAndPop($entry) ? 'rock' : 'classical').'-'.$date->year.'-'.(int) ceil($date->month / 4);
    }

    private function isRockAndPop(ExamEntry $entry): bool
    {
        return str_contains(mb_strtolower("{$entry->subject_area} {$entry->order->subject_area}"), 'rock');
    }

    /** Digital or face-to-face, which are paid differently, and which session a face-to-face pupil counts in. */
    private function typeLabel(ExamEntry $entry, ?string $method): string
    {
        return match ($method) {
            'digital' => 'Digital',
            'face_to_face' => 'Face-to-face, '.($this->isRockAndPop($entry) ? 'Rock & Pop' : 'Classical & Jazz'),
            default => 'Not known',
        };
    }

    private function method(ExamEntry $entry): ?string
    {
        $method = mb_strtolower(trim((string) ($entry->delivery_method ?: $entry->order->delivery_method)));

        return match (true) {
            str_contains($method, 'digital') => 'digital',
            in_array($method, ['default', 'f2f'], true), str_starts_with($method, 'face') => 'face_to_face',
            default => null,
        };
    }

    private function isMusic(ExamEntry $entry): bool
    {
        return preg_match(self::NOT_MUSIC, "{$entry->delivery_method} {$entry->subject_area} {$entry->order->delivery_method} {$entry->order->subject_area}") !== 1;
    }
}
