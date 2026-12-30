<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    public const METHOD_CASH = 'cash';
    public const METHOD_CARD = 'card';
    public const METHOD_TRANSFER = 'transfer';
    public const METHOD_QR = 'qr';

    public const METHODS = [
        self::METHOD_CASH => 'نقدًا',
        self::METHOD_CARD => 'بطاقة',
        self::METHOD_TRANSFER => 'تحويل',
        self::METHOD_QR => 'QR',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING => 'قيد الانتظار',
        self::STATUS_PAID => 'مدفوع',
        self::STATUS_REFUNDED => 'مُسترجع',
    ];

    protected $fillable = [
        'payment_ref', 'paymentable_type', 'paymentable_id', 'amount', 'method',
        'status', 'paid_at', 'received_by', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function paymentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function treasuryTransaction(): HasOne
    {
        return $this->hasOne(TreasuryTransaction::class);
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public static function generateRef(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $ref = 'PAY-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::where('payment_ref', $ref)->exists());

        return $ref;
    }
}
