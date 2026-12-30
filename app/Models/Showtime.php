<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Showtime extends Model
{
    protected $fillable = ['movie_id', 'day_of_week', 'start_time', 'end_time', 'capacity'];

    protected $casts = [
        'capacity' => 'integer',
    ];

    public static array $dayNames = [
        0 => 'الأحد',
        1 => 'الاثنين',
        2 => 'الثلاثاء',
        3 => 'الأربعاء',
        4 => 'الخميس',
        5 => 'الجمعة',
        6 => 'السبت',
    ];

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getDayNameAttribute(): string
    {
        return self::$dayNames[$this->day_of_week] ?? '';
    }

    public function getStartTimeShortAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function getEndTimeShortAttribute(): string
    {
        return substr((string) $this->end_time, 0, 5);
    }

    public function seatsTakenOn(string $date): int
    {
        return (int) $this->bookings()
            ->whereDate('show_date', $date)
            ->sum('seats');
    }

    public function remainingSeatsOn(string $date): int
    {
        return max(0, (int) $this->capacity - $this->seatsTakenOn($date));
    }

    public function isSoldOutOn(string $date): bool
    {
        return $this->remainingSeatsOn($date) <= 0;
    }
}
