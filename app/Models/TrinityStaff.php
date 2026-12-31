<?php

// app/Models/TrinityStaff.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Someone who works at Trinity, or one of its shared inboxes: the Trinity Team
 * page in admin. Paul's own address list, kept apart from ExamContact (his
 * teachers and parents) so nobody here is ever counted, emailed or synced.
 */
class TrinityStaff extends Model
{
    /** Shown on the page in this order. */
    public const STATUSES = [
        'current' => 'Current',
        'check' => 'To check',
        'inbox' => 'Shared inboxes',
        'left' => 'Left or moved',
    ];

    protected $table = 'trinity_staff';

    protected $fillable = ['name', 'job_title', 'ask_about', 'email', 'phone', 'status', 'last_heard_on', 'notes', 'reports_to_id'];

    protected function casts(): array
    {
        return ['last_heard_on' => 'date'];
    }

    /** Whether this person is anywhere above the other, so they can't also be under them. */
    public function isAbove(?self $other): bool
    {
        $seen = [];

        while ($other !== null && ! in_array($other->id, $seen, true)) {
            if ($other->reports_to_id === $this->id) {
                return true;
            }

            $seen[] = $other->id;
            $other = self::find($other->reports_to_id);
        }

        return false;
    }
}
