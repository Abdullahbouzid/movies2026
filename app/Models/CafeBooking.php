<?php

namespace App\Models;

use App\Models\Concerns\HasPayments;
use Illuminate\Database\Eloquent\Model;

class CafeBooking extends Model
{
    use HasPayments;

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const ATTENDANCE_PENDING = 'pending';
    public const ATTENDANCE_ATTENDED = 'attended';

    protected $fillable = [
        'booking_ref', 'package_name', 'occasion', 'event_date', 'guests', 'price',
        'notes', 'full_name', 'country_name', 'country_code', 'phone',
        'whatsapp_country_code', 'whatsapp', 'payment_status', 'attendance_status',
    ];

    protected $casts = [
        'event_date' => 'date',
        'price' => 'decimal:2',
    ];

    public static function generateRef(): string
    {
        return ClubBooking::makeRef('CF-');
    }

    public function qrPayload(): string
    {
        return implode("\n", [
            'Cinema Plus — Cafe Event',
            'Ref: ' . $this->booking_ref,
            'Package: ' . $this->package_name,
            'Occasion: ' . $this->occasion,
            'Date: ' . $this->event_date?->format('Y-m-d'),
            'Guests: ' . $this->guests,
            'Name: ' . $this->full_name,
        ]);
    }
}
