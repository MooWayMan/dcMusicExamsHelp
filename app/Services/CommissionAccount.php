<?php

// app/Services/CommissionAccount.php

namespace App\Services;

use App\Actions\Fortify\CreateNewUser;
use App\Concerns\PasswordValidationRules;
use App\Models\CommissionMember;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * Opens a dashboard for someone who has joined the commission scheme. They
 * have already given their name, email and role, so they only choose a
 * password.
 *
 * Getting here takes the signed button in their welcome email, which is what
 * proves the address is theirs. So the account starts confirmed, and nothing
 * on the website itself may offer this without that button.
 */
class CommissionAccount
{
    use PasswordValidationRules;

    /** Session key: the member whose email button was pressed in this browser. */
    private const PROVED = 'commission_account_member';

    public function __construct(private CreateNewUser $accounts) {}

    /** Kept in the session so the signed link never sits in the address bar, where analytics would record it. */
    public function emailProved(CommissionMember $member): void
    {
        session([self::PROVED => $member->id]);
    }

    /** Whoever may choose a password now, or null. */
    public function waiting(): ?CommissionMember
    {
        $member = CommissionMember::find(session(self::PROVED));

        return $member && ! $member->hasAccount() ? $member : null;
    }

    /**
     * @param  array<string, mixed>  $input  password and password_confirmation
     */
    public function open(CommissionMember $member, array $input): User
    {
        $passwords = [
            'password' => $input['password'] ?? null,
            'password_confirmation' => $input['password_confirmation'] ?? null,
        ];

        $user = $member->account();

        if ($user) {
            // Someone typed this address on the sign-up page and never
            // confirmed it. The owner of the inbox takes it over; the new
            // password signs out whoever opened it.
            Validator::make($passwords, ['password' => $this->passwordRules()])->validate();
            $user->fill([
                ...$this->details($member),
                'password' => $passwords['password'],
            ]);
        } else {
            $user = $this->accounts->create([
                ...$this->details($member),
                ...$passwords,
                // Answered when they joined, so it stays as it is now.
                'marketing_consent' => Subscriber::query()->whereRaw('lower(email) = ?', [$member->email])->whereNotNull('marketing_consent_at')->exists(),
            ]);
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        session()->forget([self::PROVED, CommissionScheme::JUST_JOINED]);

        return $user;
    }

    /** @return array{name: string, email: string, role: string} */
    private function details(CommissionMember $member): array
    {
        return [
            'name' => $member->name,
            'email' => $member->email,
            'role' => CommissionMember::accountRole($member->joining_as),
        ];
    }
}
