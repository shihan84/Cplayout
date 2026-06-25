<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ExternalInput;
use App\Services\LiveBridgeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ExternalInputController extends Controller
{
    private LiveBridgeService $liveBridgeService;

    public function __construct(LiveBridgeService $liveBridgeService)
    {
        $this->liveBridgeService = $liveBridgeService;
    }

    public function index(Request $request, Channel $channel): JsonResponse
    {
        $inputs = $channel->externalInputs()->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $inputs,
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:rtmp,hls,srt,udp',
            'source_url' => 'required|url',
            'auto_takeover' => 'sometimes|boolean',
            'priority' => 'sometimes|integer|min:0',
            'metadata' => 'nullable|array',
        ]);

        $input = $channel->externalInputs()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'source_url' => $validated['source_url'],
            'auto_takeover' => $validated['auto_takeover'] ?? false,
            'priority' => $validated['priority'] ?? 0,
            'status' => 'idle',
            'metadata' => $validated['metadata'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $input,
        ], 201);
    }

    public function show(Channel $channel, ExternalInput $input): JsonResponse
    {
        if ($input->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Input does not belong to this channel',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $input,
        ]);
    }

    public function update(Request $request, Channel $channel, ExternalInput $input): JsonResponse
    {
        if ($input->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Input does not belong to this channel',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:rtmp,hls,srt,udp',
            'source_url' => 'sometimes|url',
            'is_active' => 'sometimes|boolean',
            'auto_takeover' => 'sometimes|boolean',
            'priority' => 'sometimes|integer|min:0',
            'status' => 'sometimes|in:idle,connected,disconnected,error',
            'metadata' => 'nullable|array',
        ]);

        $input->update($validated);

        return response()->json([
            'success' => true,
            'data' => $input->fresh(),
        ]);
    }

    public function destroy(Channel $channel, ExternalInput $input): JsonResponse
    {
        if ($input->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Input does not belong to this channel',
            ], 404);
        }

        // Deactivate if active
        if ($input->is_active) {
            $this->liveBridgeService->deactivateExternalInput($channel, $input);
        }

        $input->delete();

        return response()->json([
            'success' => true,
            'message' => 'External input deleted successfully',
        ]);
    }

    public function activate(Request $request, Channel $channel, ExternalInput $input): JsonResponse
    {
        if ($input->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Input does not belong to this channel',
            ], 404);
        }

        $success = $this->liveBridgeService->activateExternalInput($channel, $input);

        if (!$success) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to activate external input',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $input->fresh(),
            'message' => 'External input activated successfully',
        ]);
    }

    public function deactivate(Request $request, Channel $channel, ExternalInput $input): JsonResponse
    {
        if ($input->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Input does not belong to this channel',
            ], 404);
        }

        $success = $this->liveBridgeService->deactivateExternalInput($channel, $input);

        if (!$success) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to deactivate external input',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $input->fresh(),
            'message' => 'External input deactivated successfully',
        ]);
    }

    public function testConnection(Request $request, Channel $channel, ExternalInput $input): JsonResponse
    {
        if ($input->channel_id !== $channel->id) {
            return response()->json([
                'success' => false,
                'error' => 'Input does not belong to this channel',
            ], 404);
        }

        // Test connection based on input type
        $isConnected = match ($input->type) {
            'rtmp' => $this->testRtmpConnection($input->source_url),
            'hls' => $this->testHlsConnection($input->source_url),
            'srt' => $this->testSrtConnection($input->source_url),
            'udp' => $this->testUdpConnection($input->source_url),
            default => false,
        };

        $input->update([
            'status' => $isConnected ? 'connected' : 'error',
            'metadata' => array_merge($input->metadata ?? [], [
                'last_test' => now()->toISOString(),
                'last_test_result' => $isConnected ? 'success' : 'failed',
            ]),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'connected' => $isConnected,
                'input' => $input->fresh(),
            ],
        ]);
    }

    public function getActive(Request $request, Channel $channel): JsonResponse
    {
        $activeInput = $this->liveBridgeService->getActiveExternalInput($channel);

        return response()->json([
            'success' => true,
            'data' => $activeInput,
        ]);
    }

    private function testRtmpConnection(string $url): bool
    {
        $command = sprintf(
            '%s %s %s %s',
            escapeshellcmd('/usr/bin/ffprobe'),
            escapeshellarg($url),
            escapeshellarg('-v error'),
            '2>&1'
        );

        exec($command, $output, $returnCode);
        return $returnCode === 0;
    }

    private function testHlsConnection(string $url): bool
    {
        $command = sprintf(
            '%s %s %s %s',
            escapeshellcmd('/usr/bin/ffprobe'),
            escapeshellarg($url),
            escapeshellarg('-v error'),
            '2>&1'
        );

        exec($command, $output, $returnCode);
        return $returnCode === 0;
    }

    private function testSrtConnection(string $url): bool
    {
        $command = sprintf(
            '%s %s %s %s',
            escapeshellcmd('/usr/bin/ffprobe'),
            escapeshellarg($url),
            escapeshellarg('-v error'),
            '2>&1'
        );

        exec($command, $output, $returnCode);
        return $returnCode === 0;
    }

    private function testUdpConnection(string $url): bool
    {
        $command = sprintf(
            '%s %s %s %s',
            escapeshellcmd('/usr/bin/ffprobe'),
            escapeshellarg($url),
            escapeshellarg('-v error -timeout 5000000'),
            '2>&1'
        );

        exec($command, $output, $returnCode);
        return $returnCode === 0;
    }
}
