<?php

// database/migrations/2026_12_17_150000_give_every_account_a_contact.php

use App\Models\User;
use App\Services\AccountContacts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Accounts made before 17 Dec 2026 whose email matched no contact were left
 * with nobody on the contacts side (Vicki Hambleton). Run the same rule sign-up
 * now uses over every existing account, so the fix reaches all of them on
 * deploy. Existing contacts only gain a blank user_id; nothing is renamed,
 * retyped, merged or deleted. Down does nothing: the contacts made here may
 * already have pupils linked to them by then.
 */
return new class extends Migration
{
    public function up(): void
    {
        $service = app(AccountContacts::class);
        $created = [];
        $joined = 0;

        User::query()->orderBy('id')->each(function (User $user) use ($service, &$created, &$joined) {
            $contact = $service->ensureFor($user);
            if (! $contact) {
                return;
            }
            if ($contact->wasRecentlyCreated) {
                $created[] = "{$contact->name} <{$contact->email}>";
            } else {
                $joined++;
            }
        });

        Log::info('migration.give_every_account_a_contact', [
            'created' => count($created),
            'already_had_one' => $joined,
            'new_contacts' => $created,
        ]);
    }

    public function down(): void
    {
        //
    }
};
