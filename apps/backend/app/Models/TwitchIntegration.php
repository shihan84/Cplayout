<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TwitchIntegration extends Model
{
    protected $fillable = [
        'channel_id',
        'twitch_channel_id',
        'twitch_username',
        'client_id',
        'client_secret',
        'access_token',
        'refresh_token',
        'sync_title',
        'sync_category',
        'sync_schedule',
        'metadata',
    ];

    protected $casts = [
        'sync_title' => 'boolean',
        'sync_category' => 'boolean',
        'sync_schedule' => 'boolean',
        'metadata' => 'array',
    ];

    protected $hidden = [
        'client_secret',
        'access_token',
        'refresh_token',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNotNull('access_token');
    }

    public function scopeSyncTitle($query)
    {
        return $query->where('sync_title', true);
    }

    public function scopeSyncCategory($query)
    {
        return $query->where('sync_category', true);
    }

    public function scopeSyncSchedule($query)
    {
        return $query->where('sync_schedule', true);
    }

    public function isConfigured(): bool
    {
        return !empty($this->client_id) && 
               !empty($this->client_secret) && 
               !empty($this->access_token);
    }

    public function hasAnySyncEnabled(): bool
    {
        return $this->sync_title || $this->sync_category || $this->sync_schedule;
    }
}
