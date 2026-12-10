<?php

// app/Jobs/ReadResultsScanPage.php

namespace App\Jobs;

use App\Services\ResultsScanReadings;
use App\Services\ResultsScanTranscriber;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

/**
 * Reads one page of a scanned Trinity report and leaves the answer under its
 * ticket (App\Services\ResultsScanReadings) for the Results Scan page to
 * collect.
 *
 * NOT QUEUED, like SyncSubscriberToHubSpot: the controller uses
 * dispatchAfterResponse(), so it runs in the same request after the ticket has
 * gone back to the browser. No request is held open while the page is read,
 * and no queue worker is needed (the worker was removed in Oct 2026 because it
 * kept the database awake). Guarded in ResultsScanTranscribeTest.
 */
class ReadResultsScanPage
{
    use Queueable;

    public function __construct(public string $token, public string $pdfBytes) {}

    public function handle(ResultsScanTranscriber $transcriber, ResultsScanReadings $readings): void
    {
        @set_time_limit(240);

        try {
            $readings->done($this->token, $transcriber->transcribe($this->pdfBytes));
        } catch (RuntimeException $e) {
            $readings->failed($this->token, $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $readings->failed($this->token, 'Something went wrong reading this page.');
        }
    }
}
