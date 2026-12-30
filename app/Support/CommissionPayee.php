<?php

// app/Support/CommissionPayee.php

namespace App\Support;

use App\Models\CommissionMember;
use App\Models\CommissionPayment;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * One person the scheme pays. Someone can have joined more than once (as
 * themselves and for a school, or under two of their addresses); they are
 * still one payee, dated from the first time they joined.
 */
final class CommissionPayee
{
    /**
     * @param  Collection<int, CommissionMember>  $members
     * @param  list<string>  $emails  lower case
     */
    private function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $email,
        public readonly CarbonImmutable $joinedOn,
        public readonly ?ExamContact $contact,
        private readonly Collection $members,
        private readonly array $emails,
    ) {}

    /** @return Collection<string, self> keyed by key */
    public static function all(): Collection
    {
        $contacts = [];

        return CommissionMember::query()->orderBy('agreed_at')->orderBy('id')->get()
            ->groupBy(function (CommissionMember $m) use (&$contacts) {
                $contact = $contacts[$m->email] ??= ExamContact::findByEmail($m->email) ?? false;

                return $contact ? "contact-{$contact->id}" : "email-{$m->email}";
            })
            ->map(fn (Collection $members, string $key) => self::from($key, $members, $contacts[$members[0]->email] ?: null));
    }

    /** @param  Collection<int, CommissionMember>  $members */
    private static function from(string $key, Collection $members, ?ExamContact $contact): self
    {
        $latest = $members->last();
        $emails = $members->pluck('email')
            ->merge($contact ? [$contact->email, ...$contact->emails->pluck('email')] : [])
            ->filter()
            ->map(fn (string $email) => mb_strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();

        return new self(
            $key,
            $latest->school_name !== '' ? "{$latest->school_name} ({$latest->name})" : $latest->name,
            $latest->email,
            // The day in the UK, to compare with Trinity's booking dates.
            CarbonImmutable::parse($members[0]->agreed_at)->timezone('Europe/London')->startOfDay(),
            $contact,
            $members,
            $emails,
        );
    }

    /** @return list<int> */
    public function memberIds(): array
    {
        return $this->members->pluck('id')->all();
    }

    public function firstName(): string
    {
        return $this->members->last()->firstName();
    }

    public function hasEmail(?string $email): bool
    {
        return in_array(mb_strtolower(trim((string) $email)), $this->emails, true);
    }

    public function isApplicantOn(ExamEntry $entry): bool
    {
        return $this->hasEmail($entry->applicant_email);
    }

    public function submitted(ExamEntry $entry): bool
    {
        return $this->contact !== null && $entry->submitter_contact_id === $this->contact->id;
    }

    public function teaches(ExamEntry $entry): bool
    {
        return $this->contact !== null && $entry->teacher_contact_id === $this->contact->id;
    }

    public function received(CommissionPayment $payment): bool
    {
        return ($this->contact !== null && $payment->exam_contact_id === $this->contact->id)
            || $this->hasEmail($payment->email);
    }
}
