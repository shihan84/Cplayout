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
        Schema::create('twitch_integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->string('twitch_channel_id');
            $table->string('twitch_username');
            $table->string('client_id')->nullable();
            $table->string('client_secret')->nullable();
            $table->string('access_token')->nullable();
            $table->string('refresh_token')->nullable();
            $table->boolean('sync_title')->default(false);
            $table->boolean('sync_category')->default(false);
            $table->boolean('sync_schedule')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->unique(['channel_id', 'twitch_channel_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('twitch_integrations');
    }
};
