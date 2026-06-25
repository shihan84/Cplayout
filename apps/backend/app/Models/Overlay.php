<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Overlay extends Model
{
    protected $fillable = [
        'channel_id',
        'name',
        'type',
        'content',
        'image_path',
        'x_position',
        'y_position',
        'width',
        'height',
        'z_index',
        'is_visible',
        'opacity',
        'animation',
        'style',
        'metadata',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'style' => 'array',
        'metadata' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByZIndex($query)
    {
        return $query->orderBy('z_index', 'asc');
    }

    public function getPositionAttribute(): array
    {
        return [
            'x' => $this->x_position,
            'y' => $this->y_position,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    public function setPosition(array $position): void
    {
        $this->update([
            'x_position' => $position['x'] ?? $this->x_position,
            'y_position' => $position['y'] ?? $this->y_position,
            'width' => $position['width'] ?? $this->width,
            'height' => $position['height'] ?? $this->height,
        ]);
    }

    public function getCssStyleAttribute(): string
    {
        $styles = array_merge($this->style ?? [], [
            'position' => 'absolute',
            'left' => "{$this->x_position}px",
            'top' => "{$this->y_position}px",
            'width' => "{$this->width}px",
            'height' => "{$this->height}px",
            'z-index' => $this->z_index,
            'opacity' => $this->opacity / 100,
        ]);

        if (!$this->is_visible) {
            $styles['display'] = 'none';
        }

        $css = '';
        foreach ($styles as $property => $value) {
            $css .= "{$property}: {$value}; ";
        }

        return trim($css);
    }
}
