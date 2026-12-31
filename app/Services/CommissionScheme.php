<?php

// app/Services/CommissionScheme.php

namespace App\Services;

use App\Jobs\SyncSubscriberToHubSpot;
use App\Mail\CommissionMemberJoined;
use App\Mail\CommissionWelcome;
use App\Models\CommissionMember;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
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
     * Session key: name, email and role of whoever last joined in this browser.
     * The join form reads it to say "you're in" instead of asking again, and
     * the account sign-up page to fill itself in.
     */
    public const JUST_JOINED = 'commission_just_joined';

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
     * What the public page needs. `joinedAs` is the email this visitor joined
     * with, or null if the form should be shown.
     *
     * @return array<string, mixed>
     */
    public function pageProps(?User $user = null): array
    {
        return [
            'year' => (int) config('commission.year'),
            'digitalPercent' => (int) config('commission.digital_percent'),
            'faceToFace' => config('commission.face_to_face'),
            'minimumPayment' => (int) config('commission.minimum_payment_pence'),
            'rules' => $this->rules(),
            'joinedAs' => $user !== null && $this->hasJoined($user)
                ? $user->email
                : session(self::JUST_JOINED.'.email'),
            'pupilBands' => collect(CommissionMember::PUPILS_PER_YEAR)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ];
    }

    /**
     * What the banner needs to promote the scheme, or null once its year has
     * ended, so it takes itself down. Someone signed in who has already joined
     * is told so instead.
     *
     * @return array{year: int, percent: int, faceToFace: array{from: int, to: int|null, percent: int}, joined: bool}|null
     */
    public function promo(?User $user = null): ?array
    {
        $year = (int) config('commission.year');

        return now()->year > $year
            ? null
            : [
                'year' => $year,
                'percent' => (int) config('commission.digital_percent'),
                'faceToFace' => config('commission.face_to_face.0'),
                'joined' => $user !== null && $this->hasJoined($user),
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

        $this->keepInTouch($member, (bool) ($data['marketing_consent'] ?? false));

        if ($member->wasRecentlyCreated) {
            $this->send(self::NOTIFY, new CommissionMemberJoined($member));
        }

        return $this->send($member->email, new CommissionWelcome($member));
    }

    /**
     * Whether this account's email has joined. Asked on every signed-in page,
     * so a missing table (a deploy whose migration has not run yet) is "no",
     * never an error, as with maintenancePages. An address nobody has confirmed
     * is "no" too: whether someone has joined is theirs to know.
     */
    public function hasJoined(User $user): bool
    {
        return $user->hasVerifiedEmail()
            && Schema::hasTable('commission_members')
            && CommissionMember::where('email', Str::lower(trim($user->email)))->exists();
    }

    /**
     * Remember who has just joined in this browser. Kept in the session, never
     * in the web address, where analytics would record it.
     */
    public function rememberJoined(string $name, string $email, string $joiningAs): void
    {
        session([self::JUST_JOINED => [
            'name' => Str::squish($name),
            'email' => Str::lower(trim($email)),
            'role' => CommissionMember::accountRole($joiningAs),
        ]]);
    }

    /**
     * Everyone who joins gets service emails (the scheme, their pupils' exams,
     * dates), the same as someone who opens an account. News and offers need
     * the optional tick, and only the tick brings back someone who had
     * unsubscribed. An existing subscriber keeps their own name, role and
     * where they first came from.
     */
    private function keepInTouch(CommissionMember $member, bool $wantsNews): void
    {
        $subscriber = Subscriber::query()
            ->whereRaw('lower(subscribers.email) = ?', [$member->email])
            ->first() ?? new Subscriber(['email' => $member->email]);

        if (! $subscriber->exists) {
            $subscriber->fill([
                'name' => $member->name,
                'role' => 'teacher',
                'source' => 'commission_scheme',
                'subscribed_at' => now(),
            ]);
        }

        if ($wantsNews) {
            if ($subscriber->unsubscribed_at) {
                $subscriber->subscribed_at = now();
                $subscriber->unsubscribed_at = null;
            }

            $subscriber->marketing_consent_at ??= now();
        }

        $subscriber->addToExamUpdates();
        $subscriber->save();

        SyncSubscriberToHubSpot::dispatchAfterResponse($subscriber, serviceEligible: true);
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
