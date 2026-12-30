<?php

namespace App\Http\Controllers;

use App\Services\QrCodeService;
use App\Support\BookingLookup;
use Illuminate\Http\Response;

class QrController extends Controller
{
    /**
     * Local QR renderer — replaces the external qrserver.com dependency so
     * tickets keep working without internet access.
     */
    public function show(string $ref, QrCodeService $qr): Response
    {
        $booking = BookingLookup::find($ref);

        abort_unless($booking, 404);

        return response($qr->svg($booking->verificationUrl(), 320, 1), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store',
        ]);
    }
}
