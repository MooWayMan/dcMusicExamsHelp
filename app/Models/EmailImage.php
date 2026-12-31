<?php

// app/Models/EmailImage.php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** A picture used in a group email, served from its own public address. */
class EmailImage extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'mime', 'data'];
}
