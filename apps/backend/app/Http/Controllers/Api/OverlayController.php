<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Overlay;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class OverlayController extends Controller
{
    public function index(Request $request, Channel $channel): JsonResponse
    {
        $overlays = $channel->overlays()->visible()->byZIndex()->get();

        return response()->json([
            'success' => true,
            'data' => $overlays,
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:image,text,ticker,clock,logo',
            'content' => 'nullable|string',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,svg',
            'x_position' => 'sometimes|integer|min:0',
            'y_position' => 'sometimes|integer|min:0',
            'width' => 'sometimes|integer|min:1',
            'height' => 'sometimes|integer|min:1',
            'z_index' => 'sometimes|integer|min:1',
            'is_visible' => 'sometimes|boolean',
            'opacity' => 'sometimes|integer|min:0|max:100',
            'animation' => 'nullable|string',
            'style' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = 'overlay_' . time() . '.' . $file->getClientOriginalExtension();
            $imagePath = $file->storeAs('overlays', $fileName, 'public');
        }

        $overlay = $channel->overlays()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'content' => $validated['content'] ?? null,
            'image_path' => $imagePath,
            'x_position' => $validated['x_position'] ?? 0,
            'y_position' => $validated['y_position'] ?? 0,
            'width' => $validated['width'] ?? 100,
            'height' => $validated['height'] ?? 100,
            'z_index' => $validated['z_index'] ?? 1,
            'is_visible' => $validated['is_visible'] ?? true,
            'opacity' => $validated['opacity'] ?? 100,
            'animation' => $validated['animation'] ?? null,
            'style' => $validated['style'] ?? null,
            'metadata' => $validated['metadata'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $overlay,
        ], 201);
    }

    public function show(Channel $channel, Overlay $overlay): JsonResponse
    {
        if ($overlay->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Overlay does not belong to this channel',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $overlay,
        ]);
    }

    public function update(Request $request, Channel $channel, Overlay $overlay): JsonResponse
    {
        if ($overlay->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Overlay does not belong to this channel',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:image,text,ticker,clock,logo',
            'content' => 'nullable|string',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,svg',
            'x_position' => 'sometimes|integer|min:0',
            'y_position' => 'sometimes|integer|min:0',
            'width' => 'sometimes|integer|min:1',
            'height' => 'sometimes|integer|min:1',
            'z_index' => 'sometimes|integer|min:1',
            'is_visible' => 'sometimes|boolean',
            'opacity' => 'sometimes|integer|min:0|max:100',
            'animation' => 'nullable|string',
            'style' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        $imagePath = $overlay->image_path;
        if ($request->hasFile('image')) {
            // Delete old image
            if ($overlay->image_path) {
                Storage::disk('public')->delete($overlay->image_path);
            }

            $file = $request->file('image');
            $fileName = 'overlay_' . time() . '.' . $file->getClientOriginalExtension();
            $imagePath = $file->storeAs('overlays', $fileName, 'public');
        }

        $overlay->update(array_merge($validated, [
            'image_path' => $imagePath,
        ]));

        return response()->json([
            'success' => true,
            'data' => $overlay->fresh(),
        ]);
    }

    public function destroy(Channel $channel, Overlay $overlay): JsonResponse
    {
        if ($overlay->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Overlay does not belong to this channel',
            ], 404);
        }

        // Delete image from storage
        if ($overlay->image_path) {
            Storage::disk('public')->delete($overlay->image_path);
        }

        $overlay->delete();

        return response()->json([
            'success' => true,
            'message' => 'Overlay deleted successfully',
        ]);
    }

    public function updatePosition(Request $request, Channel $channel, Overlay $overlay): JsonResponse
    {
        if ($overlay->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Overlay does not belong to this channel',
            ], 404);
        }

        $validated = $request->validate([
            'x_position' => 'required|integer|min:0',
            'y_position' => 'required|integer|min:0',
            'width' => 'sometimes|integer|min:1',
            'height' => 'sometimes|integer|min:1',
        ]);

        $overlay->update($validated);

        return response()->json([
            'success' => true,
            'data' => $overlay->fresh(),
        ]);
    }

    public function toggleVisibility(Request $request, Channel $channel, Overlay $overlay): JsonResponse
    {
        if ($overlay->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Overlay does not belong to this channel',
            ], 404);
        }

        $overlay->update(['is_visible' => !$overlay->is_visible]);

        return response()->json([
            'success' => true,
            'data' => $overlay->fresh(),
        ]);
    }

    public function reorder(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'overlays' => 'required|array',
            'overlays.*.id' => 'required|integer',
            'overlays.*.z_index' => 'required|integer|min:1',
        ]);

        foreach ($validated['overlays'] as $overlayData) {
            $overlay = $channel->overlays()->find($overlayData['id']);
            if ($overlay) {
                $overlay->update(['z_index' => $overlayData['z_index']]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $channel->overlays()->byZIndex()->get(),
        ]);
    }
}
