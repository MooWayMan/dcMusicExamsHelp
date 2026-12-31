<?php

// app/Models/GroupEmail.php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One email to many people, or (with a template_name) a design to start one from. */
class GroupEmail extends Model
{
    public const DRAFT = 'draft';

    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const STOPPED = 'stopped';

    protected $fillable = ['subject', 'preview_text', 'stream', 'audience', 'design', 'blocks', 'template_name'];

    protected $attributes = ['status' => self::DRAFT, 'subject' => '', 'preview_text' => ''];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'design' => 'array',
            'blocks' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(GroupEmailRecipient::class);
    }

    public function scopeTemplates(Builder $query): Builder
    {
        return $query->whereNotNull('template_name');
    }

    public function isTemplate(): bool
    {
        return $this->template_name !== null;
    }

    /** Once sending has started, what people were sent never changes. */
    public function canBeEdited(): bool
    {
        return $this->status === self::DRAFT;
    }
}
