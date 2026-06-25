<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ModerationSettings;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ModerationSettingsController extends Controller
{
    public function show(Request $request, Channel $channel): JsonResponse
    {
        $settings = $channel->moderationSettings;

        if (!$settings) {
            return response()->json([
                'success' => true,
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'emote_only_enabled' => 'sometimes|boolean',
            'emote_only_fallback_enabled' => 'sometimes|boolean',
            'emote_only_threshold' => 'sometimes|integer|min:1',
            'slow_mode_interval' => 'sometimes|integer|min:0',
            'slow_mode_enabled' => 'sometimes|boolean',
            'sub_only_enabled' => 'sometimes|boolean',
            'follower_only_enabled' => 'sometimes|boolean',
            'follower_only_minutes' => 'sometimes|integer|min:0',
            'blocked_words' => 'nullable|array',
            'blocked_users' => 'nullable|array',
            'moderators' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        $settings = $channel->moderationSettings()->create([
            'emote_only_enabled' => $validated['emote_only_enabled'] ?? false,
            'emote_only_fallback_enabled' => $validated['emote_only_fallback_enabled'] ?? false,
            'emote_only_threshold' => $validated['emote_only_threshold'] ?? 10,
            'slow_mode_interval' => $validated['slow_mode_interval'] ?? 0,
            'slow_mode_enabled' => $validated['slow_mode_enabled'] ?? false,
            'sub_only_enabled' => $validated['sub_only_enabled'] ?? false,
            'follower_only_enabled' => $validated['follower_only_enabled'] ?? false,
            'follower_only_minutes' => $validated['follower_only_minutes'] ?? 0,
            'blocked_words' => $validated['blocked_words'] ?? [],
            'blocked_users' => $validated['blocked_users'] ?? [],
            'moderators' => $validated['moderators'] ?? [],
            'metadata' => $validated['metadata'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $settings,
        ], 201);
    }

    public function update(Request $request, Channel $channel, ModerationSettings $settings): JsonResponse
    {
        if ($settings->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Settings do not belong to this channel',
            ], 404);
        }

        $validated = $request->validate([
            'emote_only_enabled' => 'sometimes|boolean',
            'emote_only_fallback_enabled' => 'sometimes|boolean',
            'emote_only_threshold' => 'sometimes|integer|min:1',
            'slow_mode_interval' => 'sometimes|integer|min:0',
            'slow_mode_enabled' => 'sometimes|boolean',
            'sub_only_enabled' => 'sometimes|boolean',
            'follower_only_enabled' => 'sometimes|boolean',
            'follower_only_minutes' => 'sometimes|integer|min:0',
            'blocked_words' => 'nullable|array',
            'blocked_users' => 'nullable|array',
            'moderators' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        $settings->update($validated);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function addBlockedWord(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'word' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            $settings = $channel->moderationSettings()->create();
        }

        $settings->addBlockedWord($validated['word']);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function removeBlockedWord(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'word' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            return response()->json([
                'success' => false,
                'error' => 'No moderation settings found',
            ], 404);
        }

        $settings->removeBlockedWord($validated['word']);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function addBlockedUser(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            $settings = $channel->moderationSettings()->create();
        }

        $settings->addBlockedUser($validated['user_id']);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function removeBlockedUser(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            return response()->json([
                'success' => false,
                'error' => 'No moderation settings found',
            ], 404);
        }

        $settings->removeBlockedUser($validated['user_id']);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function addModerator(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            $settings = $channel->moderationSettings()->create();
        }

        $settings->addModerator($validated['user_id']);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function removeModerator(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            return response()->json([
                'success' => false,
                'error' => 'No moderation settings found',
            ], 404);
        }

        $settings->removeModerator($validated['user_id']);

        return response()->json([
            'success' => true,
            'data' => $settings->fresh(),
        ]);
    }

    public function checkMessage(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'user_id' => 'required|string',
        ]);

        $settings = $channel->moderationSettings;
        if (!$settings) {
            return response()->json([
                'success' => true,
                'data' => [
                    'allowed' => true,
                    'reason' => null,
                ],
            ]);
        }

        // Check if user is blocked
        if ($settings->isUserBlocked($validated['user_id'])) {
            return response()->json([
                'success' => true,
                'data' => [
                    'allowed' => false,
                    'reason' => 'user_blocked',
                ],
            ]);
        }

        // Check if user is moderator (moderators bypass filters)
        if ($settings->isUserModerator($validated['user_id'])) {
            return response()->json([
                'success' => true,
                'data' => [
                    'allowed' => true,
                    'reason' => 'moderator_bypass',
                ],
            ]);
        }

        // Check for blocked words
        if ($settings->containsBlockedWord($validated['message'])) {
            return response()->json([
                'success' => true,
                'data' => [
                    'allowed' => false,
                    'reason' => 'blocked_word',
                ],
            ]);
        }

        // Check emote-only mode
        if ($settings->emote_only_enabled) {
            // Simple check - in production, you'd use a proper emote detection
            $hasEmote = $this->containsEmote($validated['message']);
            if (!$hasEmote) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'allowed' => false,
                        'reason' => 'emote_only',
                    ],
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'allowed' => true,
                'reason' => null,
            ],
        ]);
    }

    private function containsEmote(string $message): bool
    {
        // This is a simplified emote detection
        // In production, you'd integrate with platform-specific emote APIs
        $commonEmotes = ['😀', '😂', '😍', '🤣', '🎉', '❤️', '🔥', '⭐', '👍', '👎'];
        foreach ($commonEmotes as $emote) {
            if (str_contains($message, $emote)) {
                return true;
            }
        }
        return false;
    }
}
