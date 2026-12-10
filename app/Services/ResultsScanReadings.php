<?php

// app/Services/ResultsScanReadings.php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Where a page being read on /admin/results-scan waits for its answer.
 *
 * Reading one handwritten page can take longer than Laravel Cloud lets a web
 * request stay open (it answered 504, 10 Dec 2026). So the upload request only
 * hands back a ticket, the reading runs after that reply has gone
 * (App\Jobs\ReadResultsScanPage, dispatched after the response, no worker),
 * and the page asks about the ticket every few seconds.
 *
 * Kept in the cache for 30 minutes: it is a hand-off, not a record. Nothing
 * here touches exam entries; Import is still the only write.
 */
class ResultsScanReadings
{
    private const MINUTES = 30;

    public function start(): string
    {
        $token = (string) Str::uuid();
        $this->put($token, ['status' => 'reading']);

        return $token;
    }

    /** @param  array<int, array<string, mixed>>  $candidates */
    public function done(string $token, array $candidates): void
    {
        $this->put($token, ['status' => 'done', 'candidates' => $candidates, 'count' => count($candidates)]);
    }

    public function failed(string $token, string $error): void
    {
        $this->put($token, ['status' => 'failed', 'error' => $error]);
    }

    /** @return array<string, mixed>|null */
    public function find(string $token): ?array
    {
        $reading = Cache::get($this->key($token));

        return is_array($reading) ? $reading : null;
    }

    /** @param  array<string, mixed>  $reading */
    private function put(string $token, array $reading): void
    {
        Cache::put($this->key($token), $reading, now()->addMinutes(self::MINUTES));
    }

    private function key(string $token): string
    {
        return 'results-scan-reading:'.$token;
    }
}
