<?php

// app/Services/MyTrinityBookers.php

namespace App\Services;

use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Who booked each Rock & Pop face-to-face candidate, read off MyTrinity.
 *
 * Trinity Online's enrolment export for an R&P session names the booker but
 * gives no email and no teacher (17 Dec 2026, order 1-18850002138: seven
 * candidates booked as "School Of Rox", none linked to Roxanne Twomey).
 * MyTrinity's session page has both: the Bookings tab says who created each
 * booking and marks teachers "(Teacher)", the Enrolments tab has each
 * candidate's booker email, booking number and Enrolment ID. MyTrinity has no
 * export, so Paul copies the two tables off the page into one box.
 *
 * Matching is on the Enrolment ID only (exam_entries.enrolment_reference,
 * saved by the enrolment-list import). Names are never matched.
 *
 * It only fills what is empty: the applicant email, and for a booking marked
 * teacher, the teacher link and a blank booking role. Marks, results, reports,
 * dates, commission and anything already set are never touched. A teacher with
 * no contact gets one, made from the booking's name and email; an existing
 * contact is used as it is.
 */
final class MyTrinityBookers
{
    public const ENROLMENT_ID = '~TCL/F2F/\d{8}/\d+/\d+~';

    private const BOOKING_NUMBER = 'BN\d+-\d{4}';

    private const EMAIL = '~[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}~';

    /**
     * Enrolments tab: one row per candidate, ending in its Enrolment ID. The
     * row's booker email and booking number are the last ones before that ID.
     *
     * @return array<string, array{enrolment_reference: string, booking_number: ?string, email: ?string}>
     */
    public function parseEnrolments(string $text): array
    {
        preg_match_all(self::ENROLMENT_ID, $text, $ids, PREG_OFFSET_CAPTURE);

        $rows = [];
        $start = 0;
        foreach ($ids[0] as [$reference, $offset]) {
            $segment = substr($text, $start, $offset - $start);
            preg_match_all(self::EMAIL, $segment, $emails);
            preg_match_all('~'.self::BOOKING_NUMBER.'~', $segment, $bookings);

            $email = end($emails[0]);
            $booking = end($bookings[0]);
            $rows[$reference] = [
                'enrolment_reference' => $reference,
                'booking_number' => $booking === false ? null : $booking,
                'email' => $email === false ? null : mb_strtolower($email),
            ];
            $start = $offset + strlen($reference);
        }

        return $rows;
    }

    /**
     * Bookings tab: a booking number followed by who created it, e.g.
     * "BN0112257-0013  Roxanne Twomey (Teacher)". On the Enrolments tab a
     * booking number is followed by the exam time instead, so those are not
     * read as bookings and both tabs can go in one paste.
     *
     * @return array<string, array{name: string, is_teacher: bool}>
     */
    public function parseBookings(string $text): array
    {
        $cells = array_values(array_filter(
            array_map('trim', preg_split('/[\t\r\n]+/', $text)),
            fn ($cell) => $cell !== '',
        ));

        $bookings = [];
        foreach ($cells as $i => $cell) {
            if (! preg_match('~^'.self::BOOKING_NUMBER.'$~', $cell)) {
                continue;
            }
            $next = $cells[$i + 1] ?? '';
            if ($next === ''
                || preg_match('~^'.self::BOOKING_NUMBER.'$~', $next)
                || preg_match('/^\d{1,2}:\d{2}/', $next)
                || preg_match(self::EMAIL, $next)) {
                continue;
            }
            $isTeacher = (bool) preg_match('/\(\s*teacher\s*\)\s*$/i', $next);
            $bookings[$cell] = [
                'name' => trim(preg_replace('/\(\s*teacher\s*\)\s*$/i', '', $next)),
                'is_teacher' => $isTeacher,
            ];
        }

        return $bookings;
    }

    /**
     * What a paste would change on this order, row by row. Nothing is saved.
     *
     * @return array{rows: list<array<string, mixed>>, changes: int, unmatched: int, without_reference: int, bookings_found: int}
     */
    public function plan(Order $order, string $text): array
    {
        $enrolments = $this->parseEnrolments($text);
        if ($enrolments === []) {
            throw new InvalidArgumentException('No MyTrinity Enrolment IDs found. Copy the Enrolments tab of the session (it has the TCL/F2F/… IDs) into the box.');
        }
        $bookings = $this->parseBookings($text);

        $entries = ExamEntry::where('order_id', $order->id)
            ->whereNotNull('enrolment_reference')
            ->get()
            ->keyBy('enrolment_reference');

        $rows = [];
        foreach ($enrolments as $reference => $e) {
            $entry = $entries->get($reference);
            $booking = $e['booking_number'] ? ($bookings[$e['booking_number']] ?? null) : null;
            $isTeacher = (bool) ($booking['is_teacher'] ?? false);

            $fill = [];
            $teacher = null;
            if ($entry) {
                if (blank($entry->applicant_email) && $e['email']) {
                    $fill['applicant_email'] = $e['email'];
                }
                if ($isTeacher && $e['email'] && blank($entry->teacher_contact_id)) {
                    $existing = ExamContact::findByEmail($e['email']);
                    $teacher = [
                        'id' => $existing?->id,
                        'name' => $existing?->name ?? $booking['name'],
                        'email' => $e['email'],
                        'new' => $existing === null,
                    ];
                    if (blank($entry->booking_role)) {
                        $fill['booking_role'] = 'teacher';
                    }
                }
            }

            $rows[] = [
                'enrolment_reference' => $reference,
                'entry_id' => $entry?->id,
                'candidate_name' => $entry?->candidate_name,
                'booking_number' => $e['booking_number'],
                'booked_by' => $booking['name'] ?? null,
                'is_teacher' => $isTeacher,
                'email' => $e['email'],
                'fill' => $fill,
                'teacher' => $teacher,
                'changes' => $fill !== [] || $teacher !== null,
            ];
        }

        return [
            'rows' => $rows,
            'changes' => collect($rows)->where('changes', true)->count(),
            'unmatched' => collect($rows)->whereNull('entry_id')->count(),
            'without_reference' => ExamEntry::where('order_id', $order->id)->whereNull('enrolment_reference')->count(),
            'bookings_found' => count($bookings),
        ];
    }

    /**
     * Save what plan() shows.
     *
     * @return array{entries_updated: int, teachers_linked: int, contacts_created: int}
     */
    public function apply(Order $order, string $text): array
    {
        $plan = $this->plan($order, $text);
        $done = ['entries_updated' => 0, 'teachers_linked' => 0, 'contacts_created' => 0];

        DB::transaction(function () use ($plan, &$done) {
            $contacts = [];
            foreach ($plan['rows'] as $row) {
                if (! $row['changes']) {
                    continue;
                }
                $entry = ExamEntry::find($row['entry_id']);
                $fill = $row['fill'];

                if ($row['teacher']) {
                    $email = $row['teacher']['email'];
                    $contact = $contacts[$email] ??= ExamContact::findByEmail($email);
                    if (! $contact) {
                        $contact = $contacts[$email] = ExamContact::create([
                            'name' => $row['teacher']['name'],
                            'email' => $email,
                            'source' => 'mytrinity_booking',
                        ]);
                        $contact->addType('teacher');
                        $done['contacts_created']++;
                    }
                    $fill = [...$fill, ...ExamEntry::teacherLinkFields($contact)];
                    $done['teachers_linked']++;
                }

                $entry->update($fill);
                $done['entries_updated']++;
            }
        });

        Log::info('admin.mytrinity_bookers.applied', ['order' => $order->trinity_order_number, ...$done]);

        return $done;
    }
}
