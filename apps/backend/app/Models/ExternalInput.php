<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalInput extends Model
{
    protected $fillable = [
        'channel_id',
        'name',
        'type',
        'source_url',
        'is_active',
        'auto_takeover',
        'priority',
        'status',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'auto_takeover' => 'boolean',
        'metadata' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeConnected($query)
    {
        return $query->where('status', 'connected');
    }

    public function scopeByPriority($query)
    {
        return $query->orderBy('priority', 'desc');
    }

    public function scopeAutoTakeover($query)
    {
        return $query->where('auto_takeover', true);
    }

    public function connect(): bool
    {
        $this->update(['status' => 'connected']);
        return true;
    }

    public function disconnect(): bool
    {
        $this->update(['status' => 'disconnected']);
        return true;
    }

    public function setError(string $error): bool
    {
        $this->update([
            'status' => 'error',
            'metadata' => array_merge($this->metadata ?? [], [
                'error' => $error,
                'error_time' => now()->toISOString(),
            ]),
        ]);
        return true;
    }
}
