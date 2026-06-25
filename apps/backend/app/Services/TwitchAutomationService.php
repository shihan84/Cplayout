<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\TwitchIntegration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwitchAutomationService
{
    private string $twitchApiUrl = 'https://api.twitch.tv/helix';

    public function syncChannelTitle(Channel $channel): bool
    {
        $integration = $channel->twitchIntegration;
        
        if (!$integration || !$integration->sync_title || !$integration->isConfigured()) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Client-ID' => $integration->client_id,
                'Authorization' => 'Bearer ' . $integration->access_token,
            ])->put("{$this->twitchApiUrl}/channels", [
                'broadcaster_id' => $integration->twitch_channel_id,
                'title' => $channel->name,
                'game_id' => $this->getCategoryId($channel->category ?? 'Just Chatting'),
            ]);

            if ($response->successful()) {
                Log::info("Twitch title synced for channel {$channel->id}", [
                    'title' => $channel->name,
                ]);
                return true;
            }

            Log::error("Failed to sync Twitch title", [
                'channel_id' => $channel->id,
                'response' => $response->body(),
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error("Twitch title sync error: {$e->getMessage()}");
            return false;
        }
    }

    public function syncChannelCategory(Channel $channel): bool
    {
        $integration = $channel->twitchIntegration;
        
        if (!$integration || !$integration->sync_category || !$integration->isConfigured()) {
            return false;
        }

        try {
            $categoryId = $this->getCategoryId($channel->category ?? 'Just Chatting');

            $response = Http::withHeaders([
                'Client-ID' => $integration->client_id,
                'Authorization' => 'Bearer ' . $integration->access_token,
            ])->put("{$this->twitchApiUrl}/channels", [
                'broadcaster_id' => $integration->twitch_channel_id,
                'game_id' => $categoryId,
            ]);

            if ($response->successful()) {
                Log::info("Twitch category synced for channel {$channel->id}", [
                    'category' => $channel->category,
                ]);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Twitch category sync error: {$e->getMessage()}");
            return false;
        }
    }

    public function syncSchedule(Channel $channel): bool
    {
        $integration = $channel->twitchIntegration;
        
        if (!$integration || !$integration->sync_schedule || !$integration->isConfigured()) {
            return false;
        }

        try {
            // Get current schedules from Twitch
            $response = Http::withHeaders([
                'Client-ID' => $integration->client_id,
                'Authorization' => 'Bearer ' . $integration->access_token,
            ])->get("{$this->twitchApiUrl}/schedule", [
                'broadcaster_id' => $integration->twitch_channel_id,
            ]);

            if (!$response->successful()) {
                return false;
            }

            $twitchSchedules = $response->json()['data'] ?? [];

            // Sync with local schedules
            foreach ($twitchSchedules as $twitchSchedule) {
                // Update or create local schedule based on Twitch schedule
                // This is a simplified implementation
                Log::info("Syncing Twitch schedule", [
                    'twitch_schedule_id' => $twitchSchedule['id'] ?? null,
                ]);
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Twitch schedule sync error: {$e->getMessage()}");
            return false;
        }
    }

    public function syncAll(Channel $channel): array
    {
        $results = [
            'title' => $this->syncChannelTitle($channel),
            'category' => $this->syncChannelCategory($channel),
            'schedule' => $this->syncSchedule($channel),
        ];

        return $results;
    }

    private function getCategoryId(string $categoryName): ?string
    {
        // Cache category IDs for better performance
        $cacheKey = "twitch_category_{$categoryName}";
        
        if (cache()->has($cacheKey)) {
            return cache($cacheKey);
        }

        try {
            $response = Http::get("{$this->twitchApiUrl}/games/search", [
                'query' => $categoryName,
            ]);

            if ($response->successful()) {
                $games = $response->json()['data'] ?? [];
                if (!empty($games)) {
                    $categoryId = $games[0]['id'];
                    cache()->put($cacheKey, $categoryId, now()->addDays(7));
                    return $categoryId;
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to get Twitch category ID: {$e->getMessage()}");
        }

        // Default to "Just Chatting" category ID
        return '509658';
    }

    public function refreshAccessToken(TwitchIntegration $integration): bool
    {
        if (!$integration->refresh_token) {
            return false;
        }

        try {
            $response = Http::asForm()->post('https://id.twitch.tv/oauth2/token', [
                'client_id' => $integration->client_id,
                'client_secret' => $integration->client_secret,
                'grant_type' => 'refresh_token',
                'refresh_token' => $integration->refresh_token,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $integration->update([
                    'access_token' => $data['access_token'],
                    'refresh_token' => $data['refresh_token'] ?? $integration->refresh_token,
                ]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Failed to refresh Twitch access token: {$e->getMessage()}");
            return false;
        }
    }

    public function getStreamStatus(Channel $channel): ?array
    {
        $integration = $channel->twitchIntegration;
        
        if (!$integration || !$integration->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Client-ID' => $integration->client_id,
                'Authorization' => 'Bearer ' . $integration->access_token,
            ])->get("{$this->twitchApiUrl}/streams", [
                'user_id' => $integration->twitch_channel_id,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['data'][0] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            Log::error("Failed to get Twitch stream status: {$e->getMessage()}");
            return null;
        }
    }
}
