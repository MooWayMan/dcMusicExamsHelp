<?php

// tests/Feature/Admin/PrizeChoiceTest.php
//
// The Choice box on /admin/prizes records what a winner asked for when they
// claimed ("Amazon voucher"). It is saved on the same prize_workflow row as the
// tick boxes, served back to the Prizes page and shown on Award Winners.

use App\Models\PrizeDraw;
use App\Models\PrizeWorkflow;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function prizeChoicePayload(array $overrides = []): array
{
    return array_merge([
        'quarter' => 3,
        'year' => 2026,
        'award_key' => 'student_draw',
        'winner_full_name' => 'Sarah Bearon',
        'prize_choice' => 'Amazon voucher',
    ], $overrides);
}

it('requires authentication to save a choice', function (): void {
    $this->postJson('/admin/prizes/choice', prizeChoicePayload())->assertUnauthorized();
});

it('saves the choice on the winner row the tick boxes use, without touching the ticks', function (): void {
    PrizeWorkflow::create([
        'quarter' => 3, 'year' => 2026, 'award_key' => 'student_draw',
        'winner_full_name' => 'Sarah Bearon', 'sent' => true, 'claimed' => true,
    ]);

    $this->actingAs($this->admin)
        ->postJson('/admin/prizes/choice', prizeChoicePayload(['prize_choice' => '  Amazon voucher  ']))
        ->assertOk()
        ->assertJson(['prize_choice' => 'Amazon voucher']);

    expect(PrizeWorkflow::count())->toBe(1);

    $row = PrizeWorkflow::first();
    expect($row->prize_choice)->toBe('Amazon voucher')
        ->and($row->sent)->toBeTrue()
        ->and($row->claimed)->toBeTrue()
        ->and($row->updated_by)->toBe($this->admin->id);
});

it('creates the row when nothing has been ticked for that winner yet', function (): void {
    $this->actingAs($this->admin)->postJson('/admin/prizes/choice', prizeChoicePayload())->assertOk();

    expect(PrizeWorkflow::first()->prize_choice)->toBe('Amazon voucher')
        ->and(PrizeWorkflow::first()->sent)->toBeFalse();
});

it('clears the choice when the box is emptied', function (): void {
    $this->actingAs($this->admin)->postJson('/admin/prizes/choice', prizeChoicePayload())->assertOk();
    $this->postJson('/admin/prizes/choice', prizeChoicePayload(['prize_choice' => '']))
        ->assertOk()
        ->assertJson(['prize_choice' => null]);

    expect(PrizeWorkflow::first()->prize_choice)->toBeNull();
});

it('refuses a choice that is too long or an unknown prize', function (): void {
    $this->actingAs($this->admin)
        ->postJson('/admin/prizes/choice', prizeChoicePayload(['prize_choice' => str_repeat('a', PrizeWorkflow::CHOICE_MAX + 1)]))
        ->assertUnprocessable();

    $this->postJson('/admin/prizes/choice', prizeChoicePayload(['award_key' => 'made_up']))
        ->assertUnprocessable();

    expect(PrizeWorkflow::count())->toBe(0);
});

it('round-trips the choice back onto the Prizes page', function (): void {
    PrizeDraw::create([
        'type' => 'student', 'quarter' => 3, 'year' => 2026,
        'winner_name' => 'Sarah Bearon', 'total_tickets' => 10, 'drawn_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)->postJson('/admin/prizes/choice', prizeChoicePayload())->assertOk();

    $this->get('/admin/prizes')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('prizes.0.winner', 'Sarah Bearon')
            ->where('prizes.0.choice', 'Amazon voucher'));
});

it('posts prize choices from one component only', function (): void {
    expect(guardOffenders("#fetch\\('/admin/prizes/choice'#", [
        'resources/js/components/PrizeChoiceInput.vue',
    ]))->toBe([]);
});

it('finds a winner row in one place only', function (): void {
    expect(guardOffenders('/PrizeWorkflow::(firstOrNew|firstOrCreate|updateOrCreate)\(/', []))->toBe([]);
});
