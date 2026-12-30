<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CafeBooking;
use App\Models\ClubBooking;
use App\Models\Game;
use App\Models\GameBooking;
use App\Models\Movie;
use App\Models\PlayTime;
use App\Models\Showtime;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function bookMovie(Movie $movie, array $data): Booking
    {
        $showtime = Showtime::where('id', $data['showtime_id'])
            ->where('movie_id', $movie->id)
            ->first();

        if (! $showtime) {
            throw ValidationException::withMessages(['showtime_id' => 'وقت العرض غير متاح لهذا الفيلم']);
        }

        $price = $movie->priceForPackage((int) $data['package_id']);

        if ($price === null) {
            throw ValidationException::withMessages(['package_id' => 'الباقة المختارة غير متاحة لهذا الفيلم']);
        }

        $seats = max(1, (int) ($data['seats'] ?? 1));
        $date = Carbon::parse($data['show_date'])->toDateString();

        if ($showtime->remainingSeatsOn($date) < $seats) {
            throw ValidationException::withMessages([
                'showtime_id' => 'لا توجد مقاعد كافية في هذا العرض، المتاح: ' . $showtime->remainingSeatsOn($date),
            ]);
        }

        return Booking::create([
            'booking_ref' => Booking::generateRef(),
            'movie_id' => $movie->id,
            'showtime_id' => $showtime->id,
            'package_id' => $data['package_id'],
            'show_date' => $date,
            'seats' => $seats,
            'full_name' => $data['full_name'],
            'birthdate' => $data['birthdate'],
            'country_name' => $data['country_name'],
            'country_code' => $data['country_code'],
            'phone' => $data['phone'],
            'whatsapp_country_code' => $data['whatsapp_country_code'],
            'whatsapp' => $data['whatsapp'],
            'price' => round($price * $seats, 2),
            'payment_status' => Booking::PAYMENT_PENDING,
            'attendance_status' => Booking::ATTENDANCE_PENDING,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function bookGame(Game $game, array $data): GameBooking
    {
        $price = $game->prices()->whereKey($data['game_price_id'])->first();

        if (! $price) {
            throw ValidationException::withMessages(['game_price_id' => 'المدة المختارة غير متاحة لهذه اللعبة']);
        }

        $date = Carbon::parse($data['play_date'])->toDateString();
        $playTime = null;
        $startTime = null;

        if (! empty($data['play_time_id'])) {
            $playTime = PlayTime::where('id', $data['play_time_id'])
                ->where('game_id', $game->id)
                ->where('is_active', true)
                ->first();

            if (! $playTime) {
                throw ValidationException::withMessages(['play_time_id' => 'وقت اللعب المحدد غير متاح']);
            }

            if ((int) $playTime->day_of_week !== (int) Carbon::parse($date)->dayOfWeek) {
                throw ValidationException::withMessages(['play_time_id' => 'وقت اللعب لا يطابق يوم الحجز']);
            }

            $taken = GameBooking::where('game_id', $game->id)
                ->whereDate('play_date', $date)
                ->where('play_time_id', $playTime->id)
                ->where('attendance_status', '!=', 'attended')
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages(['play_time_id' => 'هذا الوقت محجوز بالفعل، اختر وقتًا آخر']);
            }

            $startTime = $playTime->start_time;
        }

        return GameBooking::create([
            'booking_ref' => GameBooking::generateRef(),
            'game_id' => $game->id,
            'game_price_id' => $price->id,
            'play_time_id' => $playTime?->id,
            'play_date' => $date,
            'start_time' => $startTime,
            'duration_label' => $price->label,
            'duration_minutes' => $price->minutes,
            'price' => $price->price,
            'full_name' => $data['full_name'],
            'country_name' => $data['country_name'],
            'country_code' => $data['country_code'],
            'phone' => $data['phone'],
            'whatsapp_country_code' => $data['whatsapp_country_code'],
            'whatsapp' => $data['whatsapp'],
            'payment_status' => GameBooking::PAYMENT_PENDING,
            'attendance_status' => GameBooking::ATTENDANCE_PENDING,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function bookClub(array $data): ClubBooking
    {
        return ClubBooking::create([
            'booking_ref' => ClubBooking::generateRef(),
            'activity' => $data['activity'],
            'membership' => $data['membership'] ?? null,
            'price' => round((float) ($data['price'] ?? 0), 2),
            'full_name' => $data['full_name'],
            'country_name' => $data['country_name'] ?? 'ليبيا',
            'country_code' => $data['country_code'] ?? '+218',
            'phone' => $data['phone'],
            'whatsapp_country_code' => $data['whatsapp_country_code'] ?? '+218',
            'whatsapp' => $data['whatsapp'],
            'payment_status' => ClubBooking::PAYMENT_PENDING,
            'attendance_status' => ClubBooking::ATTENDANCE_PENDING,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function bookCafe(array $data): CafeBooking
    {
        return CafeBooking::create([
            'booking_ref' => CafeBooking::generateRef(),
            'package_name' => $data['package_name'],
            'occasion' => $data['occasion'],
            'event_date' => Carbon::parse($data['event_date'])->toDateString(),
            'guests' => (int) $data['guests'],
            'price' => round((float) ($data['price'] ?? 0), 2),
            'notes' => $data['notes'] ?? null,
            'full_name' => $data['full_name'],
            'country_name' => $data['country_name'] ?? 'ليبيا',
            'country_code' => $data['country_code'] ?? '+218',
            'phone' => $data['phone'],
            'whatsapp_country_code' => $data['whatsapp_country_code'] ?? '+218',
            'whatsapp' => $data['whatsapp'],
            'payment_status' => CafeBooking::PAYMENT_PENDING,
            'attendance_status' => CafeBooking::ATTENDANCE_PENDING,
        ]);
    }
}
