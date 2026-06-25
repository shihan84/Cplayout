<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ContentPool;
use App\Models\SchedulePool;
use App\Models\RtmpDestination;
use App\Models\ExternalInput;
use App\Models\Overlay;
use App\Models\ChannelRole;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChannelBlueprintController extends Controller
{
    public function export(Request $request, Channel $channel): JsonResponse
    {
        $blueprint = [
            'version' => '1.0',
            'exported_at' => now()->toISOString(),
            'channel' => [
                'name' => $channel->name,
                'description' => $channel->description,
                'category' => $channel->category,
                'language' => $channel->language,
                'target_audience' => $channel->target_audience,
                'branding_assets' => $channel->branding_assets,
                'metadata' => $channel->metadata,
            ],
            'channel_settings' => $channel->channelSettings ? [
                'resolution' => $channel->channelSettings->resolution,
                'bitrate' => $channel->channelSettings->bitrate,
                'encoding_format' => $channel->channelSettings->encoding_format,
                'metadata' => $channel->channelSettings->metadata,
            ] : null,
            'content_pools' => $channel->contentPools->map(function ($pool) {
                return [
                    'name' => $pool->name,
                    'description' => $pool->description,
                    'type' => $pool->type,
                    'is_active' => $pool->is_active,
                    'priority' => $pool->priority,
                    'metadata' => $pool->metadata,
                ];
            })->toArray(),
            'schedule_pools' => $channel->schedulePools->map(function ($pool) {
                return [
                    'name' => $pool->name,
                    'description' => $pool->description,
                    'start_time' => $pool->start_time,
                    'end_time' => $pool->end_time,
                    'days_of_week' => $pool->days_of_week,
                    'is_active' => $pool->is_active,
                    'priority' => $pool->priority,
                    'metadata' => $pool->metadata,
                ];
            })->toArray(),
            'rtmp_destinations' => $channel->rtmpDestinations->map(function ($dest) {
                return [
                    'name' => $dest->name,
                    'rtmp_url' => $dest->rtmp_url,
                    'is_primary' => $dest->is_primary,
                    'is_backup' => $dest->is_backup,
                    'priority' => $dest->priority,
                    'metadata' => $dest->metadata,
                ];
            })->toArray(),
            'external_inputs' => $channel->externalInputs->map(function ($input) {
                return [
                    'name' => $input->name,
                    'type' => $input->type,
                    'source_url' => $input->source_url,
                    'auto_takeover' => $input->auto_takeover,
                    'priority' => $input->priority,
                    'metadata' => $input->metadata,
                ];
            })->toArray(),
            'overlays' => $channel->overlays->map(function ($overlay) {
                return [
                    'name' => $overlay->name,
                    'type' => $overlay->type,
                    'content' => $overlay->content,
                    'x_position' => $overlay->x_position,
                    'y_position' => $overlay->y_position,
                    'width' => $overlay->width,
                    'height' => $overlay->height,
                    'z_index' => $overlay->z_index,
                    'opacity' => $overlay->opacity,
                    'animation' => $overlay->animation,
                    'style' => $overlay->style,
                ];
            })->toArray(),
            'channel_roles' => $channel->channelRoles->map(function ($role) {
                return [
                    'role' => $role->role,
                ];
            })->toArray(),
        ];

        return response()->json([
            'success' => true,
            'data' => $blueprint,
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'blueprint' => 'required|array',
            'channel_name' => 'required|string|max:255',
        ]);

        $blueprint = $validated['blueprint'];
        $channelName = $validated['channel_name'];

        try {
            // Create new channel
            $channel = Channel::create([
                'user_id' => $request->user()->id,
                'name' => $channelName,
                'description' => $blueprint['channel']['description'] ?? null,
                'category' => $blueprint['channel']['category'] ?? null,
                'language' => $blueprint['channel']['language'] ?? null,
                'target_audience' => $blueprint['channel']['target_audience'] ?? null,
                'branding_assets' => $blueprint['channel']['branding_assets'] ?? null,
                'metadata' => $blueprint['channel']['metadata'] ?? null,
                'status' => 'active',
            ]);

            // Import channel settings
            if (isset($blueprint['channel_settings'])) {
                $channel->channelSettings()->create([
                    'resolution' => $blueprint['channel_settings']['resolution'] ?? '1080p',
                    'bitrate' => $blueprint['channel_settings']['bitrate'] ?? '5000',
                    'encoding_format' => $blueprint['channel_settings']['encoding_format'] ?? 'h264',
                    'metadata' => $blueprint['channel_settings']['metadata'] ?? null,
                ]);
            }

            // Import content pools
            foreach ($blueprint['content_pools'] ?? [] as $poolData) {
                $channel->contentPools()->create([
                    'name' => $poolData['name'],
                    'description' => $poolData['description'] ?? null,
                    'type' => $poolData['type'] ?? 'sequential',
                    'is_active' => $poolData['is_active'] ?? true,
                    'priority' => $poolData['priority'] ?? 0,
                    'metadata' => $poolData['metadata'] ?? null,
                ]);
            }

            // Import schedule pools
            foreach ($blueprint['schedule_pools'] ?? [] as $poolData) {
                $channel->schedulePools()->create([
                    'name' => $poolData['name'],
                    'description' => $poolData['description'] ?? null,
                    'start_time' => $poolData['start_time'] ?? '00:00:00',
                    'end_time' => $poolData['end_time'] ?? '23:59:59',
                    'days_of_week' => $poolData['days_of_week'] ?? [1, 2, 3, 4, 5, 6, 7],
                    'is_active' => $poolData['is_active'] ?? true,
                    'priority' => $poolData['priority'] ?? 0,
                    'metadata' => $poolData['metadata'] ?? null,
                ]);
            }

            // Import RTMP destinations (without stream keys for security)
            foreach ($blueprint['rtmp_destinations'] ?? [] as $destData) {
                $channel->rtmpDestinations()->create([
                    'name' => $destData['name'],
                    'rtmp_url' => $destData['rtmp_url'],
                    'stream_key' => '', // User must set their own stream key
                    'is_primary' => $destData['is_primary'] ?? false,
                    'is_backup' => $destData['is_backup'] ?? false,
                    'priority' => $destData['priority'] ?? 0,
                    'status' => 'active',
                    'metadata' => $destData['metadata'] ?? null,
                ]);
            }

            // Import external inputs
            foreach ($blueprint['external_inputs'] ?? [] as $inputData) {
                $channel->externalInputs()->create([
                    'name' => $inputData['name'],
                    'type' => $inputData['type'],
                    'source_url' => $inputData['source_url'],
                    'auto_takeover' => $inputData['auto_takeover'] ?? false,
                    'priority' => $inputData['priority'] ?? 0,
                    'status' => 'idle',
                    'metadata' => $inputData['metadata'] ?? null,
                ]);
            }

            // Import overlays (without images)
            foreach ($blueprint['overlays'] ?? [] as $overlayData) {
                $channel->overlays()->create([
                    'name' => $overlayData['name'],
                    'type' => $overlayData['type'],
                    'content' => $overlayData['content'] ?? null,
                    'image_path' => null, // User must upload their own images
                    'x_position' => $overlayData['x_position'] ?? 0,
                    'y_position' => $overlayData['y_position'] ?? 0,
                    'width' => $overlayData['width'] ?? 100,
                    'height' => $overlayData['height'] ?? 100,
                    'z_index' => $overlayData['z_index'] ?? 1,
                    'is_visible' => true,
                    'opacity' => $overlayData['opacity'] ?? 100,
                    'animation' => $overlayData['animation'] ?? null,
                    'style' => $overlayData['style'] ?? null,
                    'metadata' => null,
                ]);
            }

            // Import channel roles (without user assignments)
            foreach ($blueprint['channel_roles'] ?? [] as $roleData) {
                // Don't assign users from blueprint for security
                // Just record the role structure
            }

            return response()->json([
                'success' => true,
                'data' => $channel->fresh()->load(['channelSettings', 'contentPools', 'schedulePools', 'rtmpDestinations', 'externalInputs', 'overlays']),
                'message' => 'Channel blueprint imported successfully. Note: You will need to configure stream keys, upload overlay images, and assign users.',
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function validate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'blueprint' => 'required|array',
        ]);

        $blueprint = $validated['blueprint'];
        $errors = [];

        // Validate blueprint structure
        if (!isset($blueprint['version'])) {
            $errors[] = 'Missing blueprint version';
        }

        if (!isset($blueprint['channel'])) {
            $errors[] = 'Missing channel data';
        }

        if (!isset($blueprint['channel']['name'])) {
            $errors[] = 'Missing channel name in blueprint';
        }

        // Validate content pools
        foreach ($blueprint['content_pools'] ?? [] as $index => $pool) {
            if (!isset($pool['name'])) {
                $errors[] = "Content pool at index {$index} missing name";
            }
            if (!isset($pool['type'])) {
                $errors[] = "Content pool at index {$index} missing type";
            }
        }

        // Validate schedule pools
        foreach ($blueprint['schedule_pools'] ?? [] as $index => $pool) {
            if (!isset($pool['name'])) {
                $errors[] = "Schedule pool at index {$index} missing name";
            }
        }

        return response()->json([
            'success' => empty($errors),
            'data' => [
                'valid' => empty($errors),
                'errors' => $errors,
            ],
        ]);
    }
}
