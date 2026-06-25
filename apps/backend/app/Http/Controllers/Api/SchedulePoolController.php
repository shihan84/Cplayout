<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchedulePool;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SchedulePoolController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $channelId = $request->query('channel_id');
        $query = SchedulePool::with(['contentPool', 'channel']);

        if ($channelId) {
            $query->where('channel_id', $channelId);
        }

        $pools = $query->orderBy('priority')->get();

        return response()->json([
            'success' => true,
            'data' => $pools,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'channel_id' => 'required|exists:channels,id',
            'content_pool_id' => 'nullable|exists:content_pools,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_time' => 'required|date_format:H:i:s',
            'end_time' => 'required|date_format:H:i:s|after:start_time',
            'days_of_week' => 'array',
            'days_of_week.*' => 'integer|min:1|max:7',
            'is_active' => 'boolean',
            'priority' => 'integer',
            'metadata' => 'nullable|array',
        ]);

        $pool = SchedulePool::create($validated);

        return response()->json([
            'success' => true,
            'data' => $pool,
        ], 201);
    }

    public function show(SchedulePool $pool): JsonResponse
    {
        $pool->load(['contentPool', 'channel', 'schedules']);

        return response()->json([
            'success' => true,
            'data' => $pool,
        ]);
    }

    public function update(Request $request, SchedulePool $pool): JsonResponse
    {
        $validated = $request->validate([
            'content_pool_id' => 'nullable|exists:content_pools,id',
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'start_time' => 'sometimes|date_format:H:i:s',
            'end_time' => 'sometimes|date_format:H:i:s|after:start_time',
            'days_of_week' => 'sometimes|array',
            'days_of_week.*' => 'integer|min:1|max:7',
            'is_active' => 'sometimes|boolean',
            'priority' => 'sometimes|integer',
            'metadata' => 'nullable|array',
        ]);

        $pool->update($validated);

        return response()->json([
            'success' => true,
            'data' => $pool->fresh(),
        ]);
    }

    public function destroy(SchedulePool $pool): JsonResponse
    {
        $pool->delete();

        return response()->json([
            'success' => true,
            'message' => 'Schedule pool deleted successfully',
        ]);
    }

    public function generateSchedules(Request $request, SchedulePool $pool): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $date = new \DateTime($validated['date']);
        $pool->generateSchedulesForDate($date);

        return response()->json([
            'success' => true,
            'message' => 'Schedules generated successfully',
            'data' => $pool->schedules,
        ]);
    }
}
