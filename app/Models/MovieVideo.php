<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MovieVideo extends Model
{
    public const TYPE_TRAILER = 'trailer';
    public const TYPE_TEASER = 'teaser';
    public const TYPE_FEATURE = 'feature';

    public const TYPES = [
        self::TYPE_TRAILER => 'إعلان (تريلر)',
        self::TYPE_TEASER => 'تشويق',
        self::TYPE_FEATURE => 'الفيلم الكامل',
    ];

    protected $fillable = [
        'movie_id', 'title', 'path', 'mime', 'size', 'duration_seconds',
        'type', 'is_published', 'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'size' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function streamUrl(): string
    {
        return route('media.stream', $this);
    }

    public function exists(): bool
    {
        return Storage::disk('public')->exists($this->path);
    }

    public function sizeForHumans(): string
    {
        $bytes = (int) $this->size;

        foreach (['بايت', 'ك.ب', 'م.ب', 'ج.ب'] as $i => $unit) {
            if ($bytes < 1024 || $i === 3) {
                return round($bytes, $i === 0 ? 0 : 1) . ' ' . $unit;
            }
            $bytes /= 1024;
        }

        return $bytes . ' بايت';
    }

    public function durationForHumans(): string
    {
        $seconds = (int) $this->duration_seconds;

        if ($seconds <= 0) {
            return '—';
        }

        return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
