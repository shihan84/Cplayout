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
        Schema::create('overlays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->enum('type', ['image', 'text', 'ticker', 'clock', 'logo']);
            $table->string('content')->nullable();
            $table->string('image_path')->nullable();
            $table->integer('x_position')->default(0);
            $table->integer('y_position')->default(0);
            $table->integer('width')->default(100);
            $table->integer('height')->default(100);
            $table->string('z_index')->default('1');
            $table->boolean('is_visible')->default(true);
            $table->integer('opacity')->default(100);
            $table->string('animation')->nullable();
            $table->json('style')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('overlays');
    }
};
