<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CafeController extends Controller
{
    public function book(Request $request, BookingService $bookings): JsonResponse
    {
        $data = $request->validate([
            'package_name' => ['required', 'string', 'max:120'],
            'occasion' => ['required', 'string', 'max:80'],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'guests' => ['required', 'integer', 'min:5', 'max:200'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:255'],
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

        $booking = $bookings->bookCafe($data);

        return response()->json([
            'ok' => true,
            'reference' => $booking->booking_ref,
            'qr_url' => route('qr.show', $booking->booking_ref),
            'verify_url' => $booking->verificationUrl(),
            'package' => $booking->package_name,
            'event_date' => $booking->event_date->format('Y-m-d'),
            'guests' => $booking->guests,
            'price' => (float) $booking->price,
        ]);
    }
}
