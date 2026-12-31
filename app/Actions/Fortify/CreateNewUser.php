<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Jobs\SyncSubscriberToHubSpot;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\AccountContacts;
use App\Services\CommissionScheme;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * In addition to the standard Fortify create flow we:
     *   1. Validate `role` against User::ROLES so a user can't sign themselves
     *      up as `admin` (admins are seeded by Paul, not self-registered).
     *   2. After the user is saved, make sure a contact exists for them
     *      (AccountContacts): the one holding their email, or a new one. An
     *      existing contact is only given a blank user_id, never renamed or
     *      retyped. A matching contact's hubspot id is mirrored onto the user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Self-registration disallows the `admin` role outright. Admins are
        // created/promoted by Paul directly via tinker / TablePlus.
        $assignableRoles = array_values(array_filter(User::ROLES, fn ($r) => $r !== 'admin'));

        Validator::make($input, [
            ...$this->profileRules(),
            'role' => ['required', 'string', 'in:'.implode(',', $assignableRoles)],
            'password' => $this->passwordRules(),
            'marketing_consent' => ['nullable', 'boolean'],
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => $input['role'],
        ]);

        $this->linkSubscriber($input);
        session()->forget(CommissionScheme::JUST_JOINED);

        // Every account has a person on the contacts side: the contact that
        // already holds this email, or a new one. Without it a teacher who has
        // never booked anything has nobody to link pupils to (Vicki Hambleton,
        // 17 Dec 2026). The rules live in AccountContacts.
        $contact = app(AccountContacts::class)->ensureFor($user);

        if ($contact && $user->hubspot_contact_id === null && $contact->hubspot_contact_id) {
            $user->forceFill(['hubspot_contact_id' => $contact->hubspot_contact_id])->save();
        }

        return $user;
    }

    /**
     * Mirror a newly registered user into the subscribers table so account
     * holders and marketing subscribers live in one place.
     *
     * GDPR: `marketing_consent_at` is stamped ONLY when the opt-in box was
     * ticked — an account signup on its own is not consent to marketing. If a
     * subscriber row already exists (e.g. from the lead magnet) we never wipe
     * an existing consent timestamp, and we re-activate a previously
     * unsubscribed row since signing up implies current interest.
     *
     * @param  array<string, mixed>  $input
     */
    protected function linkSubscriber(array $input): void
    {
        $wantsMarketing = (bool) ($input['marketing_consent'] ?? false);

        $subscriber = Subscriber::firstOrNew(['email' => $input['email']]);
        $subscriber->name = $input['name'];

        if (! $subscriber->exists) {
            $subscriber->source = 'account_registration';
            $subscriber->subscribed_at = now();
        }

        if (in_array($input['role'], ['teacher', 'parent'], true)) {
            $subscriber->role = $input['role'];
        }

        if ($subscriber->unsubscribed_at) {
            $subscriber->unsubscribed_at = null;
            $subscriber->subscribed_at = now();
        }

        if ($wantsMarketing && ! $subscriber->marketing_consent_at) {
            $subscriber->marketing_consent_at = now();
        }

        $subscriber->addToExamUpdates();
        $subscriber->save();

        // Every account registration is an exam-admin relationship, so it syncs
        // to HubSpot regardless of the marketing tick: service-eligible so the
        // legitimate-interest service list catches them, while the marketing
        // consent property still reflects whether they opted in.
        SyncSubscriberToHubSpot::dispatchAfterResponse($subscriber, serviceEligible: true);
    }
}
