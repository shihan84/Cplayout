<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\ChannelSetting;
use App\Models\ChannelRole;
use App\Models\Content;
use App\Models\ContentPool;
use App\Models\ExternalInput;
use App\Models\ModerationSettings;
use App\Models\Overlay;
use App\Models\RtmpDestination;
use App\Models\Schedule;
use App\Models\TwitchIntegration;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TestChannelSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        if (!$user) {
            $this->command->error('No user found. Please run UserSeeder first.');
            return;
        }

        // Create test channel
        $channel = Channel::create([
            'name' => 'Test Channel',
            'description' => 'A test channel for feature testing',
            'category' => 'entertainment',
            'language' => 'en',
            'user_id' => $user->id,
            'status' => 'active',
        ]);

        // Create channel settings
        ChannelSetting::create([
            'channel_id' => $channel->id,
            'resolution' => '1080p',
            'bitrate' => 5000,
            'encoding_format' => 'h264',
            'default_schedule_parameters' => json_encode([
                'audio_bitrate' => 128,
                'framerate' => 30,
                'keyframe_interval' => 2,
            ]),
        ]);

        // Add user as owner
        ChannelRole::create([
            'channel_id' => $channel->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        // Create content pool
        $contentPool = ContentPool::create([
            'channel_id' => $channel->id,
            'name' => 'Test Content Pool',
            'description' => 'A pool for testing content',
            'type' => 'sequential',
            'is_active' => true,
            'priority' => 0,
        ]);

        // Create test content
        $content = Content::create([
            'title' => 'Test Video',
            'description' => 'A test video for playout',
            'file_path' => 'test_video.mp4',
            'metadata' => json_encode([
                'duration' => 300,
                'source' => 'upload',
                'category' => 'entertainment',
                'status' => 'ready',
            ]),
        ]);

        // Add content to pool (using relationship)
        $contentPool->contents()->attach($content->id, ['weight' => 1, 'order' => 0]);

        // Create schedule (matching actual schema)
        Schedule::create([
            'name' => 'Test Schedule',
            'description' => 'A test schedule',
            'channel' => $channel->name,
            'time_zone' => 'UTC',
            'start_time' => now()->addMinutes(5),
            'end_time' => now()->addMinutes(10),
        ]);

        // Create RTMP destination
        RtmpDestination::create([
            'channel_id' => $channel->id,
            'name' => 'Twitch',
            'rtmp_url' => 'rtmp://live.twitch.tv/app',
            'stream_key' => 'test_stream_key',
            'is_backup' => false,
            'priority' => 1,
            'status' => 'active',
        ]);

        // Create backup RTMP destination
        RtmpDestination::create([
            'channel_id' => $channel->id,
            'name' => 'YouTube',
            'rtmp_url' => 'rtmp://a.rtmp.youtube.com/live2',
            'stream_key' => 'backup_stream_key',
            'is_backup' => true,
            'priority' => 2,
            'status' => 'active',
        ]);

        // Create external input
        ExternalInput::create([
            'channel_id' => $channel->id,
            'name' => 'External RTMP',
            'type' => 'rtmp',
            'source_url' => 'rtmp://external.example.com/live/stream',
            'is_active' => false,
            'auto_takeover' => true,
            'priority' => 1,
            'status' => 'idle',
        ]);

        // Create overlay
        Overlay::create([
            'channel_id' => $channel->id,
            'name' => 'Logo Overlay',
            'type' => 'logo',
            'image_path' => 'logo.png',
            'x_position' => 10,
            'y_position' => 10,
            'width' => 100,
            'height' => 50,
            'z_index' => '1',
            'is_visible' => true,
            'opacity' => 100,
        ]);

        // Create Twitch integration
        TwitchIntegration::create([
            'channel_id' => $channel->id,
            'twitch_channel_id' => '123456789',
            'twitch_username' => 'test_channel',
            'client_id' => 'test_client_id',
            'client_secret' => 'test_client_secret',
            'access_token' => 'test_access_token',
            'refresh_token' => 'test_refresh_token',
            'sync_title' => true,
            'sync_category' => true,
            'sync_schedule' => false,
        ]);

        // Create moderation settings
        ModerationSettings::create([
            'channel_id' => $channel->id,
            'emote_only_enabled' => false,
            'emote_only_fallback_enabled' => true,
            'emote_only_threshold' => 10,
            'slow_mode_interval' => 0,
            'slow_mode_enabled' => false,
            'sub_only_enabled' => false,
            'follower_only_enabled' => false,
            'follower_only_minutes' => 0,
            'blocked_words' => ['spam', 'abuse'],
            'blocked_users' => [],
            'moderators' => [],
        ]);

        $this->command->info('Test channel and related data created successfully.');
        $this->command->info('Channel ID: ' . $channel->id);
        $this->command->info('Channel Name: ' . $channel->name);
    }
}
