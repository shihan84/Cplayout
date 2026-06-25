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
        Schema::create('rtmp_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('rtmp_url');
            $table->string('stream_key');
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_backup')->default(false);
            $table->integer('priority')->default(0);
            $table->enum('status', ['active', 'inactive', 'failed'])->default('active');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rtmp_destinations');
    }
};
