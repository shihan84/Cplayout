<?php

namespace App\Http\Controllers\Api;

use App\Events\PlayoutEvent;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ScheduleController extends Controller
{
    public function index(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('view', $channel);

        $schedules = $channel->schedules()
            ->with(['content'])
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules,
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('update', $channel);

        $validated = $request->validate([
            'content_id' => 'required|exists:contents,id',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'priority' => 'sometimes|integer|min:1|max:10',
        ]);

        $schedule = $channel->schedules()->create([
            ...$validated,
            'status' => 'scheduled',
            'priority' => $validated['priority'] ?? 5,
        ]);

        // Broadcast schedule update event
        broadcast(new PlayoutEvent('schedule_created', $channel->id, $schedule->content_id));

        return response()->json([
            'success' => true,
            'data' => $schedule->load('content'),
        ], 201);
    }

    public function show(Channel $channel, Schedule $schedule): JsonResponse
    {
        $this->authorize('view', $channel);

        return response()->json([
            'success' => true,
            'data' => $schedule->load(['content', 'channel']),
        ]);
    }

    public function update(Request $request, Channel $channel, Schedule $schedule): JsonResponse
    {
        $this->authorize('update', $channel);

        $validated = $request->validate([
            'content_id' => 'sometimes|exists:contents,id',
            'start_time' => 'sometimes|date',
            'end_time' => 'sometimes|date|after:start_time',
            'priority' => 'sometimes|integer|min:1|max:10',
            'status' => 'sometimes|in:scheduled,playing,completed,cancelled',
        ]);

        $schedule->update($validated);

        // Broadcast schedule update event
        broadcast(new PlayoutEvent('schedule_updated', $channel->id, $schedule->content_id));

        return response()->json([
            'success' => true,
            'data' => $schedule->fresh()->load('content'),
        ]);
    }

    public function destroy(Channel $channel, Schedule $schedule): JsonResponse
    {
        $this->authorize('update', $channel);

        $schedule->delete();

        // Broadcast schedule deletion event
        broadcast(new PlayoutEvent('schedule_deleted', $channel->id, $schedule->content_id));

        return response()->json([
            'success' => true,
            'message' => 'Schedule deleted successfully',
        ]);
    }

    public function publicIndex(Channel $channel): JsonResponse
    {
        $schedules = $channel->schedules()
            ->where('start_time', '>=', now())
            ->where('status', 'scheduled')
            ->with(['content' => function ($query) {
                $query->select(['id', 'title', 'duration', 'thumbnail_path']);
            }])
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules,
        ]);
    }
}
