<?php

namespace App\Http\Controllers\Api;

use App\Events\PlayoutEvent;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\LiveStream;
use App\Services\PlayoutEngine;
use App\Services\FfplayoutService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class StreamController extends Controller
{
    private PlayoutEngine $playoutEngine;
    private FfplayoutService $ffplayoutService;

    public function __construct(PlayoutEngine $playoutEngine, FfplayoutService $ffplayoutService)
    {
        $this->playoutEngine = $playoutEngine;
        $this->ffplayoutService = $ffplayoutService;
    }

    public function start(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('update', $channel);

        // Start the playout engine
        $success = $this->playoutEngine->startChannelStream($channel);

        if (!$success) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to start stream',
            ], 500);
        }

        $streamStatus = $this->playoutEngine->getChannelStreamStatus($channel);

        // Create live stream record
        $liveStream = $channel->liveStreams()->create([
            'stream_key' => $streamStatus['stream_key'],
            'rtmp_url' => $streamStatus['rtmp_url'],
            'hls_url' => $streamStatus['hls_url'],
            'status' => 'live',
            'started_at' => now(),
        ]);

        // Broadcast stream start event
        broadcast(new PlayoutEvent('stream_started', $channel->id, null, [
            'stream_key' => $streamStatus['stream_key'],
            'rtmp_url' => $streamStatus['rtmp_url'],
            'hls_url' => $streamStatus['hls_url'],
        ]));

        return response()->json([
            'success' => true,
            'data' => $liveStream,
        ], 201);
    }

    public function stop(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('update', $channel);

        // Stop the playout engine
        $success = $this->playoutEngine->stopChannelStream($channel);

        if (!$success) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to stop stream',
            ], 500);
        }

        $liveStream = $channel->liveStreams()->latest()->first();

        if ($liveStream) {
            $liveStream->update([
                'status' => 'idle',
                'ended_at' => now(),
            ]);
        }

        // Broadcast stream stop event
        broadcast(new PlayoutEvent('stream_stopped', $channel->id, null));

        return response()->json([
            'success' => true,
            'data' => $liveStream?->fresh(),
        ]);
    }

    public function status(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('view', $channel);

        $streamStatus = $this->playoutEngine->getChannelStreamStatus($channel);
        $streamStats = $this->playoutEngine->getStreamStats($channel);

        return response()->json([
            'success' => true,
            'data' => array_merge($streamStatus, $streamStats),
        ]);
    }

    public function switch(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('update', $channel);

        $success = $this->playoutEngine->switchToNextContent($channel);

        if (!$success) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to switch content or no next content available',
            ], 500);
        }

        $streamStatus = $this->playoutEngine->getChannelStreamStatus($channel);

        // Broadcast content switch event
        broadcast(new PlayoutEvent('content_switched', $channel->id, $streamStatus['current_schedule_id']));

        return response()->json([
            'success' => true,
            'data' => $streamStatus,
        ]);
    }

    public function ffplayoutStatus(Request $request): JsonResponse
    {
        $isAvailable = $this->ffplayoutService->isAvailable();

        return response()->json([
            'success' => true,
            'data' => [
                'available' => $isAvailable,
                'enabled' => env('USE_FFPLAYOUT', false),
            ],
        ]);
    }

    public function updatePlaylist(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('update', $channel);

        $playlist = $this->ffplayoutService->generatePlaylistFromSchedules($channel);
        $success = $this->ffplayoutService->updatePlaylist($channel, $playlist);

        if (!$success) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to update ffplayout playlist',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'playlist' => $playlist,
                'message' => 'Playlist updated successfully',
            ],
        ]);
    }
}
