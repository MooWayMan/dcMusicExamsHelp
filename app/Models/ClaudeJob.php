<?php

// app/Models/ClaudeJob.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One of Paul's Claude scheduled tasks, startable from /admin/claude-jobs.
 * The token is stored encrypted and never leaves the server.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string|null $schedule_label
 * @property string $trigger_id
 * @property string|null $token  Null until Paul pastes it in
 * @property \Illuminate\Support\Carbon|null $last_started_at
 * @property int|null $last_started_by
 * @property string|null $last_session_url
 * @property string|null $last_error
 */
class ClaudeJob extends Model
{
    protected $fillable = [
        'name',
        'description',
        'schedule_label',
        'trigger_id',
        'token',
        'last_started_at',
        'last_started_by',
        'last_session_url',
        'last_error',
    ];

    protected $hidden = ['token'];

    protected $casts = [
        'token' => 'encrypted',
        'last_started_at' => 'datetime',
    ];

    /**
     * The task's id from what Paul pasted: the full URL Claude shows with the
     * token, or the bare id. Null when there is no trig_ id in it.
     */
    public static function triggerIdFrom(?string $pasted): ?string
    {
        return preg_match('/\btrig_[A-Za-z0-9]+\b/', (string) $pasted, $m) === 1 ? $m[0] : null;
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_started_by');
    }
}
