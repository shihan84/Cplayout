<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;


class Channel extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'category',
        'language',
        'target_audience',
        'branding_assets',
        'metadata',
        'status',
    ];

    protected $casts = [
        'branding_assets' => 'array',
        'metadata' => 'array',
    ];

    public static function boot()
    {
        parent::boot();

        static::created(function ($channel) {
            // Auto-create channel settings when a channel is created
            if (!$channel->channelSettings) {
                $channel->channelSettings()->create([
                    'resolution' => '1080p',
                    'bitrate' => '5000',
                    'encoding_format' => 'h264',
                ]);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function contents()
    {
        return $this->belongsToMany(Content::class);
    }

    public function schedules()
    {
        return $this->belongsToMany(Schedule::class);
    }

    public function getAnalyticsData()
    {
        // Placeholder for analytics data fetching logic
        return [];
    }

    public function channelRoles()
    {
        return $this->hasMany(ChannelRole::class);
    }

    public function channelSettings()
    {
        return $this->hasOne(ChannelSetting::class);
    }

    public function contentPools()
    {
        return $this->hasMany(ContentPool::class);
    }

    public function schedulePools()
    {
        return $this->hasMany(SchedulePool::class);
    }

    public function rtmpDestinations()
    {
        return $this->hasMany(RtmpDestination::class);
    }

    public function externalInputs()
    {
        return $this->hasMany(ExternalInput::class);
    }

    public function overlays()
    {
        return $this->hasMany(Overlay::class);
    }

    public function twitchIntegration()
    {
        return $this->hasOne(TwitchIntegration::class);
    }

    public function moderationSettings()
    {
        return $this->hasOne(ModerationSettings::class);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function hasUserWithRole(int $userId, string $role): bool
    {
        return $this->channelRoles()->where('user_id', $userId)->where('role', $role)->exists();
    }

    public function getUserRole(int $userId): ?string
    {
        $role = $this->channelRoles()->where('user_id', $userId)->first();
        return $role?->role;
    }

    public function addUserWithRole(int $userId, string $role): ChannelRole
    {
        return $this->channelRoles()->updateOrCreate(
            ['user_id' => $userId],
            ['role' => $role]
        );
    }

    public function removeUser(int $userId): bool
    {
        return $this->channelRoles()->where('user_id', $userId)->delete() > 0;
    }
}