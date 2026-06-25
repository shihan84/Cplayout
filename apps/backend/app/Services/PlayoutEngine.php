<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Content;
use App\Models\Schedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class PlayoutEngine
{
    private string $rtmpServer = 'rtmp://localhost:1935';
    private string $hlsOutputPath = '/var/www/public/hls';
    private string $ffmpegPath = '/usr/bin/ffmpeg';
    private FfplayoutService $ffplayoutService;
    private bool $useFfplayout;

    public function __construct(FfplayoutService $ffplayoutService)
    {
        $this->ffplayoutService = $ffplayoutService;
        $this->useFfplayout = env('USE_FFPLAYOUT', false) && $this->ffplayoutService->isAvailable();
    }

    public function startChannelStream(Channel $channel): bool
    {
        try {
            // Use ffplayout if available and enabled
            if ($this->useFfplayout) {
                return $this->startFfplayoutChannel($channel);
            }

            // Fallback to custom FFmpeg implementation
            return $this->startFFmpegChannel($channel);
        } catch (\Exception $e) {
            Log::error("Failed to start channel stream: {$e->getMessage()}", [
                'channel_id' => $channel->id,
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    private function startFfplayoutChannel(Channel $channel): bool
    {
        try {
            // Generate playlist from schedules
            $playlist = $this->ffplayoutService->generatePlaylistFromSchedules($channel);
            
            if (empty($playlist)) {
                Log::warning("No playlist content for channel {$channel->id}");
                return false;
            }

            // Update ffplayout playlist
            $this->ffplayoutService->updatePlaylist($channel, $playlist);

            // Start ffplayout channel
            $success = $this->ffplayoutService->startChannel($channel);

            if ($success) {
                // Store stream info in Redis
                $streamKey = $this->generateStreamKey($channel);
                Redis::set("channel:{$channel->id}:stream:status", 'live');
                Redis::set("channel:{$channel->id}:stream:key", $streamKey);
                Redis::set("channel:{$channel->id}:playout_engine", 'ffplayout');

                Log::info("ffplayout started for channel {$channel->id}");
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to start ffplayout channel: {$e->getMessage()}");
            return false;
        }
    }

    private function startFFmpegChannel(Channel $channel): bool
    {
        try {
            $currentSchedule = $this->getCurrentSchedule($channel);
            
            if (!$currentSchedule) {
                Log::warning("No current schedule for channel {$channel->id}");
                return false;
            }

            $content = $currentSchedule->content;
            if (!$content) {
                Log::warning("No content for schedule {$currentSchedule->id}");
                return false;
            }

            // Get RTMP destinations
            $destinations = $channel->rtmpDestinations()->active()->byPriority()->get();
            $backupDestinations = $destinations->filter(fn($d) => $d->is_backup)
                ->map(fn($d) => $d->full_rtmp_url)
                ->toArray();

            $streamKey = $this->generateStreamKey($channel);
            $rtmpOutput = "{$this->rtmpServer}/live/{$streamKey}";
            $hlsOutput = "{$this->hlsOutputPath}/{$channel->id}/stream.m3u8";

            // Ensure HLS directory exists
            if (!is_dir(dirname($hlsOutput))) {
                mkdir(dirname($hlsOutput), 0755, true);
            }

            $ffmpegCommand = $this->buildFFmpegCommand($content, $rtmpOutput, $hlsOutput, $backupDestinations);
            
            Log::info("Starting FFmpeg for channel {$channel->id}", [
                'command' => $ffmpegCommand,
                'stream_key' => $streamKey,
                'destinations' => count($backupDestinations) + 1,
            ]);

            // Start FFmpeg process
            $process = $this->startFFmpegProcess($ffmpegCommand);
            
            if ($process) {
                // Store process info in Redis for monitoring
                Redis::set("channel:{$channel->id}:stream:pid", $process['pid']);
                Redis::set("channel:{$channel->id}:stream:status", 'live');
                Redis::set("channel:{$channel->id}:stream:key", $streamKey);
                Redis::set("channel:{$channel->id}:current_schedule", $currentSchedule->id);
                Redis::set("channel:{$channel->id}:destinations", json_encode($destinations->pluck('id')));
                Redis::set("channel:{$channel->id}:playout_engine", 'ffmpeg');

                // Update schedule status
                $currentSchedule->update(['status' => 'playing']);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to start FFmpeg channel: {$e->getMessage()}");
            return false;
        }
    }

    public function stopChannelStream(Channel $channel): bool
    {
        try {
            $playoutEngine = Redis::get("channel:{$channel->id}:playout_engine");

            // Use ffplayout if that's the current engine
            if ($playoutEngine === 'ffplayout' && $this->useFfplayout) {
                return $this->stopFfplayoutChannel($channel);
            }

            // Fallback to FFmpeg stop
            return $this->stopFFmpegChannel($channel);
        } catch (\Exception $e) {
            Log::error("Failed to stop channel stream: {$e->getMessage()}");
            return false;
        }
    }

    private function stopFfplayoutChannel(Channel $channel): bool
    {
        try {
            $success = $this->ffplayoutService->stopChannel($channel);

            if ($success) {
                // Clean up Redis
                Redis::del("channel:{$channel->id}:stream:status");
                Redis::del("channel:{$channel->id}:stream:key");
                Redis::del("channel:{$channel->id}:playout_engine");

                Log::info("ffplayout stopped for channel {$channel->id}");
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to stop ffplayout channel: {$e->getMessage()}");
            return false;
        }
    }

    private function stopFFmpegChannel(Channel $channel): bool
    {
        try {
            $pid = Redis::get("channel:{$channel->id}:stream:pid");
            
            if ($pid) {
                // Kill FFmpeg process
                exec("kill -9 {$pid} 2>&1", $output, $returnCode);
                
                // Clean up Redis
                Redis::del("channel:{$channel->id}:stream:pid");
                Redis::del("channel:{$channel->id}:stream:status");
                Redis::del("channel:{$channel->id}:stream:key");
                Redis::del("channel:{$channel->id}:current_schedule");
                Redis::del("channel:{$channel->id}:playout_engine");

                // Update current schedule status
                $currentScheduleId = Redis::get("channel:{$channel->id}:current_schedule");
                if ($currentScheduleId) {
                    $schedule = Schedule::find($currentScheduleId);
                    if ($schedule) {
                        $schedule->update(['status' => 'completed']);
                    }
                }

                Log::info("Stopped FFmpeg stream for channel {$channel->id}");
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to stop FFmpeg channel: {$e->getMessage()}");
            return false;
        }
    }

    public function getChannelStreamStatus(Channel $channel): array
    {
        $pid = Redis::get("channel:{$channel->id}:stream:pid");
        $status = Redis::get("channel:{$channel->id}:stream:status") ?? 'idle';
        $streamKey = Redis::get("channel:{$channel->id}:stream:key");
        $currentScheduleId = Redis::get("channel:{$channel->id}:current_schedule");

        $isRunning = false;
        if ($pid) {
            $isRunning = $this->isProcessRunning($pid);
        }

        return [
            'status' => $isRunning ? $status : 'idle',
            'stream_key' => $streamKey,
            'rtmp_url' => $isRunning ? "{$this->rtmpServer}/live/{$streamKey}" : null,
            'hls_url' => $isRunning ? "/hls/{$channel->id}/stream.m3u8" : null,
            'current_schedule_id' => $currentScheduleId,
            'pid' => $pid,
            'is_running' => $isRunning,
        ];
    }

    public function switchToNextContent(Channel $channel): bool
    {
        try {
            // Stop current stream
            $this->stopChannelStream($channel);

            // Get next schedule
            $nextSchedule = Schedule::where('channel_id', $channel->id)
                ->where('start_time', '>', now())
                ->where('status', 'scheduled')
                ->orderBy('start_time')
                ->first();

            if ($nextSchedule) {
                // Start new stream
                return $this->startChannelStream($channel);
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to switch content: {$e->getMessage()}");
            return false;
        }
    }

    private function getCurrentSchedule(Channel $channel): ?Schedule
    {
        return Schedule::where('channel_id', $channel->id)
            ->where('start_time', '<=', now())
            ->where('end_time', '>', now())
            ->where('status', 'scheduled')
            ->orderBy('start_time')
            ->first();
    }

    private function buildFFmpegCommand(Content $content, string $rtmpOutput, string $hlsOutput, array $backupDestinations = []): string
    {
        $input = $this->getInputPath($content);
        $channelSettings = $content->channels()->first()?->channelSettings;
        
        $resolution = $channelSettings->resolution ?? '1080p';
        $bitrate = $channelSettings->bitrate ?? 5000;
        $encodingFormat = $channelSettings->encoding_format ?? 'h264';

        $videoFilter = $this->buildVideoFilter($resolution);
        $audioBitrate = (int)($bitrate * 0.1); // 10% for audio

        // Build tee outputs for multiple destinations
        $outputs = "[f=flv]{$rtmpOutput}|[f=hls]{$hlsOutput}";
        
        foreach ($backupDestinations as $destination) {
            $outputs .= "|[f=flv]{$destination}";
        }

        $command = [
            $this->ffmpegPath,
            '-re', // Read input at native frame rate
            '-i', $input,
            '-c:v', $encodingFormat,
            '-b:v', "{$bitrate}k",
            '-maxrate', "{$bitrate}k",
            '-bufsize', "2*{$bitrate}k",
            '-vf', $videoFilter,
            '-c:a', 'aac',
            '-b:a', "{$audioBitrate}k",
            '-ar', '44100',
            '-f', 'tee',
            '-map', '0:v',
            '-map', '0:a',
            $outputs,
        ];

        return implode(' ', array_map('escapeshellarg', $command));
    }

    private function getInputPath(Content $content): string
    {
        return match ($content->source) {
            'upload' => storage_path("app/public/{$content->file_path}"),
            'youtube', 'twitch', 'vimeo' => $content->source_id,
            'rtmp' => $content->source_id,
            'hls' => $content->source_id,
            default => throw new \Exception("Unsupported content source: {$content->source}"),
        };
    }

    private function buildVideoFilter(string $resolution): string
    {
        return match ($resolution) {
            '1080p' => 'scale=1920:1080',
            '720p' => 'scale=1280:720',
            '480p' => 'scale=854:480',
            '360p' => 'scale=640:360',
            default => 'scale=1920:1080',
        };
    }

    private function startFFmpegProcess(string $command): ?array
    {
        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open("nohup {$command} > /dev/null 2>&1 & echo $!", $descriptorspec, $pipes);

        if (is_resource($process)) {
            $pid = (int)trim(stream_get_contents($pipes[1]));
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);

            return ['pid' => $pid];
        }

        return null;
    }

    private function isProcessRunning(int $pid): bool
    {
        $output = [];
        exec("ps -p {$pid} 2>&1", $output, $returnCode);
        return $returnCode === 0;
    }

    private function generateStreamKey(Channel $channel): string
    {
        return Str::random(32);
    }

    public function getStreamStats(Channel $channel): array
    {
        $status = $this->getChannelStreamStatus($channel);
        
        if (!$status['is_running']) {
            return [
                'status' => 'idle',
                'viewer_count' => 0,
                'bitrate' => 0,
                'fps' => 0,
            ];
        }

        // Get stream stats from MediaMTX or other monitoring
        // This is a placeholder implementation
        return [
            'status' => $status['status'],
            'viewer_count' => Redis::get("channel:{$channel->id}:viewers") ?? 0,
            'bitrate' => $status['current_schedule_id'] ? 5000 : 0,
            'fps' => 30,
        ];
    }
}
