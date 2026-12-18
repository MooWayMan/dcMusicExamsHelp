<?php

// tests/Feature/Admin/ClaudeJobsTest.php
//
// /admin/claude-jobs lists Paul's Claude scheduled tasks and starts one on
// request through Claude's "fire" endpoint. The token is stored encrypted,
// never served to the page, and jobs only start from the live site.

use App\Models\ClaudeJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Paul Sheridan']);
});

function claudeJobPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Prize claims',
        'description' => 'Ticks Claimed for winners who replied.',
        'schedule_label' => 'Thursdays 18:54',
        'trigger' => 'https://api.anthropic.com/v1/claude_code/routines/trig_012xpUN4XaJb1yyHSrpfzCh3/fire',
        'token' => 'sk-ant-oat01-secret',
    ], $overrides);
}

function claudeJobMake(array $overrides = []): ClaudeJob
{
    return ClaudeJob::create(array_merge([
        'name' => 'Prize claims',
        'trigger_id' => 'trig_012xpUN4XaJb1yyHSrpfzCh3',
        'token' => 'sk-ant-oat01-secret',
    ], $overrides));
}

it('adds a job from the URL Claude shows, keeping only the task id and an encrypted token', function (): void {
    $this->actingAs($this->admin)->post('/admin/claude-jobs', claudeJobPayload())->assertRedirect();

    $job = ClaudeJob::first();

    expect($job->trigger_id)->toBe('trig_012xpUN4XaJb1yyHSrpfzCh3')
        ->and($job->token)->toBe('sk-ant-oat01-secret')
        ->and(DB::table('claude_jobs')->value('token'))->not->toContain('sk-ant-oat01-secret');
});

it('serves every saved field back to the page, and never the token', function (): void {
    $this->actingAs($this->admin)->post('/admin/claude-jobs', claudeJobPayload())->assertRedirect();

    $this->get('/admin/claude-jobs')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/ClaudeJobs/Index')
            ->where('jobs.0.name', 'Prize claims')
            ->where('jobs.0.description', 'Ticks Claimed for winners who replied.')
            ->where('jobs.0.schedule_label', 'Thursdays 18:54')
            ->where('jobs.0.trigger_id', 'trig_012xpUN4XaJb1yyHSrpfzCh3')
            ->where('jobs.0.has_token', true)
            ->missing('jobs.0.token')
            ->where('canStart', false));
});

it('keeps the saved token when an edit leaves the token box blank', function (): void {
    $job = claudeJobMake();

    $this->actingAs($this->admin)
        ->put("/admin/claude-jobs/{$job->id}", claudeJobPayload(['name' => 'Prize claims (weekly)', 'token' => '']))
        ->assertRedirect();

    expect($job->fresh()->name)->toBe('Prize claims (weekly)')
        ->and($job->fresh()->token)->toBe('sk-ant-oat01-secret');
});

it('refuses a URL with no task id in it, and a task already on the page', function (): void {
    $this->actingAs($this->admin)
        ->post('/admin/claude-jobs', claudeJobPayload(['trigger' => 'https://claude.ai/code']))
        ->assertSessionHasErrors('trigger');

    claudeJobMake();

    $this->post('/admin/claude-jobs', claudeJobPayload())->assertSessionHasErrors('trigger');

    expect(ClaudeJob::count())->toBe(1);
});

it('starts the task through Claude and records the session link', function (): void {
    config(['services.claude_jobs.enabled' => true]);
    Http::fake(['api.anthropic.com/*' => Http::response([
        'type' => 'routine_fire',
        'claude_code_session_id' => 'session_01ABC',
        'claude_code_session_url' => 'https://claude.ai/code/session_01ABC',
    ])]);
    $job = claudeJobMake();

    $this->actingAs($this->admin)
        ->postJson("/admin/claude-jobs/{$job->id}/start")
        ->assertOk()
        ->assertJson(['ok' => true, 'session_url' => 'https://claude.ai/code/session_01ABC']);

    Http::assertSent(fn ($request) => $request->url() === 'https://api.anthropic.com/v1/claude_code/routines/trig_012xpUN4XaJb1yyHSrpfzCh3/fire'
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer sk-ant-oat01-secret')
        && $request->hasHeader('anthropic-version', '2026-10-21'));

    $this->get('/admin/claude-jobs')
        ->assertInertia(fn ($page) => $page
            ->where('jobs.0.last_session_url', 'https://claude.ai/code/session_01ABC')
            ->where('jobs.0.last_started_by', 'Paul Sheridan')
            ->where('jobs.0.last_error', null));
});

it('says plainly when Claude refuses the token, and records it', function (): void {
    config(['services.claude_jobs.enabled' => true]);
    Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'bad']], 401)]);
    $job = claudeJobMake();

    $this->actingAs($this->admin)
        ->postJson("/admin/claude-jobs/{$job->id}/start")
        ->assertOk()
        ->assertJson(['ok' => false, 'session_url' => null]);

    expect($job->fresh()->last_error)->toContain("didn't accept the token");
});

it('never calls Claude from anywhere but the live site', function (): void {
    config(['services.claude_jobs.enabled' => false]);
    Http::fake();
    $job = claudeJobMake();

    $this->actingAs($this->admin)
        ->postJson("/admin/claude-jobs/{$job->id}/start")
        ->assertJson(['ok' => false, 'message' => 'Jobs only start from the live site.']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'claude_code/routines'));
    expect($job->fresh()->last_started_at)->toBeNull();
});

it('lists a job that has no token yet, and will not start it until one is pasted in', function (): void {
    config(['services.claude_jobs.enabled' => true]);
    Http::fake();
    $job = claudeJobMake(['token' => null]);

    $this->actingAs($this->admin)
        ->get('/admin/claude-jobs')
        ->assertInertia(fn ($page) => $page->where('jobs.0.has_token', false));

    $this->postJson("/admin/claude-jobs/{$job->id}/start")
        ->assertJson(['ok' => false]);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'claude_code/routines'));

    $this->put("/admin/claude-jobs/{$job->id}", claudeJobPayload(['token' => '']))
        ->assertSessionHasErrors('token');

    $this->put("/admin/claude-jobs/{$job->id}", claudeJobPayload(['token' => 'sk-ant-oat01-new']))
        ->assertRedirect();

    expect($job->fresh()->token)->toBe('sk-ant-oat01-new');
});

it('takes a job off the page', function (): void {
    $job = claudeJobMake();

    $this->actingAs($this->admin)->delete("/admin/claude-jobs/{$job->id}")->assertRedirect();

    expect(ClaudeJob::count())->toBe(0);
});

it('keeps the Claude Jobs page from anyone signed out', function (): void {
    $this->get('/admin/claude-jobs')->assertRedirect('/login');
    $this->postJson('/admin/claude-jobs/1/start')->assertUnauthorized();
});

it('calls the Claude fire endpoint from one place only', function (): void {
    expect(guardOffenders('/services\.claude_jobs\.fire_url/', ['app/Services/ClaudeJobs.php']))->toBe([]);
});
