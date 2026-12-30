<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CafeBooking;
use App\Models\ClubBooking;
use App\Models\GameBooking;
use Illuminate\Database\Eloquent\Model;

/**
 * Resolves a booking reference (CP-, GM-, CL-, CF-) to its model, so the QR
 * verification screen can accept any booking type with one input.
 */
class BookingLookup
{
    /** @return array<int, class-string<Model>> */
    public static function types(): array
    {
        return [Booking::class, GameBooking::class, ClubBooking::class, CafeBooking::class];
    }

    public static function find(string $ref): ?Model
    {
        $ref = strtoupper(trim($ref));

        foreach (self::types() as $class) {
            $model = $class::query()->where('booking_ref', $ref)->first();

            if ($model) {
                return $model;
            }
        }

        return null;
    }

    public static function typeLabel(Model $booking): string
    {
        return match (true) {
            $booking instanceof Booking => 'تذكرة سينما',
            $booking instanceof GameBooking => 'حجز ألعاب',
            $booking instanceof ClubBooking => 'حجز نادي',
            $booking instanceof CafeBooking => 'حجز مقهى',
            default => 'حجز',
        };
    }

    /**
     * Human readable summary lines for the verification screen.
     *
     * @return array<string, string>
     */
    public static function summary(Model $booking): array
    {
        return match (true) {
            $booking instanceof Booking => [
                'الفيلم' => $booking->movie?->name ?? '—',
                'الباقة' => $booking->package?->name ?? '—',
                'التاريخ' => optional($booking->show_date)->format('Y-m-d') ?? '—',
                'الوقت' => trim(($booking->showtime?->start_time_short ?? '') . ' — ' . ($booking->showtime?->end_time_short ?? ''), ' —'),
                'عدد المقاعد' => (string) $booking->seatsCount(),
            ],
            $booking instanceof GameBooking => [
                'اللعبة' => $booking->game?->name ?? '—',
                'المدة' => $booking->duration_label,
                'التاريخ' => optional($booking->play_date)->format('Y-m-d') ?? '—',
                'بداية اللعب' => $booking->start_time ? substr((string) $booking->start_time, 0, 5) : 'غير محدد',
            ],
            $booking instanceof ClubBooking => [
                'النشاط' => $booking->activity,
                'العضوية' => $booking->membership ?: '—',
            ],
            $booking instanceof CafeBooking => [
                'الباقة' => $booking->package_name,
                'المناسبة' => $booking->occasion,
                'التاريخ' => optional($booking->event_date)->format('Y-m-d') ?? '—',
                'عدد الضيوف' => (string) $booking->guests,
            ],
            default => [],
        };
    }
}
