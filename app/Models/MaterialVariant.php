<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaterialVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'material_id',
        'region_id',
        'language_id',
        'published_revision_id',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(MaterialRevision::class);
    }

    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(
            MaterialRevision::class,
            'published_revision_id'
        );
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(MaterialRevision::class)
            ->latestOfMany('version');
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_revision_id');
    }
}