<?php

// app/Models/EmailList.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A list Paul makes by hand. Being on one is not permission to email someone: Audience still checks. */
class EmailList extends Model
{
    protected $fillable = ['name'];

    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(Subscriber::class);
    }
}
