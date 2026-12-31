<?php

// app/Models/CommissionMember.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One teacher's or school's agreement to one version of the commission scheme
 * rules. Written only by App\Services\CommissionScheme.
 */
class CommissionMember extends Model
{
    public const TEACHER = 'teacher';

    public const SCHOOL = 'school';

    public const JOINING_AS = [self::TEACHER, self::SCHOOL];

    // The form's bands, in order: value => what the visitor sees.
    public const PUPILS_PER_YEAR = [
        '1-4' => '1 to 4',
        '5-9' => '5 to 9',
        '10-19' => '10 to 19',
        '20+' => '20 or more',
    ];

    protected $fillable = [
        'name',
        'email',
        'joining_as',
        'school_name',
        'pupils_per_year',
        'rules_version',
        'rules_agreed',
        'agreed_at',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'rules_version' => 'integer',
            'rules_agreed' => 'array',
            'agreed_at' => 'datetime',
        ];
    }

    /** The kind of account someone joining as a teacher or a school gets. */
    public static function accountRole(string $joiningAs): string
    {
        return $joiningAs === self::SCHOOL ? 'school_admin' : 'teacher';
    }

    public function account(): ?User
    {
        return User::query()->whereRaw('lower(users.email) = ?', [$this->email])->first();
    }

    /**
     * An account whose email was never confirmed does not count: it may not
     * even be theirs (App\Services\CommissionAccount).
     */
    public function hasAccount(): bool
    {
        return $this->account()?->hasVerifiedEmail() ?? false;
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }
}
