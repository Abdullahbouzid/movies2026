<?php

namespace App\Http\Controllers;

use App\Services\QrCodeService;
use App\Support\BookingLookup;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyController extends Controller
{
    /**
     * Public, signed read-only view of a booking (opened by scanning the QR
     * with any phone camera). Shows the live payment and attendance status.
     */
    public function show(Request $request, string $ref, QrCodeService $qr): View
    {
        abort_unless($request->hasValidSignature(), 403, 'رابط التحقق غير صالح أو منتهي');

        $booking = BookingLookup::find($ref);

        abort_unless($booking, 404, 'الحجز غير موجود');

        return view('verify.show', [
            'booking' => $booking,
            'typeLabel' => BookingLookup::typeLabel($booking),
            'summary' => BookingLookup::summary($booking),
            'payments' => $booking->payments()->with('receivedBy')->latest('id')->get(),
            'qrSvg' => $qr->svg($booking->verificationUrl(), 220),
        ]);
    }
}
