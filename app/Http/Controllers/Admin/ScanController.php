<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\QrCodeService;
use App\Support\BookingLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(Request $request, QrCodeService $qr): View
    {
        return view('admin.scan.index', $this->payload(null, $qr) + ['ref' => $request->query('ref')]);
    }

    public function lookup(Request $request, QrCodeService $qr): View|RedirectResponse
    {
        $data = $request->validate([
            'ref' => ['required', 'string', 'max:255'],
        ]);

        $booking = BookingLookup::find($this->extractRef($data['ref']));

        if (! $booking) {
            return back()
                ->withInput()
                ->with('error', 'لا يوجد حجز بهذا الرقم: ' . $data['ref']);
        }

        return view('admin.scan.index', $this->payload($booking, $qr) + ['ref' => $booking->booking_ref]);
    }

    /**
     * Accepts a raw reference or a full QR URL and returns the reference.
     */
    private function extractRef(string $value): string
    {
        $value = trim($value);

        if (preg_match('/\b(CP|GM|CL|CF)-[A-Z0-9]{4,10}\b/i', $value, $matches)) {
            return strtoupper($matches[0]);
        }

        return strtoupper($value);
    }

    /** @return array<string, mixed> */
    private function payload(mixed $booking, QrCodeService $qr): array
    {
        if (! $booking) {
            return ['booking' => null, 'summary' => [], 'typeLabel' => null, 'qrSvg' => null, 'payments' => collect(), 'bookingType' => null];
        }

        return [
            'booking' => $booking,
            'summary' => BookingLookup::summary($booking),
            'typeLabel' => BookingLookup::typeLabel($booking),
            'qrSvg' => $qr->svg($booking->verificationUrl(), 200),
            'payments' => $booking->payments()->with('receivedBy')->latest('id')->get(),
            'bookingType' => $this->typeKey($booking),
        ];
    }

    private function typeKey(mixed $booking): string
    {
        return match (true) {
            $booking instanceof \App\Models\Booking => 'movie',
            $booking instanceof \App\Models\GameBooking => 'game',
            $booking instanceof \App\Models\ClubBooking => 'club',
            $booking instanceof \App\Models\CafeBooking => 'cafe',
            default => 'movie',
        };
    }
}
