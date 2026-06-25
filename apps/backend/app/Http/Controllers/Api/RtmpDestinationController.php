<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\RtmpDestination;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RtmpDestinationController extends Controller
{
    public function index(Request $request, Channel $channel): JsonResponse
    {
        $destinations = $channel->rtmpDestinations()->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $destinations,
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'rtmp_url' => 'required|url',
            'stream_key' => 'required|string',
            'is_primary' => 'sometimes|boolean',
            'is_backup' => 'sometimes|boolean',
            'priority' => 'sometimes|integer|min:0',
            'metadata' => 'nullable|array',
        ]);

        // If setting as primary, remove primary from other destinations
        if ($validated['is_primary'] ?? false) {
            $channel->rtmpDestinations()->update(['is_primary' => false]);
        }

        $destination = $channel->rtmpDestinations()->create([
            'name' => $validated['name'],
            'rtmp_url' => $validated['rtmp_url'],
            'stream_key' => $validated['stream_key'],
            'is_primary' => $validated['is_primary'] ?? false,
            'is_backup' => $validated['is_backup'] ?? false,
            'priority' => $validated['priority'] ?? 0,
            'status' => 'active',
            'metadata' => $validated['metadata'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $destination,
        ], 201);
    }

    public function show(Channel $channel, RtmpDestination $destination): JsonResponse
    {
        if ($destination->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Destination does not belong to this channel',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $destination,
        ]);
    }

    public function update(Request $request, Channel $channel, RtmpDestination $destination): JsonResponse
    {
        if ($destination->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Destination does not belong to this channel',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'rtmp_url' => 'sometimes|url',
            'stream_key' => 'sometimes|string',
            'is_primary' => 'sometimes|boolean',
            'is_backup' => 'sometimes|boolean',
            'priority' => 'sometimes|integer|min:0',
            'status' => 'sometimes|in:active,inactive,failed',
            'metadata' => 'nullable|array',
        ]);

        // If setting as primary, remove primary from other destinations
        if (($validated['is_primary'] ?? false) && !$destination->is_primary) {
            $channel->rtmpDestinations()->where('id', '!=', $destination->id)->update(['is_primary' => false]);
        }

        $destination->update($validated);

        return response()->json([
            'success' => true,
            'data' => $destination->fresh(),
        ]);
    }

    public function destroy(Channel $channel, RtmpDestination $destination): JsonResponse
    {
        if ($destination->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Destination does not belong to this channel',
            ], 404);
        }

        $destination->delete();

        return response()->json([
            'success' => true,
            'message' => 'RTMP destination deleted successfully',
        ]);
    }

    public function testConnection(Request $request, Channel $channel, RtmpDestination $destination): JsonResponse
    {
        if ($destination->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Destination does not belong to this channel',
            ], 404);
        }

        // Test RTMP connection using FFmpeg
        $command = sprintf(
            '%s %s %s %s %s',
            escapeshellcmd('/usr/bin/ffmpeg'),
            escapeshellarg('-re -f lavfi -i testsrc=duration=5:size=320x240:rate=30'),
            escapeshellarg('-f flv'),
            escapeshellarg($destination->full_rtmp_url),
            '2>&1'
        );

        exec($command, $output, $returnCode);

        $success = $returnCode === 0;

        $destination->update([
            'status' => $success ? 'active' : 'failed',
            'metadata' => array_merge($destination->metadata ?? [], [
                'last_test' => now()->toISOString(),
                'last_test_result' => $success ? 'success' : 'failed',
            ]),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'connected' => $success,
                'destination' => $destination->fresh(),
            ],
        ]);
    }
}
