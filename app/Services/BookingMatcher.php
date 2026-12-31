<?php

// app/Services/BookingMatcher.php

namespace App\Services;

/**
 * Works out which pupils each line of a MyTrinity Rock & Pop remittance pays
 * for. A line names a booking and an amount, never a pupil. Two things tie
 * them together: the amount is Trinity's commission on the pupils' fees, and
 * the booking's number is made moments after the pupils' own, so the two are
 * close (within about 100,000 on the December 2026 session). A pupil who has
 * sat before keeps an old number, which is close to nothing.
 *
 * Pure: it only suggests. Paul sees every match before anything is saved.
 */
final class BookingMatcher
{
    /** The amount fits and the numbers are close, with no real rival. */
    public const SURE = 'sure';

    /** A likely answer, for Paul to look at. */
    public const CHECK = 'check';

    /** Paul has to choose. */
    public const CHOOSE = 'choose';

    private const CLOSE = 250_000;

    /** How many times closer the best answer must be than the next. */
    private const CLEARLY_CLOSER = 10;

    /** More pupils than this and there are too many combinations to try. */
    private const MOST_PUPILS = 20;

    private const ENOUGH_OPTIONS = 50;

    /**
     * @param  array<int, array{booking_number: string, pence: int}>  $lines  keyed by line
     * @param  list<array{id: int, number: ?string, pence: int}>  $pupils  not paid yet; pence is Trinity's commission on their fee
     * @return array<int, array{entry_ids: list<int>, certainty: string}>
     */
    public function match(array $lines, array $pupils): array
    {
        $free = [];
        foreach ($pupils as $pupil) {
            $free[$pupil['id']] = $pupil;
        }

        $matches = [];

        while ($lines !== []) {
            $found = $this->clearest($lines, $free) ?? $this->likeliest($lines, $free);

            if ($found === null) {
                break;
            }

            [$key, $ids, $certainty] = $found;
            $matches[$key] = ['entry_ids' => $ids, 'certainty' => $certainty];
            unset($lines[$key]);
            $free = array_diff_key($free, array_flip($ids));
        }

        foreach (array_keys($lines) as $key) {
            $matches[$key] = ['entry_ids' => [], 'certainty' => self::CHOOSE];
        }

        ksort($matches);

        return $matches;
    }

    /**
     * The closest match that has no real rival, or null.
     *
     * @return array{0: int, 1: list<int>, 2: string}|null
     */
    private function clearest(array $lines, array $free): ?array
    {
        $clear = [];

        foreach ($lines as $key => $line) {
            $options = $this->options($line, $free, true);
            $best = $options[0] ?? null;

            if ($best && $this->clearlyCloser($best['distance'], $options[1]['distance'] ?? null)) {
                $clear[] = ['key' => $key] + $best;
            }
        }

        if ($clear === []) {
            return null;
        }

        usort($clear, fn (array $a, array $b) => $a['distance'] <=> $b['distance']);
        $winner = array_shift($clear);

        // Two lines after the same pupil: only sure if this one is far closer.
        foreach ($clear as $rival) {
            if (array_intersect($winner['ids'], $rival['ids']) !== []
                && ! $this->clearlyCloser($winner['distance'], $rival['distance'])) {
                return [$winner['key'], $winner['ids'], self::CHECK];
            }
        }

        return [$winner['key'], $winner['ids'], self::SURE];
    }

    /**
     * With nothing clear left: the only pupils the amount fits, or else the
     * nearest single pupil it fits. Null when neither helps.
     *
     * @return array{0: int, 1: list<int>, 2: string}|null
     */
    private function likeliest(array $lines, array $free): ?array
    {
        foreach ($lines as $key => $line) {
            $options = $this->options($line, $free, false);

            if (count($options) === 1) {
                return [$key, $options[0]['ids'], self::CHECK];
            }
        }

        foreach ($lines as $key => $line) {
            $best = $this->options($line, $free, true)[0] ?? null;

            if ($best && count($best['ids']) === 1) {
                return [$key, $best['ids'], self::CHECK];
            }
        }

        return null;
    }

    private function clearlyCloser(int $distance, ?int $next): bool
    {
        return $next === null || max($distance, 1) * self::CLEARLY_CLOSER <= $next;
    }

    /**
     * Every group of pupils whose commission comes to exactly this line's
     * amount, closest first. A group is as far away as its furthest pupil.
     *
     * @param  array{booking_number: string, pence: int}  $line
     * @return list<array{ids: list<int>, distance: int}>
     */
    private function options(array $line, array $free, bool $closeOnly): array
    {
        $pupils = [];
        foreach ($free as $pupil) {
            $distance = $this->distance($line['booking_number'], $pupil['number']);

            if ($pupil['pence'] > 0 && $pupil['pence'] <= $line['pence'] && (! $closeOnly || $distance <= self::CLOSE)) {
                $pupils[] = ['distance' => $distance] + $pupil;
            }
        }

        if (array_sum(array_column($pupils, 'pence')) < $line['pence']) {
            return [];
        }

        usort($pupils, fn (array $a, array $b) => [$a['distance'], $a['id']] <=> [$b['distance'], $b['id']]);
        $pupils = array_slice($pupils, 0, self::MOST_PUPILS);

        $options = [];
        $this->collect($pupils, 0, $line['pence'], [], 0, $options);
        usort($options, fn (array $a, array $b) => $a['distance'] <=> $b['distance']);

        return $options;
    }

    private function collect(array $pupils, int $from, int $left, array $ids, int $distance, array &$options): void
    {
        if ($left === 0) {
            $options[] = ['ids' => $ids, 'distance' => $distance];

            return;
        }

        if ($left > array_sum(array_column(array_slice($pupils, $from), 'pence'))) {
            return;
        }

        for ($i = $from; $i < count($pupils) && count($options) < self::ENOUGH_OPTIONS; $i++) {
            if ($pupils[$i]['pence'] <= $left) {
                $this->collect($pupils, $i + 1, $left - $pupils[$i]['pence'], [...$ids, $pupils[$i]['id']], max($distance, $pupils[$i]['distance']), $options);
            }
        }
    }

    private function distance(string $booking, ?string $pupil): int
    {
        $number = fn (?string $n) => preg_match('/^1-(\d+)$/', trim((string) $n), $m) ? (int) $m[1] : null;
        [$a, $b] = [$number($booking), $number($pupil)];

        return $a === null || $b === null ? PHP_INT_MAX : abs($a - $b);
    }
}
