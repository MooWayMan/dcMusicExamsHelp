<?php

// app/Services/GroupEmails/GroupEmailSender.php

namespace App\Services\GroupEmails;

use App\Mail\GroupEmailMessage;
use App\Models\GroupEmail;
use App\Models\GroupEmailRecipient;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Sends a group email, a few people at a time.
 *
 * There is no background worker (removed Oct 2026 to let the database sleep),
 * so the page in admin asks for one batch after another while it is open, and
 * carries on from the same place when it is opened again.
 *
 * Nobody is ever sent the same email twice: each person is claimed in the
 * database before their copy goes, so two open pages can't both take them, and
 * one that may already have gone is marked "Not sure" and never tried again.
 */
class GroupEmailSender
{
    public function __construct(private Audience $audience) {}

    /** Whether this copy of the site posts real email, rather than writing it to a log. */
    public function sendsRealEmail(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    /** Only the live site may email real people: a copy of its data elsewhere must not. */
    private function assertAllowedHere(): void
    {
        if ($this->sendsRealEmail() && ! app()->environment('production')) {
            throw ValidationException::withMessages(['send' => 'Only the live site can send group emails.']);
        }
    }

    public function test(GroupEmail $email, string $to): void
    {
        $this->assertAllowedHere();

        $person = Subscriber::query()->whereRaw('lower(email) = ?', [mb_strtolower($to)])->first();

        Mail::to($to)->send(new GroupEmailMessage($email, $person, test: true));
    }

    /** Fix who it goes to, and open it for sending. */
    public function start(GroupEmail $email): void
    {
        $this->assertAllowedHere();

        DB::transaction(function () use ($email) {
            $locked = GroupEmail::query()->lockForUpdate()->findOrFail($email->id);

            if (! $locked->canBeEdited() || $locked->isTemplate()) {
                throw ValidationException::withMessages(['send' => 'This email has already been sent or started.']);
            }

            if ($problems = EmailContent::problems($locked->subject, $locked->blocks)) {
                throw ValidationException::withMessages(['send' => implode(' ', $problems)]);
            }

            $people = $this->audience->people($locked->stream, $locked->audience);

            if ($people->isEmpty()) {
                throw ValidationException::withMessages(['send' => 'There is nobody to send it to.']);
            }

            $locked->recipients()->createMany($people->map(fn (Subscriber $s) => [
                'subscriber_id' => $s->id,
                'name' => $s->name,
                'email' => mb_strtolower(trim($s->email)),
            ])->all());

            $locked->forceFill(['status' => GroupEmail::SENDING, 'started_at' => now()])->save();
        });

        $email->refresh();
    }

    /**
     * Send the next few. Returns why it has to stop for now, or null to carry on.
     */
    public function sendBatch(GroupEmail $email): ?string
    {
        $this->assertAllowedHere();
        $this->giveUpOnLostOnes($email);

        $until = now()->addSeconds((int) config('group_emails.batch_seconds'));

        for ($i = 0; $i < (int) config('group_emails.batch_size') && now()->lt($until); $i++) {
            if ($email->refresh()->status !== GroupEmail::SENDING) {
                return null;
            }

            if ($this->sentInLastDay() >= (int) config('group_emails.daily_limit')) {
                return 'Today’s limit for Gmail has been reached. The rest are waiting: come back tomorrow and press Carry on.';
            }

            $recipient = $this->claimNext($email);

            if ($recipient === null) {
                break;
            }

            if ($stop = $this->sendTo($email, $recipient)) {
                return $stop;
            }
        }

        $this->finishIfDone($email);

        return null;
    }

    /** Leave out everyone still waiting. Those already sent can't be called back. */
    public function stop(GroupEmail $email): void
    {
        if ($email->status !== GroupEmail::SENDING) {
            return;
        }

        $email->forceFill(['status' => GroupEmail::STOPPED, 'finished_at' => now()])->save();
        $email->recipients()->where('status', 'waiting')->update(['status' => 'skipped', 'reason' => 'You stopped the send', 'updated_at' => now()]);
    }

    public function sentInLastDay(): int
    {
        return GroupEmailRecipient::query()->where('sent_at', '>', now()->subDay())->count();
    }

    private function claimNext(GroupEmail $email): ?GroupEmailRecipient
    {
        return DB::transaction(function () use ($email) {
            $next = $email->recipients()->where('status', 'waiting')
                ->orderByRaw('claimed_at asc nulls first') // someone Gmail refused goes to the back, so they can't hold up the rest
                ->orderBy('id')->lock('for update skip locked')->first();
            $next?->update(['status' => 'sending', 'claimed_at' => now()]);

            return $next;
        });
    }

    private function sendTo(GroupEmail $email, GroupEmailRecipient $recipient): ?string
    {
        $person = $recipient->subscriber;

        // Asked again now: they may have unsubscribed since the send began.
        if ($person === null || ! $this->audience->mayReceive($person, $email->stream)) {
            $recipient->update(['status' => 'skipped', 'reason' => 'Unsubscribed or blocked before their copy went']);

            return null;
        }

        try {
            Mail::to($recipient->email)->send(new GroupEmailMessage($email, $person));
        } catch (Throwable $e) {
            return $this->failed($email, $recipient, $e);
        }

        $recipient->update(['status' => 'sent', 'sent_at' => now()]);

        return null;
    }

    /**
     * A refusal about this one address is noted and the send carries on.
     * Anything about the account or the connection stops the whole send.
     */
    private function failed(GroupEmail $email, GroupEmailRecipient $recipient, Throwable $e): ?string
    {
        Log::error("Group email {$email->id}, recipient {$recipient->id}: ".$e->getMessage());

        $code = (int) $e->getCode();
        $refusedThisAddress = $code >= 550 && $code <= 553 && ! str_contains($e->getMessage(), '5.4.5') && ! str_contains($e->getMessage(), '5.7.');

        if ($refusedThisAddress) {
            $recipient->update(['status' => 'failed', 'reason' => 'The address was refused']);

            return null;
        }

        // Gmail answered no, so this copy definitely did not go.
        if ($code >= 400) {
            $recipient->update(['status' => 'waiting']);

            return 'Gmail refused to send just now, so I’ve stopped. Nobody has been missed: wait a while, then press Carry on.';
        }

        $recipient->update(['status' => 'unsure', 'reason' => 'The connection dropped, so it may or may not have gone']);

        return 'The connection to Gmail dropped, so I’ve stopped. One person is marked “Not sure”. Press Carry on for the rest.';
    }

    /** Claimed, but the page or the site went away before it said how it went. */
    private function giveUpOnLostOnes(GroupEmail $email): void
    {
        $email->recipients()
            ->where('status', 'sending')
            ->where('claimed_at', '<', now()->subMinutes(5))
            ->update(['status' => 'unsure', 'reason' => 'Sending was cut off, so it may or may not have gone', 'updated_at' => now()]);
    }

    private function finishIfDone(GroupEmail $email): void
    {
        if ($email->recipients()->whereIn('status', ['waiting', 'sending'])->doesntExist()) {
            $email->forceFill(['status' => GroupEmail::SENT, 'finished_at' => now()])->save();
        }
    }
}
