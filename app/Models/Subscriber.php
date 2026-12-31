<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'email',
        'role',
        'source',
        'subscribed_at',
        'unsubscribed_at',
        'marketing_consent_at',
        'service_updates_at',
        'service_opted_out_at',
        'bounced_at',
        'hubspot_contact_id',
        'hubspot_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'marketing_consent_at' => 'datetime',
            'service_updates_at' => 'datetime',
            'service_opted_out_at' => 'datetime',
            'bounced_at' => 'datetime',
            'hubspot_synced_at' => 'datetime',
        ];
    }

    /**
     * Has this subscriber actively opted-in to receive ongoing marketing
     * comms? Lead-magnet downloads on their own do NOT count — only the
     * explicit checkbox tick is recorded.
     */
    public function hasMarketingConsent(): bool
    {
        return ! is_null($this->marketing_consent_at);
    }

    public function isActive(): bool
    {
        return is_null($this->unsubscribed_at);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('unsubscribed_at');
    }

    /**
     * Put them on the exam updates list: account holders and commission
     * scheme members. It never undoes an opt-out, which is kept separately.
     */
    public function addToExamUpdates(): void
    {
        $this->service_updates_at ??= now();
    }
}
