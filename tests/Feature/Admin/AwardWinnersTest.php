<?php

// tests/Feature/Admin/AwardWinnersTest.php
//
// /admin/award-winners shows every finished quarter against every award, so
// Paul can see what has been done without stepping through Quarter End's
// dropdown. A cell names the winners, says "none" when the awards were
// published and nobody reached the band, or is "not_done".

use App\Models\PrizeDraw;
use App\Models\TopScorerPublication;
use App\Models\User;
use App\Services\AwardWinners;
use App\Services\PrizeLedger;
use Illuminate\Support\Carbon;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function awardWinnersDraw(string $type, int $quarter, int $year, string $winner, int $by): void
{
    PrizeDraw::create([
        'type' => $type,
        'quarter' => $quarter,
        'year' => $year,
        'winner_name' => $winner,
        'total_tickets' => 10,
        'drawn_by' => $by,
    ]);
}

function awardWinnersPublish(int $quarter, int $year, array $winners, int $by): void
{
    TopScorerPublication::create([
        'quarter' => $quarter,
        'year' => $year,
        'winners' => array_replace_recursive([
            'initial_5' => ['distinction' => [], 'merit' => []],
            '6_8' => ['distinction' => [], 'merit' => []],
        ], $winners),
        'finalised_with_pending' => false,
        'pending_count' => 0,
        'published_by' => $by,
        'published_at' => Carbon::create($year, $quarter * 3, 28)->addWeek(),
    ]);
}

function awardWinnersRows(string $today = '2026-11-29'): array
{
    return collect(app(AwardWinners::class)->table(Carbon::parse($today))['rows'])->keyBy('id')->all();
}

it('names the winners, says when nobody qualified, and draws a line where a quarter was not done', function (): void {
    awardWinnersDraw('student', 1, 2026, 'Thomas Gander', $this->admin->id);
    awardWinnersDraw('teacher', 1, 2026, 'Jenny Capstick', $this->admin->id);
    awardWinnersPublish(1, 2026, [
        'initial_5' => ['distinction' => [
            ['name' => 'Anna M', 'full_name' => 'Anna Martin'],
            ['name' => 'Maya P', 'full_name' => 'Maya Parkinson'],
        ]],
        '6_8' => ['distinction' => [['name' => 'Seth B', 'full_name' => 'Seth Barraclough']]],
    ], $this->admin->id);
    awardWinnersDraw('student', 2, 2026, 'Isabella White', $this->admin->id);

    $rows = awardWinnersRows();

    expect(array_keys($rows))->toBe(['2026-3', '2026-2', '2026-1'])
        ->and($rows['2026-1']['quarter_label'])->toBe('1st Quarter 2026')
        ->and($rows['2026-1']['initial_5_distinction'])->toBe(['state' => 'won', 'names' => ['Anna Martin', 'Maya Parkinson']])
        ->and($rows['2026-1']['6_8_distinction'])->toBe(['state' => 'won', 'names' => ['Seth Barraclough']])
        ->and($rows['2026-1']['teacher_draw'])->toBe(['state' => 'won', 'names' => ['Jenny Capstick']])
        ->and($rows['2026-1']['6_8_merit'])->toBe(['state' => 'none', 'names' => []])
        ->and($rows['2026-2']['student_draw'])->toBe(['state' => 'won', 'names' => ['Isabella White']])
        ->and($rows['2026-2']['teacher_draw']['state'])->toBe('not_done')
        ->and($rows['2026-2']['initial_5_distinction']['state'])->toBe('not_done');

    foreach (array_keys(PrizeLedger::AWARDS) as $award) {
        expect($rows['2026-3'][$award])->toBe(['state' => 'not_done', 'names' => []]);
    }
});

it('leaves off the quarter still in progress, and runs across a new year', function (): void {
    awardWinnersDraw('student', 4, 2025, 'Early Winner', $this->admin->id);

    expect(array_keys(awardWinnersRows('2026-08-01')))->toBe(['2026-2', '2026-1', '2025-4']);
});

it('is empty before anything has been recorded', function (): void {
    expect(app(AwardWinners::class)->table(Carbon::parse('2026-11-29'))['rows'])->toBe([]);
});

it('lays out every award exactly once, in the shared order', function (): void {
    $keys = collect(app(AwardWinners::class)->table()['groups'])->flatMap(fn ($g) => collect($g['awards'])->pluck('key'))->all();

    expect($keys)->toBe(array_keys(PrizeLedger::AWARDS));
});

it('shows exactly the winners the Prizes page lists', function (): void {
    awardWinnersDraw('student', 3, 2026, 'Jim Hazell', $this->admin->id);
    awardWinnersPublish(3, 2026, [
        'initial_5' => ['merit' => [['name' => 'Mia M', 'full_name' => 'Mia Mason']]],
    ], $this->admin->id);

    $rows = awardWinnersRows();
    $ledger = app(PrizeLedger::class)->rows(Carbon::parse('2026-11-29'));

    expect($ledger)->toHaveCount(2);

    foreach ($ledger as $prize) {
        expect($rows["{$prize['year']}-{$prize['quarter']}"][$prize['award_key']]['names'])->toContain($prize['winner']);
    }
});

it('opens for an admin', function (): void {
    $this->actingAs($this->admin)
        ->get('/admin/award-winners')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/AwardWinners/Index')
            ->has('table.groups', count(AwardWinners::GROUPS))
            ->has('table.rows'));
});

it('keeps the Award Winners page from anyone signed out', function (): void {
    $this->get('/admin/award-winners')->assertRedirect('/login');
});

it('reads every draw and every published award in one place only', function (): void {
    expect(guardOffenders('/PrizeDraw::all\(|TopScorerPublication::all\(/', ['app/Services/PrizeLedger.php']))->toBe([]);
});
