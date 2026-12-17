<?php

// app/Services/AccountContacts.php

namespace App\Services;

use App\Models\ExamContact;
use App\Models\User;

/**
 * Every account has a person on the contacts side.
 *
 * Contacts are who exam entries are linked to (teacher, submitter, applicant);
 * users are logins. They meet on the email address. Until 17 Dec 2026 sign-up
 * only joined an account to a contact that already existed, so a teacher who
 * had never booked anything themselves (Vicki Hambleton, signed up 5 Jul 2026)
 * had a login but nobody to pick in Exam Entries, and her pupils could never
 * reach her dashboard.
 *
 * Rules:
 *  - A contact that already holds the email (main or extra address, any case)
 *    is the person. It is never renamed, retyped or given a second email; only
 *    a blank user_id is filled.
 *  - With no such contact, one is created from the account's name and email,
 *    typed from the role the person signed up as.
 *  - Admin accounts are not people on the contacts side and get nothing.
 */
final class AccountContacts
{
    /** Sign-up role → contact type. `self` is an adult candidate. */
    public const TYPE_FOR_ROLE = [
        'teacher' => 'teacher',
        'school_admin' => 'school_admin',
        'parent' => 'parent',
        'self' => 'candidate',
    ];

    public function ensureFor(User $user): ?ExamContact
    {
        if ($user->isAdmin() || trim((string) $user->email) === '') {
            return null;
        }

        $contact = ExamContact::findByEmail($user->email);

        if ($contact) {
            if (empty($contact->user_id)) {
                $contact->forceFill(['user_id' => $user->id])->save();
            }

            return $contact;
        }

        $contact = ExamContact::create([
            'name' => $user->name,
            'email' => $user->email,
            'source' => 'account_signup',
            'user_id' => $user->id,
        ]);

        $type = self::TYPE_FOR_ROLE[$user->role] ?? null;
        if ($type !== null) {
            $contact->addType($type);
        }

        return $contact;
    }
}
