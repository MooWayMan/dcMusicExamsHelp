<?php

// tests/Feature/Admin/PrizesPopupTest.php
//
// On /admin/prizes a tick opens that prize's popup, every tick in it saves at
// once, and the list is fetched again only when the popup closes. These tests
// cover the server half (several ticks land, then the row is served once in
// its final place) and that the page reloads its list from one place only.

use App\Models\PrizeDraw;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin']);

    PrizeDraw::create([
        'type' => 'student', 'quarter' => 2, 'year' => 2026,
        'winner_name' => 'Sophia Allen', 'total_tickets' => 10, 'drawn_by' => $this->admin->id,
    ]);
});

function prizesPopupTick(string $step, bool $value): array
{
    return [
        'quarter' => 2,
        'year' => 2026,
        'award_key' => 'student_draw',
        'winner_full_name' => 'Sophia Allen',
        'step' => $step,
        'value' => $value,
    ];
}

it('serves a catch-up made in the popup as one finished row', function (): void {
    $this->actingAs($this->admin);

    foreach (['sent', 'claimed', 'bought', 'card_sent'] as $step) {
        $this->postJson('/admin/quarter-end/toggle-workflow', prizesPopupTick($step, true))->assertOk();
    }

    $this->postJson('/admin/prizes/choice', [
        'quarter' => 2, 'year' => 2026, 'award_key' => 'student_draw',
        'winner_full_name' => 'Sophia Allen', 'prize_choice' => 'Amazon voucher',
    ])->assertOk();

    $this->get('/admin/prizes')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('prizes', 1)
            ->where('prizes.0.winner', 'Sophia Allen')
            ->where('prizes.0.stage', 'not_used')
            ->where('prizes.0.status.claimed', true)
            ->where('prizes.0.status.bought', true)
            ->where('prizes.0.status.card_sent', true)
            ->where('prizes.0.status.used', false)
            ->where('prizes.0.choice', 'Amazon voucher'));
});

it('leaves no trace of a wrong click unticked in the popup', function (): void {
    $this->actingAs($this->admin);

    $this->postJson('/admin/quarter-end/toggle-workflow', prizesPopupTick('sent', true))->assertOk();
    $this->postJson('/admin/quarter-end/toggle-workflow', prizesPopupTick('bought', true))->assertOk();
    $this->postJson('/admin/quarter-end/toggle-workflow', prizesPopupTick('bought', false))->assertOk();

    $this->get('/admin/prizes')
        ->assertInertia(fn ($page) => $page
            ->where('prizes.0.stage', 'waiting_for_claim')
            ->where('prizes.0.status.bought', false));
});

it('fetches the prizes list again only when the popup closes', function (): void {
    $page = guardSources()['resources/js/pages/admin/Prizes/Index.vue'];

    expect(substr_count($page, 'router.reload('))->toBe(1)
        ->and($page)->toContain('@closed="onPopupClosed"');
});
