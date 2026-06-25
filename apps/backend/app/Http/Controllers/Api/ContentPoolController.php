<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContentPool;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ContentPoolController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $channelId = $request->query('channel_id');
        $query = ContentPool::with(['contents', 'channel']);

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
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:sequential,random,weighted',
            'is_active' => 'boolean',
            'priority' => 'integer',
            'metadata' => 'nullable|array',
        ]);

        $pool = ContentPool::create($validated);

        return response()->json([
            'success' => true,
            'data' => $pool,
        ], 201);
    }

    public function show(ContentPool $pool): JsonResponse
    {
        $pool->load(['contents', 'channel']);

        return response()->json([
            'success' => true,
            'data' => $pool,
        ]);
    }

    public function update(Request $request, ContentPool $pool): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'type' => 'sometimes|in:sequential,random,weighted',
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

    public function destroy(ContentPool $pool): JsonResponse
    {
        $pool->delete();

        return response()->json([
            'success' => true,
            'message' => 'Content pool deleted successfully',
        ]);
    }

    public function addContent(Request $request, ContentPool $pool): JsonResponse
    {
        $validated = $request->validate([
            'content_id' => 'required|exists:contents,id',
            'weight' => 'integer|min:1',
            'order' => 'integer|min:0',
            'metadata' => 'nullable|array',
        ]);

        $pool->contents()->attach($validated['content_id'], [
            'weight' => $validated['weight'] ?? 1,
            'order' => $validated['order'] ?? 0,
            'metadata' => $validated['metadata'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Content added to pool successfully',
        ]);
    }

    public function removeContent(ContentPool $pool, Content $content): JsonResponse
    {
        $pool->contents()->detach($content->id);

        return response()->json([
            'success' => true,
            'message' => 'Content removed from pool successfully',
        ]);
    }

    public function getNextContent(ContentPool $pool): JsonResponse
    {
        $content = $pool->getNextContent();

        return response()->json([
            'success' => true,
            'data' => $content,
        ]);
    }
}
