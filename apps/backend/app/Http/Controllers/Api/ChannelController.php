<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChannelController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $channels = Channel::where('user_id', $request->user()->id)
            ->with(['channelSettings'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $channels,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|string|max:255',
            'language' => 'required|string|max:255',
            'target_audience' => 'nullable|string|max:255',
        ]);

        $channel = Channel::create([
            'user_id' => $request->user()->id,
            ...$validated,
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'data' => $channel,
        ], 201);
    }

    public function show(Channel $channel): JsonResponse
    {
        $this->authorize('view', $channel);

        return response()->json([
            'success' => true,
            'data' => $channel->load(['channelSettings', 'user']),
        ]);
    }

    public function update(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('update', $channel);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category' => 'sometimes|string|max:255',
            'language' => 'sometimes|string|max:255',
            'target_audience' => 'nullable|string|max:255',
            'status' => 'sometimes|in:active,inactive,maintenance',
        ]);

        $channel->update($validated);

        return response()->json([
            'success' => true,
            'data' => $channel->fresh(),
        ]);
    }

    public function destroy(Channel $channel): JsonResponse
    {
        $this->authorize('delete', $channel);

        $channel->delete();

        return response()->json([
            'success' => true,
            'message' => 'Channel deleted successfully',
        ]);
    }

    public function publicIndex(): JsonResponse
    {
        $channels = Channel::where('status', 'active')
            ->with(['channelSettings'])
            ->select(['id', 'name', 'description', 'category', 'language', 'status'])
            ->get();

        $response = [
            'success' => true,
            'data' => $channels,
        ];

        \Log::info('Public channels response', ['count' => $channels->count(), 'data' => $response]);

        return response()->json($response);
    }
}
