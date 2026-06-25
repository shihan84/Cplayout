<?php

namespace App\Services;

use App\Models\Content;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContentIngestionService
{
    private string $ytDlpPath = '/usr/local/bin/yt-dlp';
    private string $downloadPath = '/var/www/storage/app/public/content';

    public function ingestFromUrl(string $url, string $type, array $metadata = []): Content
    {
        try {
            // Validate URL type
            $source = $this->detectSource($url);
            
            if (!in_array($source, ['youtube', 'twitch', 'vimeo'])) {
                throw new \Exception("Unsupported source: {$source}");
            }

            // Get video metadata
            $videoInfo = $this->getVideoInfo($url);
            
            if (!$videoInfo) {
                throw new \Exception("Failed to fetch video information");
            }

            // Download video
            $filePath = $this->downloadVideo($url, $videoInfo['id']);
            
            if (!$filePath) {
                throw new \Exception("Failed to download video");
            }

            // Get file size
            $fullPath = storage_path("app/public/{$filePath}");
            $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;

            // Get duration
            $duration = $videoInfo['duration'] ?? $this->getVideoDuration($fullPath);

            // Generate thumbnail
            $thumbnailPath = $this->generateThumbnail($fullPath);

            // Create content record
            $content = Content::create([
                'user_id' => $metadata['user_id'] ?? null,
                'title' => $videoInfo['title'] ?? 'Imported Content',
                'description' => $videoInfo['description'] ?? null,
                'type' => $type,
                'source' => $source,
                'source_id' => $url,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'duration' => $duration,
                'thumbnail_path' => $thumbnailPath,
                'status' => 'active',
                'metadata' => array_merge($metadata, [
                    'original_url' => $url,
                    'video_id' => $videoInfo['id'],
                    'uploader' => $videoInfo['uploader'] ?? null,
                    'upload_date' => $videoInfo['upload_date'] ?? null,
                ]),
            ]);

            Log::info("Content ingested successfully", [
                'content_id' => $content->id,
                'source' => $source,
                'url' => $url,
            ]);

            return $content;
        } catch (\Exception $e) {
            Log::error("Content ingestion failed", [
                'url' => $url,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    private function detectSource(string $url): string
    {
        if (preg_match('/youtube\.com|youtu\.be/', $url)) {
            return 'youtube';
        }
        
        if (preg_match('/twitch\.tv/', $url)) {
            return 'twitch';
        }
        
        if (preg_match('/vimeo\.com/', $url)) {
            return 'vimeo';
        }

        return 'unknown';
    }

    private function getVideoInfo(string $url): ?array
    {
        $command = escapeshellcmd($this->ytDlpPath) . ' ' . escapeshellarg('--dump-json') . ' ' . escapeshellarg($url);
        $output = shell_exec($command);

        if (!$output) {
            return null;
        }

        $data = json_decode($output, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        return [
            'id' => $data['id'] ?? null,
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'duration' => $data['duration'] ?? null,
            'uploader' => $data['uploader'] ?? null,
            'upload_date' => $data['upload_date'] ?? null,
            'thumbnail' => $data['thumbnail'] ?? null,
        ];
    }

    private function downloadVideo(string $url, string $videoId): ?string
    {
        $fileName = Str::uuid() . '.mp4';
        $outputPath = $this->downloadPath . '/' . $fileName;

        // Ensure directory exists
        if (!is_dir($this->downloadPath)) {
            mkdir($this->downloadPath, 0755, true);
        }

        $command = sprintf(
            '%s %s %s %s %s %s',
            escapeshellcmd($this->ytDlpPath),
            escapeshellarg('-f'),
            escapeshellarg('best[ext=mp4]/best'),
            escapeshellarg('-o'),
            escapeshellarg($outputPath),
            escapeshellarg($url)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || !file_exists($outputPath)) {
            return null;
        }

        return 'content/' . $fileName;
    }

    private function getVideoDuration(string $filePath): ?int
    {
        $command = sprintf(
            '%s %s %s %s',
            escapeshellcmd('/usr/bin/ffprobe'),
            escapeshellarg('-v'),
            escapeshellarg('error'),
            escapeshellarg('-show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . $filePath)
        );

        $output = shell_exec($command);
        
        if ($output) {
            return (int) trim($output);
        }

        return null;
    }

    private function generateThumbnail(string $videoPath): ?string
    {
        try {
            $thumbnailPath = 'thumbnails/' . Str::uuid() . '.jpg';
            $outputPath = storage_path("app/public/{$thumbnailPath}");

            // Ensure directory exists
            if (!is_dir(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0755, true);
            }

            $command = sprintf(
                '%s %s %s %s %s %s',
                escapeshellcmd('/usr/bin/ffmpeg'),
                escapeshellarg('-i'),
                escapeshellarg($videoPath),
                escapeshellarg('-ss 00:00:01 -vframes 1 -vf scale=320:-1'),
                escapeshellarg($outputPath),
                '2>&1'
            );

            exec($command, $output, $returnCode);

            if ($returnCode === 0 && file_exists($outputPath)) {
                return $thumbnailPath;
            }
        } catch (\Exception $e) {
            Log::error("Failed to generate thumbnail", [
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function getStreamUrl(string $url): ?string
    {
        $source = $this->detectSource($url);
        
        return match ($source) {
            'youtube' => $this->getYouTubeStreamUrl($url),
            'twitch' => $this->getTwitchStreamUrl($url),
            'vimeo' => $this->getVimeoStreamUrl($url),
            default => null,
        };
    }

    private function getYouTubeStreamUrl(string $url): ?string
    {
        // For live streams, we can use the direct URL
        // For VODs, we would need to download or use a proxy
        return $url;
    }

    private function getTwitchStreamUrl(string $url): ?string
    {
        // Twitch requires authentication for stream URLs
        // This would need integration with Twitch API
        return $url;
    }

    private function getVimeoStreamUrl(string $url): ?string
    {
        // Vimeo streams require API access
        return $url;
    }

    public function isIngestable(string $url): bool
    {
        $source = $this->detectSource($url);
        return in_array($source, ['youtube', 'twitch', 'vimeo']);
    }
}
