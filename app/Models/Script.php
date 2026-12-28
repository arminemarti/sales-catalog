<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Script extends Model
{
    protected $fillable = [
        'revision_id',
        'content',
        'stage',
        'channel',
        'internal_notes',
    ];

    public function revision(): BelongsTo
    {
        return $this->belongsTo(
            MaterialRevision::class,
            'revision_id'
        );
    }
}