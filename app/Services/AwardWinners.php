<?php

// app/Services/AwardWinners.php

namespace App\Services;

use App\Models\TopScorerPublication;
use App\Support\QuarterLabel;
use Carbon\CarbonInterface;

/**
 * Every finished quarter against every award, for the admin Award Winners
 * table. A cell is one of three things:
 *
 *   won      — the winners' names (a tie lists them all)
 *   none     — the awards were published, but nobody reached that band
 *   not_done — the draw was never run, or the awards never published
 *
 * Winners come from PrizeLedger::awards(), the same list the Prizes page
 * reads, so the two pages cannot disagree about who won.
 *
 * Rows run from the first quarter anything was recorded to the last quarter
 * that has finished, newest first. The quarter in progress is left off: its
 * draw cannot have happened yet, so a row of lines would say nothing.
 */
class AwardWinners
{
    /**
     * How a quarter's card lays the awards out: three columns, each with a
     * short label per award. Every key here is a PrizeLedger::AWARDS key, and
     * AwardWinnersTest fails if the two lists ever stop matching.
     */
    public const GROUPS = [
        'Draws' => ['student_draw' => 'Student', 'teacher_draw' => 'Teacher'],
        'Initial–5' => ['initial_5_distinction' => 'Showstopper', 'initial_5_merit' => 'Centre Stage'],
        'Grades 6–8' => ['6_8_distinction' => 'Showstopper', '6_8_merit' => 'Centre Stage'],
    ];

    public function __construct(private PrizeLedger $ledger) {}

    /**
     * @return array{groups: list<array{title: string, awards: list<array{key: string, label: string}>}>, rows: list<array<string, mixed>>}
     */
    public function table(?CarbonInterface $today = null): array
    {
        $today ??= now();

        $winners = $this->ledger->awards()
            ->groupBy(fn (array $a) => self::cellKey($a['year'], $a['quarter'], $a['award_key']));

        $published = TopScorerPublication::query()
            ->get(['quarter', 'year'])
            ->mapWithKeys(fn (TopScorerPublication $p) => [self::quarterIndex((int) $p->year, (int) $p->quarter) => true]);

        $recorded = $winners->flatten(1)
            ->map(fn (array $a) => self::quarterIndex($a['year'], $a['quarter']))
            ->concat($published->keys());

        $groups = collect(self::GROUPS)
            ->map(fn (array $awards, string $title) => [
                'title' => $title,
                'awards' => collect($awards)->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])->values()->all(),
            ])
            ->values()
            ->all();

        if ($recorded->isEmpty()) {
            return ['groups' => $groups, 'rows' => []];
        }

        $lastFinished = self::quarterIndex((int) $today->year, (int) ceil($today->month / 3)) - 1;
        $first = $recorded->min();
        $last = max($lastFinished, $recorded->max());

        $rows = [];

        for ($index = $last; $index >= $first; $index--) {
            $year = intdiv($index, 4);
            $quarter = $index % 4 + 1;

            $row = [
                'id' => "{$year}-{$quarter}",
                'quarter' => $quarter,
                'year' => $year,
                'quarter_label' => QuarterLabel::for($quarter, $year),
            ];

            foreach (array_keys(PrizeLedger::AWARDS) as $awardKey) {
                $names = $winners->get(self::cellKey($year, $quarter, $awardKey), collect())
                    ->pluck('winner')
                    ->values()
                    ->all();

                $isDraw = str_ends_with($awardKey, '_draw');

                $row[$awardKey] = [
                    'state' => match (true) {
                        $names !== [] => 'won',
                        ! $isDraw && $published->has($index) => 'none',
                        default => 'not_done',
                    },
                    'names' => $names,
                ];
            }

            $rows[] = $row;
        }

        return ['groups' => $groups, 'rows' => $rows];
    }

    private static function quarterIndex(int $year, int $quarter): int
    {
        return $year * 4 + $quarter - 1;
    }

    private static function cellKey(int $year, int $quarter, string $awardKey): string
    {
        return "{$year}|{$quarter}|{$awardKey}";
    }
}
