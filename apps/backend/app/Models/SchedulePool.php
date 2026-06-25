<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchedulePool extends Model
{
    protected $fillable = [
        'channel_id',
        'content_pool_id',
        'name',
        'description',
        'start_time',
        'end_time',
        'days_of_week',
        'is_active',
        'priority',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'days_of_week' => 'array',
        'metadata' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function contentPool(): BelongsTo
    {
        return $this->belongsTo(ContentPool::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function isActiveForTime(\DateTime $dateTime): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $dayOfWeek = (int)$dateTime->format('N');
        if (!in_array($dayOfWeek, $this->days_of_week)) {
            return false;
        }

        $currentTime = $dateTime->format('H:i:s');
        return $currentTime >= $this->start_time && $currentTime <= $this->end_time;
    }

    public function generateSchedulesForDate(\DateTime $date): void
    {
        if (!$this->isActiveForTime($date)) {
            return;
        }

        $contentPool = $this->contentPool;
        if (!$contentPool) {
            return;
        }

        $startTime = \DateTime::createFromFormat('H:i:s', $this->start_time, $date->getTimezone());
        $endTime = \DateTime::createFromFormat('H:i:s', $this->end_time, $date->getTimezone());
        $startTime->setDate($date->format('Y'), $date->format('m'), $date->format('d'));
        $endTime->setDate($date->format('Y'), $date->format('m'), $date->format('d'));

        $currentTime = clone $startTime;
        $order = 0;

        while ($currentTime < $endTime) {
            $content = $contentPool->getNextContent();
            if (!$content) {
                break;
            }

            $contentDuration = $content->metadata['duration'] ?? 300; // Default 5 minutes
            $scheduleEndTime = clone $currentTime;
            $scheduleEndTime->modify("+{$contentDuration} seconds");

            if ($scheduleEndTime > $endTime) {
                break;
            }

            Schedule::create([
                'channel_id' => $this->channel_id,
                'content_id' => $content->id,
                'start_time' => $currentTime->format('Y-m-d H:i:s'),
                'end_time' => $scheduleEndTime->format('Y-m-d H:i:s'),
                'status' => 'scheduled',
                'order' => $order++,
            ]);

            $currentTime = clone $scheduleEndTime;
        }
    }
}
