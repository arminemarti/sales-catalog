<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    use SoftDeletes;

    public const TYPE_SCRIPT = 'script';
    public const TYPE_PROPOSAL = 'proposal';

    protected $fillable = [
        'direction_id',
        'product_id',
        'type',
        'created_by',
    ];

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MaterialVariant::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function scopeScripts($query)
    {
        return $query->where('type', self::TYPE_SCRIPT);
    }

    public function scopeProposals($query)
    {
        return $query->where('type', self::TYPE_PROPOSAL);
    }
}