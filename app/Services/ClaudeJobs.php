<?php

// app/Services/ClaudeJobs.php

namespace App\Services;

use App\Models\ClaudeJob;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Paul's Claude scheduled tasks on /admin/claude-jobs: saving them and
 * starting one now. Starting calls Claude's "fire" endpoint for that task with
 * its own token; the task then runs exactly as it does on its schedule.
 *
 * Only the live site starts jobs (services.claude_jobs.enabled), so a click on
 * staging can never set off a real job.
 */
class ClaudeJobs
{
    /**
     * Every job, as the page shows it. The token is never included.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(): array
    {
        return ClaudeJob::query()
            ->with('startedBy:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (ClaudeJob $job) => [
                'id' => $job->id,
                'name' => $job->name,
                'description' => $job->description,
                'schedule_label' => $job->schedule_label,
                'trigger_id' => $job->trigger_id,
                'has_token' => $job->token !== null,
                'last_started_label' => $job->last_started_at?->timezone('Europe/London')->format('D j M, H:i'),
                'last_started_by' => $job->startedBy?->name,
                'last_session_url' => $job->last_session_url,
                'last_error' => $job->last_error,
            ])
            ->all();
    }

    /**
     * Add a job, or change one. A blank token on an existing job keeps the
     * token it already has.
     *
     * @param  array{name: string, description?: string|null, schedule_label?: string|null, trigger: string, token?: string|null}  $data
     */
    public function save(array $data, ?ClaudeJob $job = null): ClaudeJob
    {
        $job ??= new ClaudeJob;

        $job->name = trim($data['name']);
        $job->description = self::blankToNull($data['description'] ?? null);
        $job->schedule_label = self::blankToNull($data['schedule_label'] ?? null);
        $job->trigger_id = (string) ClaudeJob::triggerIdFrom($data['trigger']);

        $token = trim((string) ($data['token'] ?? ''));
        if ($token !== '') {
            $job->token = $token;
        }

        $job->save();

        return $job;
    }

    /**
     * Start the job now. Records the outcome on the job either way.
     *
     * @return array{ok: bool, message: string, session_url: string|null}
     */
    public function start(ClaudeJob $job, User $by): array
    {
        if (! config('services.claude_jobs.enabled')) {
            return ['ok' => false, 'message' => 'Jobs only start from the live site.', 'session_url' => null];
        }

        if ($job->token === null) {
            return ['ok' => false, 'message' => "This job hasn't got its token yet. Press Edit and paste it in.", 'session_url' => null];
        }

        try {
            $response = Http::withToken($job->token)
                ->withHeaders(['anthropic-version' => config('services.claude_jobs.version')])
                ->acceptJson()
                ->timeout(20)
                ->post(sprintf(config('services.claude_jobs.fire_url'), $job->trigger_id), [
                    'text' => "Started from the musicExams.help Jobs page by {$by->name}.",
                ]);
        } catch (ConnectionException) {
            return $this->record($job, $by, false, "Claude didn't answer. Try again in a minute.");
        }

        if ($response->successful()) {
            return $this->record($job, $by, true, 'Started.', $response->json('claude_code_session_url'));
        }

        $message = match ($response->status()) {
            401 => "Claude didn't accept the token. Make a new one for this task at claude.ai/code/routines and paste it in with Edit.",
            404 => "Claude can't find this task. Check the URL with Edit.",
            403 => "Your Claude account can't start tasks this way.",
            429 => 'This task has been started too often this hour. Try again in '.max(1, (int) ceil(((int) $response->header('Retry-After')) / 60)).' min.',
            400 => 'Claude said: '.($response->json('error.message') ?: 'the request was refused (is the task paused?).'),
            default => "Claude didn't answer properly. Try again in a minute.",
        };

        return $this->record($job, $by, false, $message);
    }

    /**
     * @return array{ok: bool, message: string, session_url: string|null}
     */
    private function record(ClaudeJob $job, User $by, bool $ok, string $message, ?string $sessionUrl = null): array
    {
        $job->last_started_at = now();
        $job->last_started_by = $by->id;
        $job->last_session_url = $ok ? $sessionUrl : null;
        $job->last_error = $ok ? null : $message;
        $job->save();

        return ['ok' => $ok, 'message' => $message, 'session_url' => $job->last_session_url];
    }

    private static function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
