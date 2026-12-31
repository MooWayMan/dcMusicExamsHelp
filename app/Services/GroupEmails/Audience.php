<?php

// app/Services/GroupEmails/Audience.php

namespace App\Services\GroupEmails;

use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who a group email may go to, and the only place that decides it.
 *
 * The stream comes first and nothing gets round it. News needs the person's
 * own yes. Exam updates rely on them having an account or being in the
 * commission scheme, and must hold no promotion. The groups and lists below
 * only ever narrow a stream down: putting someone on a list by hand does not
 * let them be emailed.
 */
class Audience
{
    public const NEWS = 'news';

    public const UPDATES = 'updates';

    public const STREAMS = [
        self::NEWS => 'News and offers',
        self::UPDATES => 'Exam updates',
    ];

    public const GROUPS = [
        'everyone' => 'Everyone on it',
        'booked' => 'Have booked through centre 120',
        'not_booked' => 'Have never booked through centre 120',
        'commission' => 'In the commission scheme',
        'not_commission' => 'Not in the commission scheme',
        'account' => 'Have a dashboard account',
        'no_account' => 'No dashboard account',
    ];

    public const ROLES = [
        'anyone' => 'Anyone',
        'teacher' => 'Teachers',
        'parent' => 'Parents',
        'student' => 'Students',
        'unknown' => 'Not known',
    ];

    public const EVERYONE = ['group' => 'everyone', 'role' => 'anyone', 'list_id' => null, 'except_list_id' => null, 'skip_news' => false];

    /** Everyone who may be sent this stream today. */
    public function onStream(string $stream): Builder
    {
        $query = Subscriber::query()
            ->whereNull('subscribers.unsubscribed_at')
            ->whereNull('subscribers.bounced_at');

        return match ($stream) {
            self::NEWS => $query->whereNotNull('subscribers.marketing_consent_at'),
            self::UPDATES => $query->whereNotNull('subscribers.service_updates_at')->whereNull('subscribers.service_opted_out_at'),
        };
    }

    public function mayReceive(Subscriber $subscriber, string $stream): bool
    {
        return $this->onStream($stream)->whereKey($subscriber->id)->exists();
    }

    /** @param  array{group?: string, role?: string, list_id?: int|null, except_list_id?: int|null, skip_news?: bool}  $audience */
    public function query(string $stream, array $audience): Builder
    {
        $audience = [...self::EVERYONE, ...$audience];
        $query = $this->onStream($stream);

        match ($audience['group']) {
            'everyone' => null,
            'booked' => $query->whereRaw('exists ('.self::BOOKED.')'),
            'not_booked' => $query->whereRaw('not exists ('.self::BOOKED.')'),
            'commission' => $query->whereRaw('exists ('.self::IN_SCHEME.')'),
            'not_commission' => $query->whereRaw('not exists ('.self::IN_SCHEME.')'),
            'account' => $query->whereRaw('exists ('.self::HAS_ACCOUNT.')'),
            'no_account' => $query->whereRaw('not exists ('.self::HAS_ACCOUNT.')'),
        };

        match ($audience['role']) {
            'anyone' => null,
            'unknown' => $query->whereNull('subscribers.role'),
            default => $query->where('subscribers.role', $audience['role']),
        };

        if ($audience['list_id']) {
            $query->whereExists(fn ($q) => $q->from('email_list_subscriber')
                ->whereColumn('subscriber_id', 'subscribers.id')->where('email_list_id', $audience['list_id']));
        }

        if ($audience['except_list_id']) {
            $query->whereNotExists(fn ($q) => $q->from('email_list_subscriber')
                ->whereColumn('subscriber_id', 'subscribers.id')->where('email_list_id', $audience['except_list_id']));
        }

        // So one message can go out as News to one list and Updates to the
        // other without anybody getting both.
        if ($stream === self::UPDATES && $audience['skip_news']) {
            $query->whereNotIn('subscribers.id', $this->onStream(self::NEWS)->select('subscribers.id'));
        }

        return $query;
    }

    /** The people themselves, one row per address however it was typed. */
    public function people(string $stream, array $audience): Collection
    {
        return $this->query($stream, $audience)
            ->orderBy('subscribers.id')
            ->get()
            ->unique(fn (Subscriber $s) => mb_strtolower(trim($s->email)))
            ->values();
    }

    // Teacher or submitter on any entry, by any address the contact holds.
    private const BOOKED = <<<'SQL'
        select 1 from exam_contacts c
        join exam_entries e on e.teacher_contact_id = c.id or e.submitter_contact_id = c.id
        where c.deleted_at is null and (
            lower(c.email) = lower(subscribers.email)
            or exists (select 1 from contact_emails ce where ce.exam_contact_id = c.id and lower(ce.email) = lower(subscribers.email))
        )
        SQL;

    private const IN_SCHEME = 'select 1 from commission_members m where lower(m.email) = lower(subscribers.email)';

    private const HAS_ACCOUNT = 'select 1 from users u where u.deleted_at is null and lower(u.email) = lower(subscribers.email)';
}
