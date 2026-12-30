<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreasuryTransaction extends Model
{
    public const DIRECTION_IN = 'in';
    public const DIRECTION_OUT = 'out';

    public const CATEGORY_MOVIE = 'movie_booking';
    public const CATEGORY_GAME = 'game_booking';
    public const CATEGORY_CLUB = 'club_booking';
    public const CATEGORY_CAFE = 'cafe_booking';
    public const CATEGORY_EXPENSE = 'expense';
    public const CATEGORY_WITHDRAWAL = 'withdrawal';
    public const CATEGORY_ADJUSTMENT = 'adjustment';

    public const CATEGORIES = [
        self::CATEGORY_MOVIE => 'حجز تذكرة',
        self::CATEGORY_GAME => 'حجز لعبة',
        self::CATEGORY_CLUB => 'حجز نادي',
        self::CATEGORY_CAFE => 'حجز مقهى',
        self::CATEGORY_EXPENSE => 'مصروف',
        self::CATEGORY_WITHDRAWAL => 'سحب',
        self::CATEGORY_ADJUSTMENT => 'تسوية',
    ];

    protected $fillable = [
        'direction', 'category', 'amount', 'reference', 'description',
        'payment_id', 'user_id', 'occurred_on',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'occurred_on' => 'date',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeIn($query)
    {
        return $query->where('direction', self::DIRECTION_IN);
    }

    public function scopeOut($query)
    {
        return $query->where('direction', self::DIRECTION_OUT);
    }

    public function scopeOnDate($query, string $date)
    {
        return $query->whereDate('occurred_on', $date);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function signedAmount(): float
    {
        return $this->direction === self::DIRECTION_IN ? (float) $this->amount : -(float) $this->amount;
    }
}
