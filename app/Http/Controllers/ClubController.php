<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClubController extends Controller
{
    public function book(Request $request, BookingService $bookings): JsonResponse
    {
        $data = $request->validate([
            'activity' => ['required', 'string', 'max:120'],
            'membership' => ['nullable', 'string', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'full_name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'max:8'],
            'country_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp_country_code' => ['required', 'string', 'max:8'],
            'whatsapp' => ['required', 'string', 'max:30'],
        ]);

        if (count(preg_split('/\s+/', trim($data['full_name']))) < 3) {
            return response()->json([
                'ok' => false,
                'errors' => ['full_name' => 'يرجى إدخال الاسم الثلاثي كاملاً'],
            ], 422);
        }

        $booking = $bookings->bookClub($data);

        return response()->json([
            'ok' => true,
            'reference' => $booking->booking_ref,
            'qr_url' => route('qr.show', $booking->booking_ref),
            'verify_url' => $booking->verificationUrl(),
            'activity' => $booking->activity,
            'membership' => $booking->membership,
            'price' => (float) $booking->price,
        ]);
    }
}
