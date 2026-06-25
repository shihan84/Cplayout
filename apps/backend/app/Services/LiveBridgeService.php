<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\ExternalInput;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class LiveBridgeService
{
    private PlayoutEngine $playoutEngine;

    public function __construct(PlayoutEngine $playoutEngine)
    {
        $this->playoutEngine = $playoutEngine;
    }

    public function activateExternalInput(Channel $channel, ExternalInput $input): bool
    {
        try {
            if ($input->channel_id !== $channel->id) {
                throw new \Exception('Input does not belong to this channel');
            }

            // Stop current stream
            $this->playoutEngine->stopChannelStream($channel);

            // Activate external input
            $input->connect();

            // Build FFmpeg command for external input
            $streamKey = $this->playoutEngine->generateStreamKey($channel);
            $rtmpOutput = "rtmp://localhost:1935/live/{$streamKey}";
            $hlsOutput = "/var/www/public/hls/{$channel->id}/stream.m3u8";

            $ffmpegCommand = $this->buildExternalInputCommand($input, $rtmpOutput, $hlsOutput);

            Log::info("Activating external input for channel {$channel->id}", [
                'input_id' => $input->id,
                'input_type' => $input->type,
                'source_url' => $input->source_url,
            ]);

            // Start FFmpeg process
            $process = $this->startFFmpegProcess($ffmpegCommand);

            if ($process) {
                // Store process info in Redis
                Redis::set("channel:{$channel->id}:stream:pid", $process['pid']);
                Redis::set("channel:{$channel->id}:stream:status", 'live_bridge');
                Redis::set("channel:{$channel->id}:stream:key", $streamKey);
                Redis::set("channel:{$channel->id}:external_input", $input->id);

                // Mark input as active
                $input->update(['is_active' => true]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to activate external input: {$e->getMessage()}", [
                'channel_id' => $channel->id,
                'input_id' => $input->id,
                'trace' => $e->getTraceAsString(),
            ]);
            $input->setError($e->getMessage());
            return false;
        }
    }

    public function deactivateExternalInput(Channel $channel, ExternalInput $input): bool
    {
        try {
            // Stop current stream
            $this->playoutEngine->stopChannelStream($channel);

            // Deactivate input
            $input->disconnect();
            $input->update(['is_active' => false]);

            // Clear external input from Redis
            Redis::del("channel:{$channel->id}:external_input");

            Log::info("Deactivated external input for channel {$channel->id}", [
                'input_id' => $input->id,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to deactivate external input: {$e->getMessage()}");
            return false;
        }
    }

    public function checkAutoTakeover(Channel $channel): ?ExternalInput
    {
        // Get active auto-takeover inputs
        $autoTakeoverInputs = $channel->externalInputs()
            ->active()
            ->autoTakeover()
            ->byPriority()
            ->get();

        foreach ($autoTakeoverInputs as $input) {
            if ($this->isInputAvailable($input)) {
                Log::info("Auto-taking over with external input", [
                    'channel_id' => $channel->id,
                    'input_id' => $input->id,
                ]);

                $this->activateExternalInput($channel, $input);
                return $input;
            }
        }

        return null;
    }

    private function isInputAvailable(ExternalInput $input): bool
    {
        // Check if input is connected and has signal
        return $input->status === 'connected' && $this->testInputConnection($input);
    }

    private function testInputConnection(ExternalInput $input): bool
    {
        try {
            $command = match ($input->type) {
                'rtmp' => $this->testRtmpConnection($input->source_url),
                'hls' => $this->testHlsConnection($input->source_url),
                'srt' => $this->testSrtConnection($input->source_url),
                'udp' => $this->testUdpConnection($input->source_url),
                default => false,
            };

            return $command;
        } catch (\Exception $e) {
            return false;
        }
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
        // SRT connection testing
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

    private function buildExternalInputCommand(ExternalInput $input, string $rtmpOutput, string $hlsOutput): string
    {
        $inputArgs = match ($input->type) {
            'rtmp' => "-i {$input->source_url}",
            'hls' => "-i {$input->source_url}",
            'srt' => "-i {$input->source_url}",
            'udp' => "-i {$input->source_url}",
            default => throw new \Exception("Unsupported input type: {$input->type}"),
        };

        $channelSettings = $input->channel->channelSettings;
        $resolution = $channelSettings->resolution ?? '1080p';
        $bitrate = $channelSettings->bitrate ?? 5000;
        $encodingFormat = $channelSettings->encoding_format ?? 'h264';

        $videoFilter = $this->buildVideoFilter($resolution);
        $audioBitrate = (int)($bitrate * 0.1);

        $command = sprintf(
            '%s %s %s %s %s %s %s %s %s %s %s %s %s %s',
            escapeshellcmd('/usr/bin/ffmpeg'),
            '-re',
            $inputArgs,
            escapeshellarg('-c:v'),
            escapeshellarg($encodingFormat),
            escapeshellarg('-b:v'),
            escapeshellarg("{$bitrate}k"),
            escapeshellarg('-maxrate'),
            escapeshellarg("{$bitrate}k"),
            escapeshellarg('-bufsize'),
            escapeshellarg("2*{$bitrate}k"),
            escapeshellarg('-vf'),
            escapeshellarg($videoFilter),
            escapeshellarg('-c:a'),
            escapeshellarg('aac'),
            escapeshellarg('-b:a'),
            escapeshellarg("{$audioBitrate}k"),
            escapeshellarg('-ar'),
            escapeshellarg('44100'),
            escapeshellarg('-f'),
            escapeshellarg('tee'),
            escapeshellarg('-map'),
            escapeshellarg('0:v'),
            escapeshellarg('-map'),
            escapeshellarg('0:a'),
            escapeshellarg("[f=flv]{$rtmpOutput}|[f=hls]{$hlsOutput}")
        );

        return $command;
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

    public function getActiveExternalInput(Channel $channel): ?ExternalInput
    {
        $inputId = Redis::get("channel:{$channel->id}:external_input");
        if ($inputId) {
            return ExternalInput::find($inputId);
        }
        return null;
    }
}
