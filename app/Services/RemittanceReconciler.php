<?php

// app/Services/RemittanceReconciler.php

namespace App\Services;

use App\Models\ExamEntry;
use App\Models\Order;
use App\Support\Grade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Marks what a Trinity remittance has paid for, from the statement
 * App\Services\RemittanceParser read.
 *
 * Most lines pay a whole order: digital, and Classical & Jazz face-to-face.
 * From December 2026 Trinity pays a MyTrinity Rock & Pop session booking by
 * booking, and we hold the session as one order, so those lines pay for
 * pupils (App\Services\BookingMatcher suggests which). The order itself only
 * counts as paid once every pupil has been.
 */
final class RemittanceReconciler
{
    /** Paul's Trinity account code: used to flag a statement that isn't his. */
    private const ACCOUNT_CODE = '71-120';

    public const DOES_NOT_ADD_UP = 'The amounts read from this PDF don’t add up to Trinity’s total, so nothing can be marked paid. Show it to Claude.';

    public function __construct(private BookingMatcher $matcher) {}

    /**
     * Every line against the orders we hold. Writes nothing.
     *
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function preview(array $parsed): array
    {
        [$whole, $sessions] = $this->split($parsed['rows']);

        $rows = [];
        $sum = 0.0;
        $counts = ['matched' => 0, 'mismatch' => 0, 'already_paid' => 0, 'not_found' => 0];

        foreach ($whole as $row) {
            $orders = $this->orders($row['order_number']);
            $paid = (float) $row['gbp_amount'];
            $expected = $orders->first()?->commission_amount;
            $expected = $expected !== null ? (float) $expected : null;

            $status = match (true) {
                $orders->isEmpty() => 'not_found',
                $orders->every(fn (Order $o) => $o->isPaid()) => 'already_paid',
                $expected !== null && abs($expected - $paid) < 0.01 => 'matched',
                // Payable, but the expected commission is missing or differs
                // from what Trinity paid: worth a human glance.
                default => 'mismatch',
            };

            $counts[$status]++;
            if (in_array($status, ['matched', 'mismatch'], true)) {
                $sum += $paid;
            }

            $rows[] = [
                'order_number' => $row['order_number'],
                'transaction_date' => $row['transaction_date'],
                'description' => $row['description'],
                'paid_amount' => $paid,
                'expected_amount' => $expected,
                'status' => $status,
                'order_id' => $orders->first()?->id,
                'duplicates' => $orders->count() > 1 ? $orders->count() : null,
            ];
        }

        $sessions = array_map(
            fn (string $number) => $this->previewSession($number, $sessions[$number], $parsed['remittance_date']),
            array_keys($sessions),
        );
        $toPay = collect($sessions)->flatMap(fn (array $s) => $s['lines'])->reject(fn (array $l) => $l['already_paid']);
        $sum += $toPay->sum('amount');

        $warnings = [];
        if ($parsed['account_code'] && $parsed['account_code'] !== self::ACCOUNT_CODE) {
            $warnings[] = "Account code on this statement is {$parsed['account_code']}, not your centre ".self::ACCOUNT_CODE.'. Check it is your remittance.';
        }
        if (! $parsed['remittance_date']) {
            $warnings[] = 'Could not read the Remittance Date, so nothing can be marked paid.';
        }
        $addsUp = RemittanceParser::addsUp($parsed['rows'], $parsed['total']);
        if (! $addsUp) {
            $warnings[] = self::DOES_NOT_ADD_UP;
        }
        $empty = array_values(array_filter($sessions, fn (array $s) => $s['pupils'] === []));
        foreach ($empty as $session) {
            $warnings[] = $this->noPupils($session['order_number']);
        }

        return [
            'remittance_date' => $parsed['remittance_date'],
            'account_code' => $parsed['account_code'],
            'recipient_email' => $parsed['recipient_email'],
            'statement_total' => $parsed['total'],
            'matched_sum' => round($sum, 2),
            'counts' => $counts,
            'rows' => $rows,
            'sessions' => $sessions,
            'warnings' => $warnings,
            'can_commit' => $addsUp
                && $parsed['remittance_date'] !== null
                && $empty === []
                && ($counts['matched'] + $counts['mismatch'] + $toPay->count()) > 0,
        ];
    }

    /**
     * Mark it paid. All of it or none of it.
     *
     * @param  array<string, mixed>  $parsed
     * @param  array<int, list<int>>  $matches  the pupils Paul agreed for each booking line, by line key
     * @return array{marked: int, pupils: int, already_paid: int, not_found: list<string>}
     */
    public function commit(array $parsed, array $matches): array
    {
        $date = $parsed['remittance_date'];
        $done = ['marked' => 0, 'pupils' => 0, 'already_paid' => 0, 'not_found' => []];
        [$whole, $sessions] = $this->split($parsed['rows']);

        DB::transaction(function () use ($whole, $sessions, $matches, $date, &$done) {
            foreach ($whole as $row) {
                // No unique constraint on trinity_order_number in prod, so mark
                // every matching row (mirrors orders:mark-paid).
                $orders = $this->orders($row['order_number']);

                if ($orders->isEmpty()) {
                    $done['not_found'][] = $row['order_number'];
                }

                foreach ($orders as $order) {
                    if ($order->isPaid()) {
                        $done['already_paid']++;

                        continue;
                    }

                    // Pupils already paid one by one: this is the rest.
                    $total = round((float) $order->commission_paid_amount + $row['gbp_amount'], 2);
                    $this->markWhole($order, $date, $total);
                    $done['marked']++;
                }
            }

            foreach ($sessions as $number => $lines) {
                $this->commitSession((string) $number, $lines, $matches, $date, $done);
            }
        });

        return $done;
    }

