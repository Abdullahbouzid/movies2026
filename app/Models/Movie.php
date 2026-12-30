<?php

namespace App\Models;

use App\Support\VideoEmbed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movie extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_COMING_SOON = 'coming_soon';

    protected $fillable = [
        'name', 'image', 'poster_from', 'poster_to', 'accent_icon', 'genre_id', 'description',
        'duration', 'rating', 'ratings_count', 'age_rating', 'status', 'badge', 'release_date',
    ];

    protected $casts = [
        'rating' => 'decimal:1',
        'release_date' => 'date',
    ];

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'movie_package')
            ->withPivot('price')
            ->withTimestamps();
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(MovieVideo::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publishedVideos(): HasMany
    {
        return $this->videos()->where('is_published', true);
    }

    public function trailer(): ?MovieVideo
    {
        $videos = $this->publishedVideos()->get();

        return $videos->firstWhere('type', MovieVideo::TYPE_TRAILER) ?? $videos->first();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    public function scopeComingSoon($query)
    {
        return $query->where('status', self::STATUS_COMING_SOON);
    }

    public function isComingSoon(): bool
    {
        return $this->status === self::STATUS_COMING_SOON;
    }

    public function priceForPackage(int $packageId): ?float
    {
        $package = $this->packages->firstWhere('id', $packageId);

        return $package?->pivot?->price !== null ? (float) $package->pivot->price : null;
    }

    public function minPrice(): ?float
    {
        $prices = $this->packages->pluck('pivot.price')->filter(fn ($p) => $p !== null);

        return $prices->isEmpty() ? null : (float) $prices->min();
    }

    public function posterFrom(): string
    {
        return $this->poster_from ?: $this->fallbackGradient()[0];
    }

    public function posterTo(): string
    {
        return $this->poster_to ?: $this->fallbackGradient()[1];
    }

    /**
     * Deterministic deep-tone gradient so every movie gets a distinct poster
     * even when no explicit colors are stored.
     *
     * @return array{0:string, 1:string}
     */
    private function fallbackGradient(): array
    {
        $palette = [
            ['#7b2d3a', '#2b1620'],
            ['#2b3a6b', '#131a2e'],
            ['#1f4d4a', '#0f2624'],
            ['#4a2d6b', '#221332'],
            ['#6b4a1f', '#2e2110'],
            ['#6b1f4a', '#2b0f20'],
            ['#2d4a7b', '#101a2e'],
            ['#3f2d6b', '#181028'],
        ];

        return $palette[$this->id % count($palette)];
    }

<<<<<<< HEAD
    public function videoUrl(): ?string
    {
        $source = $this->video ? asset('storage/' . $this->video) : $this->trailer_url;

        return VideoEmbed::resolve($source)['url'] ?? null;
    }

    /**
     * How the player must be rendered: a native <video> file or a provider iframe.
     */
    public function videoType(): ?string
    {
        $source = $this->video ? asset('storage/' . $this->video) : $this->trailer_url;

        return VideoEmbed::resolve($source)['type'] ?? null;
    }

=======
>>>>>>> fb36200 (feat: add verification page for bookings with QR code display)
    public function stars(): string
    {
        $rating = (float) $this->rating;
        $full = (int) floor($rating / 2);
        $half = ($rating / 2 - $full) >= 0.5 ? 1 : 0;

        return str_repeat('★', $full) . ($half ? '½' : '') . str_repeat('☆', 5 - $full - $half);
    }

    public function priceFor(string $packageName): ?float
    {
        $package = $this->packages->firstWhere('name', $packageName);

        return $package?->pivot?->price !== null ? (float) $package->pivot->price : null;
    }
}
