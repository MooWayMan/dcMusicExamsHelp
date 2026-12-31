<?php

// app/Models/GroupEmailRecipient.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One person on one group email: the send log. Written only by GroupEmailSender. */
class GroupEmailRecipient extends Model
{
    public const STATUSES = [
        'waiting' => 'Waiting',
        'sending' => 'Sending now',
        'sent' => 'Sent',
        'failed' => 'Not sent',
        'unsure' => 'Not sure',
        'skipped' => 'Left out',
    ];

    protected $fillable = ['subscriber_id', 'name', 'email', 'status', 'reason', 'claimed_at', 'sent_at'];

    protected function casts(): array
    {
        return ['claimed_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function groupEmail(): BelongsTo
    {
        return $this->belongsTo(GroupEmail::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }
}
