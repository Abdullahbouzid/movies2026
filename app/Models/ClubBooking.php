<?php

namespace App\Models;

use App\Models\Concerns\HasPayments;
use Illuminate\Database\Eloquent\Model;

class ClubBooking extends Model
{
    use HasPayments;

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const ATTENDANCE_PENDING = 'pending';
    public const ATTENDANCE_ATTENDED = 'attended';

    protected $fillable = [
        'booking_ref', 'activity', 'membership', 'price', 'full_name',
        'country_name', 'country_code', 'phone', 'whatsapp_country_code', 'whatsapp',
        'payment_status', 'attendance_status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public static function generateRef(): string
    {
        return self::makeRef('CL-');
    }

    public static function makeRef(string $prefix): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $ref = $prefix;
            for ($i = 0; $i < 6; $i++) {
                $ref .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::where('booking_ref', $ref)->exists());

        return $ref;
    }

    public function qrPayload(): string
    {
        return implode("\n", [
            'Cinema Plus — Club Membership',
            'Ref: ' . $this->booking_ref,
            'Activity: ' . $this->activity,
            'Membership: ' . ($this->membership ?: '—'),
            'Name: ' . $this->full_name,
            'Phone: ' . $this->country_code . $this->phone,
        ]);
    }
}
