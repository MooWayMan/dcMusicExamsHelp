<?php

// app/Services/CommissionScheme.php

namespace App\Services;

use App\Jobs\SyncSubscriberToHubSpot;
use App\Mail\CommissionMemberJoined;
use App\Mail\CommissionWelcome;
use App\Models\CommissionMember;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * The teacher commission scheme: what it pays, its rules, and joining it.
 * It records who joined and nothing else. It does not touch exam entries or
 * orders, and never handles bank details.
 */
class CommissionScheme
{
    private const NOTIFY = 'musicexams@musicexams.help';

    /**
     * @return array{version: int, date: string, sections: list<array{title: string, blocks: list<array<string, mixed>>}>}
     */
    public function rules(): array
    {
        return config('commission_rules');
    }

    public function rulesVersion(): int
    {
        return (int) config('commission_rules.version');
    }

    /**
     * What the public page needs.
     *
     * @return array<string, mixed>
     */
    public function pageProps(): array
    {
        return [
            'year' => (int) config('commission.year'),
            'digitalPercent' => (int) config('commission.digital_percent'),
            'faceToFace' => config('commission.face_to_face'),
            'rulesVersion' => $this->rulesVersion(),
            'pupilBands' => collect(CommissionMember::PUPILS_PER_YEAR)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ];
    }

    /**
     * Record that someone agreed to the current rules. Joining again under the
     * same version changes nothing on the record; they are just sent their
     * copy again. Returns whether that email went.
     *
     * @param  array{name: string, email: string, joining_as: string, school_name?: string|null, pupils_per_year: string, marketing_consent?: bool|null, source?: string|null}  $data
     */
    public function join(array $data): bool
    {
        $email = Str::lower(trim($data['email']));
        $isSchool = $data['joining_as'] === CommissionMember::SCHOOL;

        $member = CommissionMember::firstOrCreate(
            [
                'email' => $email,
                'joining_as' => $data['joining_as'],
                'school_name' => $isSchool ? Str::squish((string) ($data['school_name'] ?? '')) : '',
                'rules_version' => $this->rulesVersion(),
            ],
            [
                'name' => Str::squish($data['name']),
                'pupils_per_year' => $data['pupils_per_year'],
                'rules_agreed' => $this->rules(),
                'agreed_at' => now(),
                'source' => $this->cleanSource($data['source'] ?? null),
            ],
        );

        if ($data['marketing_consent'] ?? false) {
            $this->addToMailingList($member);
        }

        if ($member->wasRecentlyCreated) {
            $this->send(self::NOTIFY, new CommissionMemberJoined($member));
        }

        return $this->send($member->email, new CommissionWelcome($member));
    }

    /**
     * The optional "exam news and offers" tick. Separate from the scheme: no
     * tick, no subscriber. An existing subscriber keeps their own name, role
     * and where they first came from.
     */
    private function addToMailingList(CommissionMember $member): void
    {
        $subscriber = Subscriber::query()
            ->whereRaw('lower(subscribers.email) = ?', [$member->email])
            ->first() ?? new Subscriber(['email' => $member->email]);

        if (! $subscriber->exists) {
            $subscriber->fill(['name' => $member->name, 'role' => 'teacher', 'source' => 'commission_scheme']);
        }

        if (! $subscriber->exists || $subscriber->unsubscribed_at) {
            $subscriber->subscribed_at = now();
            $subscriber->unsubscribed_at = null;
        }

        $subscriber->marketing_consent_at ??= now();
        $subscriber->save();

        SyncSubscriberToHubSpot::dispatchAfterResponse($subscriber);
    }

    // A failed email never loses the sign-up: the record is already saved.
    private function send(string $to, CommissionMemberJoined|CommissionWelcome $mail): bool
    {
        try {
            Mail::to($to)->send($mail);

            return true;
        } catch (Throwable $e) {
            Log::error(class_basename($mail).' email failed: '.$e->getMessage());

            return false;
        }
    }

    // utm_source comes from the address bar, so keep only a plain short word.
    private function cleanSource(?string $source): ?string
    {
        $clean = Str::limit((string) preg_replace('/[^a-z0-9_-]/', '', Str::lower((string) $source)), 50, '');

        return $clean === '' ? null : $clean;
    }
}
