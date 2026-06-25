<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RtmpDestination extends Model
{
    protected $fillable = [
        'channel_id',
        'name',
        'rtmp_url',
        'stream_key',
        'is_primary',
        'is_backup',
        'priority',
        'status',
        'metadata',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_backup' => 'boolean',
        'metadata' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function getFullRtmpUrlAttribute(): string
    {
        return "{$this->rtmp_url}/{$this->stream_key}";
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    public function scopeBackup($query)
    {
        return $query->where('is_backup', true);
    }

    public function scopeByPriority($query)
    {
        return $query->orderBy('priority', 'desc');
    }
}
