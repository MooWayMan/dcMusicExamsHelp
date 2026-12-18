<?php

// app/Http/Controllers/Admin/ClaudeJobController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClaudeJob;
use App\Services\ClaudeJobs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClaudeJobController extends Controller
{
    public function index(ClaudeJobs $jobs): Response
    {
        return Inertia::render('admin/ClaudeJobs/Index', [
            'jobs' => $jobs->rows(),
            'canStart' => (bool) config('services.claude_jobs.enabled'),
        ]);
    }

    public function store(Request $request, ClaudeJobs $jobs): RedirectResponse
    {
        $jobs->save($this->validated($request));

        return back();
    }

    public function update(Request $request, ClaudeJob $claudeJob, ClaudeJobs $jobs): RedirectResponse
    {
        $jobs->save($this->validated($request, $claudeJob), $claudeJob);

        return back();
    }

    public function destroy(ClaudeJob $claudeJob): RedirectResponse
    {
        $claudeJob->delete();

        return back();
    }

    public function start(Request $request, ClaudeJob $claudeJob, ClaudeJobs $jobs): JsonResponse
    {
        return response()->json($jobs->start($claudeJob, $request->user()));
    }

    /**
     * @return array{name: string, description?: string|null, schedule_label?: string|null, trigger: string, token?: string|null}
     */
    private function validated(Request $request, ?ClaudeJob $job = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'schedule_label' => 'nullable|string|max:100',
            'trigger' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) use ($job) {
                    $id = ClaudeJob::triggerIdFrom(is_string($value) ? $value : null);

                    if ($id === null) {
                        $fail('Paste the URL Claude shows with the token (it has trig_ in it).');
                    } elseif (ClaudeJob::where('trigger_id', $id)->when($job, fn ($q) => $q->whereKeyNot($job->id))->exists()) {
                        $fail('That task is already on this page.');
                    }
                },
            ],
            // Required until the job has a token; after that a blank box keeps it.
            'token' => [$job?->token !== null ? 'nullable' : 'required', 'string', 'max:500'],
        ]);

        return $data;
    }
}