    /**
     * The lines that pay a whole order (added together when an order has more
     * than one), and those that pay for bookings in a session we hold, by
     * session. A booking whose own number we hold is an ordinary order.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{0: list<array<string, mixed>>, 1: array<string, array<int, array<string, mixed>>>}
     */
    private function split(array $rows): array
    {
        $whole = [];
        $sessions = [];

        foreach (array_values($rows) as $key => $row) {
            $session = $row['session_order_number'];

            if ($session !== null && $this->orders($row['order_number'])->isEmpty()) {
                if ($this->orders($session)->isNotEmpty()) {
                    $sessions[$session][$key] = $row;

                    continue;
                }
                $row['order_number'] = $session;
            }

            $number = $row['order_number'];
            if (! isset($whole[$number])) {
                $whole[$number] = ['bookings' => 1] + $row;

                continue;
            }

            $whole[$number]['bookings']++;
            $whole[$number]['gbp_amount'] = round($whole[$number]['gbp_amount'] + $row['gbp_amount'], 2);
            $whole[$number]['description'] = $whole[$number]['bookings'].' bookings';
        }

        return [array_values($whole), $sessions];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function previewSession(string $number, array $lines, ?string $date): array
    {
        $orders = $this->orders($number);
        $pupils = $this->pupils($orders);
        $settled = $orders->every(fn (Order $o) => $o->isPaid());
        $already = $this->alreadyPaid($lines, $pupils, $date);
        $toMatch = $settled ? [] : array_diff_key($lines, $already);

        $suggested = $this->matcher->match(
            array_map(fn (array $l) => ['booking_number' => $l['order_number'], 'pence' => $this->pence($l['gbp_amount'])], $toMatch),
            $pupils->whereNull('commission_paid_at')->map(fn (ExamEntry $e) => [
                'id' => $e->id, 'number' => $e->candidate_number, 'pence' => $this->commissionPence($e),
            ])->values()->all(),
        );

        return [
            'order_number' => $number,
            'order_id' => $orders->first()->id,
            'lines' => array_map(fn (int $key) => [
                'key' => $key,
                'booking_number' => $lines[$key]['order_number'],
                'booked_on' => $lines[$key]['transaction_date'],
                'amount' => (float) $lines[$key]['gbp_amount'],
                'already_paid' => ! isset($toMatch[$key]),
                'entry_ids' => $suggested[$key]['entry_ids'] ?? $already[$key] ?? [],
                'certainty' => $suggested[$key]['certainty'] ?? BookingMatcher::SURE,
            ], array_keys($lines)),
            'pupils' => $pupils->map(fn (ExamEntry $e) => [
                'id' => $e->id,
                'name' => (string) $e->candidate_name,
                'exam' => trim(($e->instrument?->name ?? '').' '.Grade::label($e->grade)),
                'commission' => $this->commissionPence($e) / 100,
                'paid' => $settled || $e->commission_paid_at !== null,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, list<int>>  $matches
     * @param  array<string, mixed>  $done
     */
    private function commitSession(string $number, array $lines, array $matches, string $date, array &$done): void
    {
        $orders = $this->orders($number);
        $pupils = $this->pupils($orders)->keyBy('id');

        if ($pupils->isEmpty()) {
            $this->refuse($this->noPupils($number));
        }
        if ($orders->every(fn (Order $o) => $o->isPaid())) {
            $done['already_paid'] += count($lines);

            return;
        }

        $already = $this->alreadyPaid($lines, $pupils, $date);
        $done['already_paid'] += count($already);
        $used = [];

        foreach (array_diff_key($lines, $already) as $key => $line) {
            $ids = array_values(array_unique(array_map('intval', $matches[$key] ?? [])));

            if ($ids === []) {
                $this->refuse("Choose who booking {$line['order_number']} is for, then try again.");
            }
            foreach ($ids as $id) {
                if (! $pupils->has($id) || $pupils[$id]->commission_paid_at !== null || isset($used[$id])) {
                    $this->refuse("A pupil chosen for booking {$line['order_number']} is already paid, chosen twice or not in this session. Press Preview again.");
                }
                $used[$id] = true;
            }

            foreach ($this->share($line['gbp_amount'], $pupils->only($ids)) as $id => $pence) {
                $pupils[$id]->update([
                    'commission_paid_at' => $date,
                    'commission_paid_amount' => $pence / 100,
                    'commission_booking_number' => $line['order_number'],
                ]);
                $done['pupils']++;
            }
        }

        foreach ($orders as $order) {
            $this->settle($order);
        }
    }

    /** Bring a session's own figures into line with its pupils'. */
    private function settle(Order $order): void
    {
        $entries = $order->examEntries()->get();
        $total = round((float) $entries->sum(fn (ExamEntry $e) => (float) $e->commission_paid_amount), 2);
        $due = $entries->filter(fn (ExamEntry $e) => $e->earnsCommission());

        if ($due->isNotEmpty() && $due->every(fn (ExamEntry $e) => $e->commission_paid_at !== null)) {
            $this->markWhole($order, $due->max('commission_paid_at')->toDateString(), $total);
        } elseif ($total > 0) {
            $order->update(['commission_paid_amount' => $total]);
        }
    }

    private function markWhole(Order $order, string $date, float $amount): void
    {
        $update = ['commission_paid_at' => $date, 'commission_paid_amount' => $amount];

        // Imported without a commission figure: take Trinity's payment as the
        // commission too, or it shows as a paid £0.00 order. A real expected
        // figure is left alone, because that is what shows up a mismatch.
        if (empty((float) $order->commission_amount)) {
            $update['commission_amount'] = $amount;
        }

        $order->update($update);
    }

    /** @return Collection<int, Order> */
    private function orders(string $number): Collection
    {
        return Order::where('trinity_order_number', $number)->orderBy('id')->get();
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return Collection<int, ExamEntry>
     */
    private function pupils(Collection $orders): Collection
    {
        return ExamEntry::with('instrument:id,name')
            ->whereIn('order_id', $orders->pluck('id'))
            ->orderBy('candidate_name')
            ->orderBy('id')
            ->get()
            ->filter(fn (ExamEntry $e) => $e->earnsCommission())
            ->values();
    }

    /**
     * Lines this same remittance has already been used for, with their
     * pupils, so putting a PDF in twice changes nothing.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @param  Collection<int, ExamEntry>  $pupils
     * @return array<int, list<int>>
     */
    private function alreadyPaid(array $lines, Collection $pupils, ?string $date): array
    {
        $paid = $pupils->filter(fn (ExamEntry $e) => $date !== null && $e->commission_paid_at?->toDateString() === $date)
            ->groupBy('commission_booking_number');

        return array_filter(array_map(
            fn (array $line) => $paid->get($line['order_number'], collect())->pluck('id')->all(),
            $lines,
        ));
    }

    /**
     * A booking's payment shared between its pupils: each one's own commission
     * when that adds up, otherwise in proportion, to the penny.
     *
     * @param  Collection<int, ExamEntry>  $pupils
     * @return array<int, int> pence by entry id
     */
    private function share(float $amount, Collection $pupils): array
    {
        $left = $this->pence($amount);
        $weight = $pupils->sum(fn (ExamEntry $e) => $this->commissionPence($e));
        $shares = [];

        foreach ($pupils as $pupil) {
            $own = $this->commissionPence($pupil);
            $shares[$pupil->id] = $weight > 0 ? (int) round($left * $own / $weight) : $left;
            $left -= $shares[$pupil->id];
            $weight -= $own;
        }

        return $shares;
    }

    private function commissionPence(ExamEntry $entry): int
    {
        return (int) round((float) $entry->fee * Order::FACE_TO_FACE_GROSS_PERCENT);
    }

    private function pence(float $pounds): int
    {
        return (int) round($pounds * 100);
    }

    private function noPupils(string $number): string
    {
        return "Order {$number} has no pupils with a fee on the site yet. Import its enrolment list first, then come back to this PDF.";
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
