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
        Schema::create('external_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->enum('type', ['rtmp', 'hls', 'srt', 'udp']);
            $table->string('source_url');
            $table->boolean('is_active')->default(false);
            $table->boolean('auto_takeover')->default(false);
            $table->integer('priority')->default(0);
            $table->enum('status', ['idle', 'connected', 'disconnected', 'error'])->default('idle');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('external_inputs');
    }
};
