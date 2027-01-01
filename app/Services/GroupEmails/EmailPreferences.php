<?php

// app/Services/GroupEmails/EmailPreferences.php

namespace App\Services\GroupEmails;

use App\Jobs\SyncSubscriberToHubSpot;
use App\Models\ExamContact;
use App\Models\Subscriber;
use Illuminate\Support\Collection;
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

    /**
     * Takes back a yes Paul wrote down by mistake. They go back to having
     * given no answer, not to a no. A yes they gave themselves isn't his to undo.
     */
    public function undoToldPaul(Subscriber $subscriber): void
    {
        if (! $subscriber->marketing_consent_how) {
            throw ValidationException::withMessages(['how' => 'They said yes themselves, so only they can change it.']);
        }

        $subscriber->forgetNewsAnswer();
        $this->save($subscriber);
    }

    /**
     * People Paul knows from exam bookings whose address isn't on any email
     * list. Pupils are left out, and so is anyone who stopped the emails at
     * another address of theirs.
     *
     * @return Collection<int, ExamContact>
     */
    public function contactsNotListed(): Collection
    {
        $listed = Subscriber::all()->keyBy(fn (Subscriber $s) => mb_strtolower(trim($s->email)));

        return ExamContact::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->withType(['teacher', 'school_admin', 'parent'])
            ->with('emails')
            ->orderBy('id')
            ->get()
            ->reject(fn (ExamContact $c) => $listed->has(mb_strtolower(trim($c->email)))
                || $c->emails->contains(fn ($e) => ($s = $listed->get(mb_strtolower(trim($e->email)))) && ! $this->canBeToldYes($s)))
            ->unique(fn (ExamContact $c) => mb_strtolower(trim($c->email)))
            ->values();
    }

    /** One of those people told Paul yes, so their booking address goes on the list. */
    public function contactToldPaul(ExamContact $contact, string $how): Subscriber
    {
        if (! $this->contactsNotListed()->contains('id', $contact->id)) {
            throw ValidationException::withMessages(['how' => 'They’re on the lists already, or have stopped these emails themselves. Refresh the page and look them up.']);
        }

        $subscriber = new Subscriber([
            'name' => $contact->name,
            'email' => mb_strtolower(trim($contact->email)),
            'role' => array_intersect(['teacher', 'school_admin'], $contact->types) ? 'teacher' : 'parent',
            'source' => 'exam_contact',
            'subscribed_at' => now(),
        ]);

        $this->toldPaul($subscriber, $how);

        return $subscriber;
    }

    /** Someone typed in by hand. An address the site already knows keeps its own record. */
    public function newPersonToldPaul(string $name, string $email, string $role, string $how): Subscriber
    {
        $email = mb_strtolower(trim($email));
        $subscriber = Subscriber::whereRaw('lower(trim(email)) = ?', [$email])->first();

        if ($subscriber?->bounced_at) {
            throw ValidationException::withMessages(['email' => 'That address is down as not working. Find them on this page and press “It works now” first.']);
        }

        if ($subscriber?->marketing_consent_at && ! $subscriber->unsubscribed_at) {
            throw ValidationException::withMessages(['email' => 'They’re already OK to email.']);
        }

        $subscriber ??= new Subscriber([
            'name' => trim($name),
            'email' => $email,
            'role' => in_array($role, ['anyone', 'unknown'], true) ? null : $role,
            'source' => 'added_by_hand',
            'subscribed_at' => now(),
        ]);

        $this->toldPaul($subscriber, $how);

        return $subscriber;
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
