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
        'left' => 'Left or moved',
    ];

    protected $table = 'trinity_staff';

    protected $fillable = ['name', 'job_title', 'ask_about', 'email', 'phone', 'status', 'last_heard_on', 'notes'];

    protected function casts(): array
    {
        return ['last_heard_on' => 'date'];
    }
}
