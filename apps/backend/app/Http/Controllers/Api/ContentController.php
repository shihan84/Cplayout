<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Services\ContentIngestionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContentController extends Controller
{
    private ContentIngestionService $ingestionService;

    public function __construct(ContentIngestionService $ingestionService)
    {
        $this->ingestionService = $ingestionService;
    }

    public function index(Request $request): JsonResponse
    {
        $query = Content::with(['user', 'channels']);

        if ($request->has('type')) {
            $query->byType($request->type);
        }

        if ($request->has('source')) {
            $query->bySource($request->source);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $content = $query->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $content,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:video,audio,image,livestream',
            'source' => 'required|in:upload,youtube,twitch,vimeo,rtmp,hls',
            'source_id' => 'nullable|string',
            'file' => 'nullable|file|mimes:mp4,mov,avi,mkv,mp3,wav,jpg,jpeg,png,gif',
            'duration' => 'nullable|integer',
            'metadata' => 'nullable|array',
        ]);

        $filePath = null;
        $fileSize = null;
        $thumbnailPath = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('content', $fileName, 'public');
            $fileSize = $file->getSize();

            // Generate thumbnail for video files
            if (in_array($file->getClientOriginalExtension(), ['mp4', 'mov', 'avi', 'mkv'])) {
                $thumbnailPath = $this->generateThumbnail($filePath);
            }
        }

        $content = Content::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'source' => $validated['source'],
            'source_id' => $validated['source_id'] ?? null,
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'duration' => $validated['duration'] ?? null,
            'thumbnail_path' => $thumbnailPath,
            'status' => 'active',
            'metadata' => $validated['metadata'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $content,
        ], 201);
    }

    public function show(Content $content): JsonResponse
    {
        $content->load(['user', 'channels', 'schedules']);

        return response()->json([
            'success' => true,
            'data' => $content,
        ]);
    }

    public function update(Request $request, Content $content): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'type' => 'sometimes|in:video,audio,image,livestream',
            'source' => 'sometimes|in:upload,youtube,twitch,vimeo,rtmp,hls',
            'source_id' => 'nullable|string',
            'duration' => 'nullable|integer',
            'status' => 'sometimes|in:active,processing,failed,deleted',
            'metadata' => 'nullable|array',
        ]);

        $content->update($validated);

        return response()->json([
            'success' => true,
            'data' => $content->fresh(),
        ]);
    }

    public function destroy(Content $content): JsonResponse
    {
        // Delete file from storage
        if ($content->file_path) {
            Storage::disk('public')->delete($content->file_path);
        }

        if ($content->thumbnail_path) {
            Storage::disk('public')->delete($content->thumbnail_path);
        }

        $content->delete();

        return response()->json([
            'success' => true,
            'message' => 'Content deleted successfully',
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:mp4,mov,avi,mkv,mp3,wav,jpg,jpeg,png,gif',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:video,audio,image',
        ]);

        $file = $request->file('file');
        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('content', $fileName, 'public');
        $fileSize = $file->getSize();

        $thumbnailPath = null;
        if (in_array($file->getClientOriginalExtension(), ['mp4', 'mov', 'avi', 'mkv'])) {
            $thumbnailPath = $this->generateThumbnail($filePath);
        }

        $content = Content::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'source' => 'upload',
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'thumbnail_path' => $thumbnailPath,
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'data' => $content,
        ], 201);
    }

    public function importFromUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'type' => 'required|in:video,audio',
        ]);

        // Check if URL is ingestable
        if (!$this->ingestionService->isIngestable($validated['url'])) {
            return response()->json([
                'success' => false,
                'error' => 'URL is not supported for ingestion',
            ], 400);
        }

        try {
            $content = $this->ingestionService->ingestFromUrl(
                $validated['url'],
                $validated['type'],
                ['user_id' => $request->user()->id]
            );

            return response()->json([
                'success' => true,
                'data' => $content,
                'message' => 'Content imported successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getStreamUrl(Request $request, Content $content): JsonResponse
    {
        if ($content->source === 'upload') {
            return response()->json([
                'success' => true,
                'data' => [
                    'url' => Storage::disk('public')->url($content->file_path),
                    'type' => 'mp4',
                ],
            ]);
        }

        $streamUrl = $this->ingestionService->getStreamUrl($content->source_id);

        if (!$streamUrl) {
            return response()->json([
                'success' => false,
                'error' => 'Stream URL not available',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'url' => $streamUrl,
                'type' => $content->source,
            ],
        ]);
    }

    private function generateThumbnail(string $videoPath): ?string
    {
        try {
            $thumbnailPath = 'thumbnails/' . Str::uuid() . '.jpg';
            $fullPath = Storage::disk('public')->path($videoPath);
            $outputPath = Storage::disk('public')->path($thumbnailPath);

            // Use FFmpeg to generate thumbnail at 10% of video duration
            $command = "ffmpeg -i \"{$fullPath}\" -ss 00:00:01 -vframes 1 -vf scale=320:-1 \"{$outputPath}\" 2>&1";
            exec($command, $output, $returnCode);

            if ($returnCode === 0 && file_exists($outputPath)) {
                return $thumbnailPath;
            }
        } catch (\Exception $e) {
            // Log error but don't fail the upload
        }

        return null;
    }
}
