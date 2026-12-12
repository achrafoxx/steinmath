<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class Lesson extends Model
{
    public const TOTAL_COUNT_CACHE_KEY = 'steinmath.total_lessons_count';

    protected static function booted(): void
    {
        static::saved(fn () => rescue(fn () => Cache::forget(self::TOTAL_COUNT_CACHE_KEY), null, false));
        static::deleted(fn () => rescue(fn () => Cache::forget(self::TOTAL_COUNT_CACHE_KEY), null, false));
    }

    /**
     * Dynamically pull and cache the real total lesson count from the database.
     */
    public static function cachedTotalCount(): int
    {
        return (int) rescue(function () {
            return Cache::remember(self::TOTAL_COUNT_CACHE_KEY, 3600, fn () => static::count());
        }, fn () => rescue(fn () => static::count(), 600, false), false);
    }

    /**
     * Check whether the lesson explicitly confirms a solution/corrigé exists.
     */
    public function hasConfirmedSolution(): bool
    {
        $haystack = trim((string) ($this->title ?? '')) . ' ' . trim((string) ($this->slug ?? ''));

        return (bool) preg_match('/(\bcor\b|corrig|correction)/iu', $haystack);
    }
    protected $fillable = [
        'level_id',
        'title',
        'slug',
        'chapter',
        'description',
        'pdf_path',
        'image_path',
        'video_type',
        'video_url',
        'video_path',
        'is_downloadable',
        'views_count',
        'order',
    ];

    protected $casts = [
        'is_downloadable' => 'boolean',
        'views_count' => 'integer',
        'order' => 'integer',
    ];

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function hasVideo(): bool
    {
        return $this->video_type !== 'none';
    }

    public function hasPdf(): bool
    {
        if (empty($this->pdf_path)) {
            return false;
        }

        $ext = strtolower(pathinfo($this->pdf_path, PATHINFO_EXTENSION));

        return ! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);
    }

    public function hasImage(): bool
    {
        if (! empty($this->image_path)) {
            return true;
        }

        if (! empty($this->pdf_path)) {
            $ext = strtolower(pathinfo($this->pdf_path, PATHINFO_EXTENSION));

            return in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);
        }

        return false;
    }

    public function getImagePath(): ?string
    {
        if (! empty($this->image_path)) {
            return $this->image_path;
        }

        if (! empty($this->pdf_path)) {
            $ext = strtolower(pathinfo($this->pdf_path, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                return $this->pdf_path;
            }
        }

        return null;
    }

    public function getPdfPath(): ?string
    {
        return $this->hasPdf() ? $this->pdf_path : null;
    }

    public function getDownloadableFilePath(?string $preferredType = null): ?string
    {
        if ($preferredType === 'image') {
            return $this->getImagePath();
        }

        if ($preferredType === 'pdf') {
            return $this->getPdfPath();
        }

        return $this->getPdfPath() ?? $this->getImagePath();
    }

    public function getYoutubeEmbedUrl(): ?string
    {
        if ($this->video_type !== 'youtube' || empty($this->video_url)) {
            return null;
        }

        // Convert standard YouTube URL to embed URL
        $url = $this->video_url;
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }

        return $url;
    }

    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    public function scopeWithVideo(Builder $query): Builder
    {
        return $query->where('video_type', '!=', 'none');
    }

    public function scopeForLevel(Builder $query, int $levelId): Builder
    {
        return $query->where('level_id', $levelId);
    }
}
