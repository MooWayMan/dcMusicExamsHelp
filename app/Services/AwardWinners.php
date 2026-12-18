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
 *   won      — the winners (a tie lists them all), each with where their
 *              prize has got to and what they asked for
 *   none     — the awards were published, but nobody reached that band
 *   not_done — the draw was never run, or the awards never published
 *
 * Winners and their progress come from PrizeLedger::rows(), the same list
 * the Prizes page reads, so the two pages cannot disagree.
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

        $progress = $this->ledger->rows($today)->keyBy('id');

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
                $people = $winners->get(self::cellKey($year, $quarter, $awardKey), collect())
                    ->map(function (array $a) use ($progress) {
                        $p = $progress->get(PrizeLedger::prizeId($a['quarter'], $a['year'], $a['award_key'], $a['winner']));

                        return [
                            'name' => $a['winner'],
                            'stage_label' => $p['stage_label'],
                            'needs_paul' => $p['needs_paul'],
                            'choice' => $p['choice'],
                        ];
                    })
                    ->values()
                    ->all();

                $isDraw = str_ends_with($awardKey, '_draw');

                $row[$awardKey] = [
                    'state' => match (true) {
                        $people !== [] => 'won',
                        ! $isDraw && $published->has($index) => 'none',
                        default => 'not_done',
                    },
                    'winners' => $people,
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
