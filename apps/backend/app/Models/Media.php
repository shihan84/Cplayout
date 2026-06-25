<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Media extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'user_id',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFileTypeAttribute()
    {
        return $this->mime_type;
    }

    public function getUploadDateAttribute()
    {
        return $this->created_at->format('Y-m-d');
    }

    public function scopeSearch(Builder $query, $search)
    {
        if ($search) {
            return $query->where('title', 'like', "%{$search}%")
                ->orWhere('file_name', 'like', "%{$search}%");
        }
        return $query;
    }
}