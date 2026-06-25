<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ContentPool extends Model
{
    protected $fillable = [
        'channel_id',
        'name',
        'description',
        'type',
        'is_active',
        'priority',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_pool_items')
            ->withPivot('weight', 'order', 'metadata')
            ->withTimestamps()
            ->orderBy('order');
    }

    public function getNextContent(): ?Content
    {
        return match ($this->type) {
            'sequential' => $this->getSequentialContent(),
            'random' => $this->getRandomContent(),
            'weighted' => $this->getWeightedContent(),
            default => null,
        };
    }

    private function getSequentialContent(): ?Content
    {
        return $this->contents()->first();
    }

    private function getRandomContent(): ?Content
    {
        return $this->contents()->inRandomOrder()->first();
    }

    private function getWeightedContent(): ?Content
    {
        return $this->contents()
            ->orderByRaw('RANDOM() * weight DESC')
            ->first();
    }
}
