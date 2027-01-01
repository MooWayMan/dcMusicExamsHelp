<?php

// app/Services/GroupEmails/HubSpotListImport.php

namespace App\Services\GroupEmails;

use App\Models\Subscriber;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Brings a list over from a HubSpot export (CSV, all properties).
 *
 * An unsubscribe or a no on either side wins. Someone on the site who has not
 * answered about news there keeps the yes HubSpot holds for them: until 2027
 * the site's own question was a box many people missed, and missing it didn't
 * take back a yes they had already given. Without one on record they are left
 * as they are and named, for Paul to look at.
 */
class HubSpotListImport
{
    // The only bounce that means the address is dead. The others (spam,
    // policy, mailbox full) were about HubSpot's own sender or a bad day.
    private const DEAD = 'unknown';

    // What HubSpot's "Legal basis" column says when they agreed to marketing.
    private const AGREED = 'freely given consent';

    /**
     * @return array{added: int, turned_on: int, already_on: int, unsubscribed: int, dead: int, invalid: list<string>, left_alone: list<string>}
     */
    public function run(string $csv, string $stream, ?string $role, bool $save): array
    {
        $rows = $this->rows($csv);
        $result = ['added' => 0, 'turned_on' => 0, 'already_on' => 0, 'unsubscribed' => 0, 'dead' => 0, 'invalid' => [], 'left_alone' => []];

        DB::beginTransaction();

        try {
            foreach ($rows as $row) {
                $this->bringOver($row, $stream, $role, $result);
            }

            $save ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        return $result;
    }

    /** @param  array<string, string>  $row */
    private function bringOver(array $row, string $stream, ?string $role, array &$result): void
    {
        $email = mb_strtolower(trim($row['email']));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result['invalid'][] = $row['email'] === '' ? '(blank)' : $row['email'];

            return;
        }

        $subscriber = Subscriber::query()->whereRaw('lower(email) = ?', [$email])->first();
        $isNew = $subscriber === null;
        $since = $this->date($row['create date'] ?? '');

        $subscriber ??= new Subscriber([
            'email' => $email,
            'name' => $this->name($row),
            'role' => $role,
            'source' => 'hubspot_import',
            'subscribed_at' => $since,
        ]);

        $subscriber->hubspot_contact_id ??= ($row['record id'] ?? '') ?: null;

        if ($this->isDead($row)) {
            $subscriber->bounced_at ??= now();
            $result['dead']++;
        }

        if ($this->optedOut($row, $stream)) {
            if ($stream === Audience::NEWS) {
                $subscriber->stopNews();
            } else {
                $subscriber->service_opted_out_at ??= now();
            }

            if ($this->isYes($row['unsubscribed from all email'] ?? '')) {
                $subscriber->stopNews();
                $subscriber->service_opted_out_at ??= now();
                $subscriber->unsubscribed_at ??= now();
            }

            $result['unsubscribed']++;
            $subscriber->save();

            return;
        }

        if ($subscriber->unsubscribed_at) {
            $result['unsubscribed']++;
        } elseif ($stream === Audience::NEWS) {
            $this->news($subscriber, $isNew || $this->agreed($row), $isNew, $since, $result);
        } else {
            $this->updates($subscriber, $isNew, $since, $result);
        }

        $subscriber->save();
    }

    private function news(Subscriber $subscriber, bool $saidYes, bool $isNew, CarbonInterface $since, array &$result): void
    {
        if ($subscriber->marketing_consent_at) {
            $result['already_on']++;
        } elseif ($subscriber->news_stopped_at) {
            $result['unsubscribed']++;
        } elseif ($saidYes) {
            $subscriber->sayYesToNews($since);
            $result[$isNew ? 'added' : 'turned_on']++;
        } else {
            $result['left_alone'][] = $subscriber->email;
        }
    }

    private function updates(Subscriber $subscriber, bool $isNew, CarbonInterface $since, array &$result): void
    {
        if ($subscriber->service_opted_out_at) {
            $result['unsubscribed']++;
        } elseif ($subscriber->service_updates_at) {
            $result['already_on']++;
        } else {
            $subscriber->service_updates_at = $since;
            $result[$isNew ? 'added' : 'turned_on']++;
        }
    }

    /**
     * HubSpot has one "Opted out of email: …" column for each kind of email,
     * and one for everything. Only the kind that matches counts here.
     *
     * @param  array<string, string>  $row
     */
    private function optedOut(array $row, string $stream): bool
    {
        if ($this->isYes($row['unsubscribed from all email'] ?? '')) {
            return true;
        }

        foreach ($row as $column => $value) {
            if (! str_starts_with($column, 'opted out of email') || ! $this->isYes($value) || str_contains($column, 'one to one')) {
                continue;
            }

            $isService = str_contains($column, 'service') || str_contains($column, 'admin');

            if ($isService === ($stream === Audience::UPDATES)) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<string, string>  $row */
    private function agreed(array $row): bool
    {
        return collect($row)->contains(fn (string $value, string $column) => str_starts_with($column, 'legal basis') && str_contains(mb_strtolower($value), self::AGREED));
    }

    /** @param  array<string, string>  $row */
    private function isDead(array $row): bool
    {
        return str_contains(mb_strtolower($row['email hard bounce reason'] ?? ''), self::DEAD);
    }

    private function isYes(string $value): bool
    {
        return in_array(mb_strtolower(trim($value)), ['true', 'yes', '1'], true);
    }

    /** @param  array<string, string>  $row */
    private function name(array $row): string
    {
        return Str::squish(($row['first name'] ?? '').' '.($row['last name'] ?? ''));
    }

    private function date(string $value): CarbonInterface
    {
        try {
            return trim($value) === '' ? now() : Carbon::parse($value)->min(now());
        } catch (Throwable) {
            return now();
        }
    }

    /** @return list<array<string, string>> */
    private function rows(string $csv): array
    {
        $file = fopen('php://temp', 'r+');
        fwrite($file, (string) preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        rewind($file);

        $header = fgetcsv($file, escape: '') ?: [];
        $columns = array_map(fn ($c) => Str::lower(Str::squish((string) $c)), $header);

        if (! in_array('email', $columns, true)) {
            throw ValidationException::withMessages(['file' => 'I can’t find an Email column. Export the list from HubSpot as a CSV file.']);
        }

        // Without this column nobody's unsubscribe could be seen, so nothing is brought in.
        if (! in_array('unsubscribed from all email', $columns, true)) {
            throw ValidationException::withMessages(['file' => 'This file doesn’t say who has unsubscribed. In HubSpot’s export box choose “Include all properties on records”.']);
        }

        $rows = [];

        while (($values = fgetcsv($file, escape: '')) !== false) {
            if ($values === [null]) {
                continue;
            }

            $rows[] = array_combine($columns, array_map('strval', array_slice(array_pad($values, count($columns), ''), 0, count($columns))));
        }

        fclose($file);

        return $rows;
    }
}
