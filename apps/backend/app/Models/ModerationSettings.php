<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModerationSettings extends Model
{
    protected $fillable = [
        'channel_id',
        'emote_only_enabled',
        'emote_only_fallback_enabled',
        'emote_only_threshold',
        'slow_mode_interval',
        'slow_mode_enabled',
        'sub_only_enabled',
        'follower_only_enabled',
        'follower_only_minutes',
        'blocked_words',
        'blocked_users',
        'moderators',
        'metadata',
    ];

    protected $casts = [
        'emote_only_enabled' => 'boolean',
        'emote_only_fallback_enabled' => 'boolean',
        'slow_mode_enabled' => 'boolean',
        'sub_only_enabled' => 'boolean',
        'follower_only_enabled' => 'boolean',
        'blocked_words' => 'array',
        'blocked_users' => 'array',
        'moderators' => 'array',
        'metadata' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function shouldEnableEmoteOnlyFallback(int $messageCount): bool
    {
        return $this->emote_only_fallback_enabled && 
               $messageCount >= $this->emote_only_threshold;
    }

    public function addBlockedWord(string $word): void
    {
        $blockedWords = $this->blocked_words ?? [];
        if (!in_array($word, $blockedWords)) {
            $blockedWords[] = $word;
            $this->update(['blocked_words' => $blockedWords]);
        }
    }

    public function removeBlockedWord(string $word): void
    {
        $blockedWords = $this->blocked_words ?? [];
        $blockedWords = array_filter($blockedWords, fn($w) => $w !== $word);
        $this->update(['blocked_words' => array_values($blockedWords)]);
    }

    public function addBlockedUser(string $userId): void
    {
        $blockedUsers = $this->blocked_users ?? [];
        if (!in_array($userId, $blockedUsers)) {
            $blockedUsers[] = $userId;
            $this->update(['blocked_users' => $blockedUsers]);
        }
    }

    public function removeBlockedUser(string $userId): void
    {
        $blockedUsers = $this->blocked_users ?? [];
        $blockedUsers = array_filter($blockedUsers, fn($u) => $u !== $userId);
        $this->update(['blocked_users' => array_values($blockedUsers)]);
    }

    public function addModerator(string $userId): void
    {
        $moderators = $this->moderators ?? [];
        if (!in_array($userId, $moderators)) {
            $moderators[] = $userId;
            $this->update(['moderators' => $moderators]);
        }
    }

    public function removeModerator(string $userId): void
    {
        $moderators = $this->moderators ?? [];
        $moderators = array_filter($moderators, fn($m) => $m !== $userId);
        $this->update(['moderators' => array_values($moderators)]);
    }

    public function isUserBlocked(string $userId): bool
    {
        return in_array($userId, $this->blocked_users ?? []);
    }

    public function isUserModerator(string $userId): bool
    {
        return in_array($userId, $this->moderators ?? []);
    }

    public function containsBlockedWord(string $message): bool
    {
        $blockedWords = $this->blocked_words ?? [];
        foreach ($blockedWords as $word) {
            if (stripos($message, $word) !== false) {
                return true;
            }
        }
        return false;
    }
}
