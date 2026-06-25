<?php

use App\Http\Controllers\Api\ChannelBlueprintController;
use App\Http\Controllers\Api\ChannelController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\ContentPoolController;
use App\Http\Controllers\Api\ExternalInputController;
use App\Http\Controllers\Api\ModerationSettingsController;
use App\Http\Controllers\Api\OverlayController;
use App\Http\Controllers\Api\RtmpDestinationController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\SchedulePoolController;
use App\Http\Controllers\Api\StreamController;
use App\Http\Controllers\Api\TwitchIntegrationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Channel API
    Route::apiResource('channels', ChannelController::class);
    Route::get('/channels/{channel}/schedule', [ScheduleController::class, 'index']);
    Route::post('/channels/{channel}/schedule', [ScheduleController::class, 'store']);

    // Content API
    Route::apiResource('content', ContentController::class);
    Route::post('/content/upload', [ContentController::class, 'upload']);
    Route::post('/content/import', [ContentController::class, 'importFromUrl']);
    Route::get('/content/{content}/stream-url', [ContentController::class, 'getStreamUrl']);

    // Content Pool API
    Route::apiResource('content-pools', ContentPoolController::class);
    Route::post('/content-pools/{pool}/content', [ContentPoolController::class, 'addContent']);
    Route::delete('/content-pools/{pool}/content/{content}', [ContentPoolController::class, 'removeContent']);
    Route::get('/content-pools/{pool}/next', [ContentPoolController::class, 'getNextContent']);

    // Schedule Pool API
    Route::apiResource('schedule-pools', SchedulePoolController::class);
    Route::post('/schedule-pools/{pool}/generate', [SchedulePoolController::class, 'generateSchedules']);

    // Stream API
    Route::post('/channels/{channel}/stream/start', [StreamController::class, 'start']);
    Route::post('/channels/{channel}/stream/stop', [StreamController::class, 'stop']);
    Route::post('/channels/{channel}/stream/switch', [StreamController::class, 'switch']);
    Route::get('/channels/{channel}/stream/status', [StreamController::class, 'status']);
    Route::get('/streams/ffplayout-status', [StreamController::class, 'ffplayoutStatus']);
    Route::post('/channels/{channel}/stream/update-playlist', [StreamController::class, 'updatePlaylist']);

    // RTMP Destination API
    Route::prefix('channels/{channel}')->group(function () {
        Route::apiResource('rtmp-destinations', RtmpDestinationController::class);
        Route::post('rtmp-destinations/{destination}/test', [RtmpDestinationController::class, 'testConnection']);
    });

    // External Input API
    Route::prefix('channels/{channel}')->group(function () {
        Route::apiResource('external-inputs', ExternalInputController::class);
        Route::post('external-inputs/{input}/activate', [ExternalInputController::class, 'activate']);
        Route::post('external-inputs/{input}/deactivate', [ExternalInputController::class, 'deactivate']);
        Route::post('external-inputs/{input}/test', [ExternalInputController::class, 'testConnection']);
        Route::get('external-inputs/active', [ExternalInputController::class, 'getActive']);
    });

    // Overlay API
    Route::prefix('channels/{channel}')->group(function () {
        Route::apiResource('overlays', OverlayController::class);
        Route::post('overlays/{overlay}/position', [OverlayController::class, 'updatePosition']);
        Route::post('overlays/{overlay}/toggle', [OverlayController::class, 'toggleVisibility']);
        Route::post('overlays/reorder', [OverlayController::class, 'reorder']);
    });

    // Twitch Integration API
    Route::prefix('channels/{channel}')->group(function () {
        Route::apiResource('twitch-integration', TwitchIntegrationController::class, ['only' => ['show', 'store', 'update', 'destroy']]);
        Route::post('twitch-integration/sync-title', [TwitchIntegrationController::class, 'syncTitle']);
        Route::post('twitch-integration/sync-category', [TwitchIntegrationController::class, 'syncCategory']);
        Route::post('twitch-integration/sync-schedule', [TwitchIntegrationController::class, 'syncSchedule']);
        Route::post('twitch-integration/sync-all', [TwitchIntegrationController::class, 'syncAll']);
        Route::post('twitch-integration/refresh-token', [TwitchIntegrationController::class, 'refreshAccessToken']);
        Route::get('twitch-integration/stream-status', [TwitchIntegrationController::class, 'getStreamStatus']);
    });

    // Channel Blueprint API
    Route::post('/channels/{channel}/blueprint/export', [ChannelBlueprintController::class, 'export']);
    Route::post('/blueprints/import', [ChannelBlueprintController::class, 'import']);
    Route::post('/blueprints/validate', [ChannelBlueprintController::class, 'validate']);

    // Moderation Settings API
    Route::prefix('channels/{channel}')->group(function () {
        Route::apiResource('moderation-settings', ModerationSettingsController::class, ['only' => ['show', 'store', 'update']]);
        Route::post('moderation-settings/blocked-words', [ModerationSettingsController::class, 'addBlockedWord']);
        Route::delete('moderation-settings/blocked-words', [ModerationSettingsController::class, 'removeBlockedWord']);
        Route::post('moderation-settings/blocked-users', [ModerationSettingsController::class, 'addBlockedUser']);
        Route::delete('moderation-settings/blocked-users', [ModerationSettingsController::class, 'removeBlockedUser']);
        Route::post('moderation-settings/moderators', [ModerationSettingsController::class, 'addModerator']);
        Route::delete('moderation-settings/moderators', [ModerationSettingsController::class, 'removeModerator']);
        Route::post('moderation-settings/check-message', [ModerationSettingsController::class, 'checkMessage']);
    });
});

// Public API for Next.js frontend
Route::get('/public/channels', [ChannelController::class, 'publicIndex']);
Route::get('/public/channels/{channel}/schedule', [ScheduleController::class, 'publicIndex']);

// Broadcasting authentication
Route::post('/broadcasting/auth', function (Request $request) {
    return Broadcast::auth($request);
})->middleware('auth:sanctum');
