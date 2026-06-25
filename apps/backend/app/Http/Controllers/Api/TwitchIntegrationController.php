<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\TwitchIntegration;
use App\Services\TwitchAutomationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TwitchIntegrationController extends Controller
{
    private TwitchAutomationService $twitchService;

    public function __construct(TwitchAutomationService $twitchService)
    {
        $this->twitchService = $twitchService;
    }

    public function show(Request $request, Channel $channel): JsonResponse
    {
        $integration = $channel->twitchIntegration;

        if (!$integration) {
            return response()->json([
                'success' => true,
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $integration,
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'twitch_channel_id' => 'required|string',
            'twitch_username' => 'required|string',
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'access_token' => 'nullable|string',
            'refresh_token' => 'nullable|string',
            'sync_title' => 'sometimes|boolean',
            'sync_category' => 'sometimes|boolean',
            'sync_schedule' => 'sometimes|boolean',
            'metadata' => 'nullable|array',
        ]);

        $integration = $channel->twitchIntegration()->updateOrCreate(
            ['channel_id' => $channel->id],
            [
                'twitch_channel_id' => $validated['twitch_channel_id'],
                'twitch_username' => $validated['twitch_username'],
                'client_id' => $validated['client_id'],
                'client_secret' => $validated['client_secret'],
                'access_token' => $validated['access_token'] ?? null,
                'refresh_token' => $validated['refresh_token'] ?? null,
                'sync_title' => $validated['sync_title'] ?? false,
                'sync_category' => $validated['sync_category'] ?? false,
                'sync_schedule' => $validated['sync_schedule'] ?? false,
                'metadata' => $validated['metadata'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $integration,
        ], 201);
    }

    public function update(Request $request, Channel $channel, TwitchIntegration $integration): JsonResponse
    {
        if ($integration->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Integration does not belong to this channel',
            ], 404);
        }

        $validated = $request->validate([
            'twitch_channel_id' => 'sometimes|string',
            'twitch_username' => 'sometimes|string',
            'client_id' => 'sometimes|string',
            'client_secret' => 'sometimes|string',
            'access_token' => 'nullable|string',
            'refresh_token' => 'nullable|string',
            'sync_title' => 'sometimes|boolean',
            'sync_category' => 'sometimes|boolean',
            'sync_schedule' => 'sometimes|boolean',
            'metadata' => 'nullable|array',
        ]);

        $integration->update($validated);

        return response()->json([
            'success' => true,
            'data' => $integration->fresh(),
        ]);
    }

    public function destroy(Request $request, Channel $channel, TwitchIntegration $integration): JsonResponse
    {
        if ($integration->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Integration does not belong to this channel',
            ], 404);
        }

        $integration->delete();

        return response()->json([
            'success' => true,
            'message' => 'Twitch integration deleted successfully',
        ]);
    }

    public function syncTitle(Request $request, Channel $channel): JsonResponse
    {
        $success = $this->twitchService->syncChannelTitle($channel);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Title synced successfully' : 'Failed to sync title',
        ]);
    }

    public function syncCategory(Request $request, Channel $channel): JsonResponse
    {
        $success = $this->twitchService->syncChannelCategory($channel);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Category synced successfully' : 'Failed to sync category',
        ]);
    }

    public function syncSchedule(Request $request, Channel $channel): JsonResponse
    {
        $success = $this->twitchService->syncSchedule($channel);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Schedule synced successfully' : 'Failed to sync schedule',
        ]);
    }

    public function syncAll(Request $request, Channel $channel): JsonResponse
    {
        $results = $this->twitchService->syncAll($channel);

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    public function refreshAccessToken(Request $request, Channel $channel): JsonResponse
    {
        $integration = $channel->twitchIntegration;

        if (!$integration) {
            return response()->json([
                'success' => false,
                'error' => 'No Twitch integration found',
            ], 404);
        }

        $success = $this->twitchService->refreshAccessToken($integration);

        return response()->json([
            'success' => $success,
            'data' => $integration->fresh(),
            'message' => $success ? 'Access token refreshed successfully' : 'Failed to refresh access token',
        ]);
    }

    public function getStreamStatus(Request $request, Channel $channel): JsonResponse
    {
        $status = $this->twitchService->getStreamStatus($channel);

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }
}
