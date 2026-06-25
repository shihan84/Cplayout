<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChannelSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel_id',
        'resolution',
        'bitrate',
        'encoding_format',
        'default_schedule_parameters',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->channel_id)) {
                throw new \Exception('channel_id is required when creating ChannelSetting');
            }
        });
    }

    protected $casts = [
        'default_schedule_parameters' => 'array',
    ];

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }
}