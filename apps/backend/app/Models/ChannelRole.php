<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChannelRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel_id',
        'user_id',
        'role',
    ];

    public const ROLE_OWNER = 'owner';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_OPERATOR = 'operator';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_VIEWER = 'viewer';

    public const ROLE_HIERARCHY = [
        self::ROLE_OWNER => 5,
        self::ROLE_ADMIN => 4,
        self::ROLE_OPERATOR => 3,
        self::ROLE_MODERATOR => 2,
        self::ROLE_VIEWER => 1,
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasPermission(string $permission): bool
    {
        $rolePermissions = [
            self::ROLE_OWNER => ['*'], // All permissions
            self::ROLE_ADMIN => ['manage_channel', 'manage_schedules', 'manage_content', 'manage_users', 'start_stream', 'stop_stream'],
            self::ROLE_OPERATOR => ['manage_schedules', 'manage_content', 'start_stream', 'stop_stream'],
            self::ROLE_MODERATOR => ['moderate_chat', 'manage_overlays'],
            self::ROLE_VIEWER => ['view_channel'],
        ];

        $permissions = $rolePermissions[$this->role] ?? [];
        return in_array('*', $permissions) || in_array($permission, $permissions);
    }

    public function hasHigherRoleThan(string $role): bool
    {
        return self::ROLE_HIERARCHY[$this->role] > self::ROLE_HIERARCHY[$role];
    }

    public function scopeByRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    public function scopeWithMinimumRole($query, string $role)
    {
        $minLevel = self::ROLE_HIERARCHY[$role];
        return $query->whereIn('role', array_keys(array_filter(self::ROLE_HIERARCHY, fn($level) => $level >= $minLevel)));
    }
}