<?php

namespace App\Services;

use App\Models\Channel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FfplayoutService
{
    private string $rpcUrl;
    private string $authToken;
    private string $configPath;

    public function __construct()
    {
        $this->rpcUrl = env('FFPLAYOUT_RPC_URL', 'http://localhost:8585');
        $this->authToken = env('FFPLAYOUT_AUTH_TOKEN', 'tv-playout-secret');
        $this->configPath = storage_path('ffplayout');
    }

    public function startChannel(Channel $channel): bool
    {
        try {
            $config = $this->generateChannelConfig($channel);
            $this->saveChannelConfig($channel, $config);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->authToken,
            ])->post("{$this->rpcUrl}/api/control", [
                'command' => 'start',
                'config' => $config,
            ]);

            if ($response->successful()) {
                Log::info("ffplayout started for channel {$channel->id}");
                return true;
            }

            Log::error("Failed to start ffplayout for channel {$channel->id}", [
                'response' => $response->body(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error("ffplayout start error: {$e->getMessage()}");
            return false;
        }
    }

    public function stopChannel(Channel $channel): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->authToken,
            ])->post("{$this->rpcUrl}/api/control", [
                'command' => 'stop',
                'channel_id' => $channel->id,
            ]);

            if ($response->successful()) {
                Log::info("ffplayout stopped for channel {$channel->id}");
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("ffplayout stop error: {$e->getMessage()}");
            return false;
        }
    }

    public function getStatus(Channel $channel): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->authToken,
            ])->get("{$this->rpcUrl}/api/status", [
                'channel_id' => $channel->id,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error("ffplayout status error: {$e->getMessage()}");
            return null;
        }
    }

    public function updatePlaylist(Channel $channel, array $playlist): bool
    {
        try {
            $playlistJson = json_encode($playlist, JSON_PRETTY_PRINT);
            $playlistPath = "{$this->configPath}/playlists/channel_{$channel->id}.json";
            
            Storage::disk('local')->put($playlistPath, $playlistJson);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->authToken,
            ])->post("{$this->rpcUrl}/api/control", [
                'command' => 'reload_playlist',
                'channel_id' => $channel->id,
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("ffplayout playlist update error: {$e->getMessage()}");
            return false;
        }
    }

    public function generateChannelConfig(Channel $channel): array
    {
        $settings = $channel->channelSettings;
        $rtmpDestinations = $channel->rtmpDestinations()->active()->get();

        $outputCommands = [];
        foreach ($rtmpDestinations as $destination) {
            $outputCommands[] = [
                'name' => $destination->name,
                'output_cmd' => $this->buildOutputCommand($destination, $settings),
            ];
        }

        return [
            'general' => [
                'stop_threshold' => 11,
                'mail_subject' => "Playout Error - Channel {$channel->name}",
                'mail_recipient' => env('FFPLAYOUT_MAIL_RECIPIENT', 'admin@example.com'),
                'mail_level' => 'ERROR',
                'mail_interval' => 30,
                'ingest_server' => false,
                'ffmpeg_filter' => $this->buildVideoFilter($settings),
                'ffmpeg_output_filter' => '',
                'processing_mode' => 'playlist',
                'processing_copy_mode' => false,
                'audio_track_index' => -1,
                'ignore_clip' => false,
                'skip_validation' => false,
            ],
            'rpc_server' => [
                'enable' => true,
                'address' => '0.0.0.0',
                'port' => 8585,
                'authorization' => $this->authToken,
            ],
            'playlist' => [
                'path' => "{$this->configPath}/playlists",
                'day_start' => '06:00:00',
                'length' => '24:00:00',
                'infinit' => true,
            ],
            'storage' => [
                'path' => '/media',
                'filler' => '/media/filler',
                'extensions' => ['mp4', 'mkv', 'webm', 'mov', 'avi', 'flv', 'mxf', 'mpg', 'mpeg'],
            ],
            'text' => [
                'font' => '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                'text_from_filename' => false,
                'style' => 'x=15:y=H-45:fontsize=24:fontcolor=#ffffff:boxcolor=#000000:box=1',
                'regex' => '^(\\d{4}-\\d{2}-\\d{2}\\.)?(.*)$',
            ],
            'task' => [
                'enable' => true,
                'path' => "{$this->configPath}/tasks",
            ],
            'out' => [
                'output_param' => $this->buildOutputParams($settings),
                'output_count' => count($outputCommands),
                'mode' => 'stream',
                'output' => $outputCommands,
            ],
        ];
    }

    private function buildOutputCommand($destination, $settings): string
    {
        $resolution = $settings->resolution ?? '1080p';
        $bitrate = $settings->bitrate ?? 5000;
        $encodingFormat = $settings->encoding_format ?? 'h264';

        $videoFilter = $this->buildVideoFilter($settings);
        $audioBitrate = (int)($bitrate * 0.1);

        return sprintf(
            'ffmpeg -re -i pipe:0 -c:v %s -preset veryfast -tune zerolatency -b:v %dk -vf %s -c:a aac -b:a %dk -ar 44100 -f flv %s',
            $encodingFormat,
            $bitrate,
            $videoFilter,
            $audioBitrate,
            $destination->full_rtmp_url
        );
    }

    private function buildOutputParams($settings): string
    {
        $resolution = $settings->resolution ?? '1080p';
        $bitrate = $settings->bitrate ?? 5000;
        $encodingFormat = $settings->encoding_format ?? 'h264';
        $audioBitrate = (int)($bitrate * 0.1);

        return sprintf(
            '-c:v %s -preset veryfast -tune zerolatency -b:v %dk -c:a aac -b:a %dk -ar 44100',
            $encodingFormat,
            $bitrate,
            $audioBitrate
        );
    }

    private function buildVideoFilter($settings): string
    {
        $resolution = $settings->resolution ?? '1080p';
        return match ($resolution) {
            '1080p' => 'scale=1920:1080',
            '720p' => 'scale=1280:720',
            '480p' => 'scale=854:480',
            '360p' => 'scale=640:360',
            default => 'scale=1920:1080',
        };
    }

    private function saveChannelConfig(Channel $channel, array $config): void
    {
        $configJson = json_encode($config, JSON_PRETTY_PRINT);
        $configPath = "{$this->configPath}/channel_{$channel->id}.json";
        
        Storage::disk('local')->put($configPath, $configJson);
    }

    public function generatePlaylistFromSchedules(Channel $channel): array
    {
        $schedules = $channel->schedules()
            ->with('content')
            ->orderBy('start_time')
            ->get();

        $playlist = [];
        foreach ($schedules as $schedule) {
            if ($schedule->content) {
                $playlist[] = [
                    'begin' => $schedule->start_time,
                    'duration' => $schedule->duration ?? 60,
                    'in' => 0,
                    'out' => $schedule->duration ?? 60,
                    'source' => "/media/{$schedule->content->file_path}",
                    'category' => $schedule->content->category ?? 'content',
                ];
            }
        }

        return $playlist;
    }

    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->rpcUrl}/api/health");
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}
