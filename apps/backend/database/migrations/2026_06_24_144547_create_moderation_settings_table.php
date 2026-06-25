<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('moderation_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->boolean('emote_only_enabled')->default(false);
            $table->boolean('emote_only_fallback_enabled')->default(false);
            $table->integer('emote_only_threshold')->default(10);
            $table->integer('slow_mode_interval')->default(0);
            $table->boolean('slow_mode_enabled')->default(false);
            $table->boolean('sub_only_enabled')->default(false);
            $table->boolean('follower_only_enabled')->default(false);
            $table->integer('follower_only_minutes')->default(0);
            $table->json('blocked_words')->nullable();
            $table->json('blocked_users')->nullable();
            $table->json('moderators')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moderation_settings');
    }
};
