<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
        'marketing_consent_how',
        'news_stopped_at',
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
            'news_stopped_at' => 'datetime',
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
     * They said yes to news. An earlier yes keeps its own date. $how is only
     * for a yes they gave Paul in person rather than here.
     */
    public function sayYesToNews(?\DateTimeInterface $since = null, ?string $how = null): void
    {
        if (! $this->marketing_consent_at) {
            $this->marketing_consent_at = Carbon::instance($since ?? now());
            $this->marketing_consent_how = $how;
        }

        $this->news_stopped_at = null;
    }

    /** Their answer to the yes or no question on a sign-up form. A no is kept, so nothing can undo it later. */
    public function answerAboutNews(bool $yes): void
    {
        $yes ? $this->sayYesToNews() : $this->stopNews();
    }

    /** They don't want news. Only they can change it back. */
    public function stopNews(): void
    {
        $this->marketing_consent_at = null;
        $this->marketing_consent_how = null;
        $this->news_stopped_at ??= now();
    }

    /** Back to having given no answer either way, for a yes written down by mistake. */
    public function forgetNewsAnswer(): void
    {
        $this->marketing_consent_at = null;
        $this->marketing_consent_how = null;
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
