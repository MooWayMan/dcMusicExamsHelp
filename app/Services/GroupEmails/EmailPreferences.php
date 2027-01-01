<?php

// app/Services/GroupEmails/EmailPreferences.php

namespace App\Services\GroupEmails;

use App\Jobs\SyncSubscriberToHubSpot;
use App\Models\Subscriber;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Stopping and restarting group emails, one stream at a time, and the links
 * in each email that do it. The links are signed, so one person's can't be
 * changed into another's, and they never run out.
 */
class EmailPreferences
{
    /** How someone can have told Paul they'd like news. Saved as the proof, with the date. */
    public const TOLD_PAUL = [
        'in_person' => 'In person',
        'phone' => 'By phone',
        'message' => 'By email or text',
    ];

    public function __construct(private Audience $audience) {}

    public function pageUrl(Subscriber $subscriber, string $stream): string
    {
        return URL::signedRoute('group-email-choices.show', ['subscriber' => $subscriber->id, 'stream' => $stream]);
    }

    /** Where a mail app's own Unsubscribe button posts to (RFC 8058). */
    public function oneClickUrl(Subscriber $subscriber, string $stream): string
    {
        return URL::signedRoute('group-email-choices.one-click', ['subscriber' => $subscriber->id, 'stream' => $stream]);
    }

    /** @return array<string, bool> stream => still getting it */
    public function current(Subscriber $subscriber): array
    {
        return collect(Audience::STREAMS)
            ->map(fn (string $label, string $stream) => $this->audience->mayReceive($subscriber, $stream))
            ->all();
    }

    public function stop(Subscriber $subscriber, string $stream): void
    {
        $this->turnOff($subscriber, $stream);
        $this->save($subscriber);
    }

    public function stopEverything(Subscriber $subscriber): void
    {
        foreach (array_keys(Audience::STREAMS) as $stream) {
            $this->turnOff($subscriber, $stream);
        }

        $subscriber->unsubscribed_at ??= now();
        $this->save($subscriber);
    }

    /** They asked for it back themselves, which for news is a new yes. */
    public function start(Subscriber $subscriber, string $stream): void
    {
        if ($subscriber->unsubscribed_at) {
            // Coming back to one stream must not bring the other back with it.
            foreach (array_keys(Audience::STREAMS) as $each) {
                $this->turnOff($subscriber, $each);
            }

            $subscriber->unsubscribed_at = null;
        }

        if ($stream === Audience::NEWS) {
            $subscriber->sayYesToNews();
        } else {
            $subscriber->service_opted_out_at = null;
            $subscriber->addToExamUpdates();
        }

        $this->save($subscriber);
    }

    /** They told Paul yes. It never overrides someone who said no here themselves. */
    public function toldPaul(Subscriber $subscriber, string $how): void
    {
        if (! $this->canBeToldYes($subscriber)) {
            throw ValidationException::withMessages(['how' => 'They said no to these emails themselves, so only they can turn them back on.']);
        }

        $subscriber->sayYesToNews(how: $how);
        $this->save($subscriber);
    }

    public function canBeToldYes(Subscriber $subscriber): bool
    {
        return ! $subscriber->unsubscribed_at && ! $subscriber->news_stopped_at;
    }

    private function turnOff(Subscriber $subscriber, string $stream): void
    {
        if ($stream === Audience::NEWS) {
            $subscriber->stopNews();
        } else {
            $subscriber->service_opted_out_at ??= now();
        }
    }

    private function save(Subscriber $subscriber): void
    {
        $subscriber->save();

        SyncSubscriberToHubSpot::dispatchAfterResponse($subscriber);
    }
}
