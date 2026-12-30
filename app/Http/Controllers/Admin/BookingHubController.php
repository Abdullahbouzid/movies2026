<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CafeBooking;
use App\Models\ClubBooking;
use App\Models\GameBooking;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * One hub for every booking family (cinema tickets, games, club, cafe) so the
 * payment / attendance workflow is identical everywhere.
 */
class BookingHubController extends Controller
{
    public const TYPES = [
        'movie' => Booking::class,
        'game' => GameBooking::class,
        'club' => ClubBooking::class,
        'cafe' => CafeBooking::class,
    ];

    public const LABELS = [
        'movie' => 'تذاكر السينما',
        'game' => 'حجوزات الألعاب',
        'club' => 'حجوزات النادي',
        'cafe' => 'حجوزات المقهى',
    ];

    private function model(string $type): Model
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return app(self::TYPES[$type]);
    }

    public function index(Request $request, string $type = 'movie'): View
    {
        $model = $this->model($type);
        $query = $model->newQuery()->with($this->relations($type));

        if ($status = $request->query('status')) {
            $query->where('payment_status', $status);
        }

        if ($attendance = $request->query('attendance')) {
            $query->where('attendance_status', $attendance);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_ref', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $items = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => $model->newQuery()->count(),
            'paid' => $model->newQuery()->where('payment_status', 'paid')->count(),
            'pending' => $model->newQuery()->where('payment_status', 'pending')->count(),
            'revenue' => (float) $model->newQuery()->where('payment_status', 'paid')->sum('price'),
        ];

        return view('admin.bookings.index', [
            'type' => $type,
            'label' => self::LABELS[$type],
            'items' => $items,
            'stats' => $stats,
            'paymentMethods' => Payment::METHODS,
        ]);
    }

    public function show(string $type, int $id, QrCodeService $qr): View
    {
        $booking = $this->model($type)->newQuery()->with($this->relations($type))->findOrFail($id);

        return view('admin.bookings.show', [
            'type' => $type,
            'label' => self::LABELS[$type],
            'booking' => $booking,
            'summary' => \App\Support\BookingLookup::summary($booking),
            'payments' => $booking->payments()->with('receivedBy')->latest('id')->get(),
            'qrSvg' => $qr->svg($booking->verificationUrl(), 220),
        ]);
    }

    public function pay(Request $request, string $type, int $id, PaymentService $payments): RedirectResponse
    {
        $booking = $this->model($type)->newQuery()->findOrFail($id);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if ($booking->isPaid()) {
            return back()->with('error', 'هذا الحجز مدفوع مسبقًا');
        }

        $payments->confirm($booking, $request->user(), (float) $data['amount'], $data['method'], $data['notes'] ?? null);

        return back()->with('status', 'تم تأكيد الدفع وتحديث الخزينة');
    }

    public function attend(Request $request, string $type, int $id, PaymentService $payments): RedirectResponse
    {
        $booking = $this->model($type)->newQuery()->findOrFail($id);

        if (! $booking->isPaid()) {
            return back()->with('error', 'لا يمكن تسجيل الحضور قبل تأكيد الدفع');
        }

        $payments->markAttended($booking);

        return back()->with('status', 'تم تسجيل حضور ' . $booking->booking_ref);
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $booking = $this->model($type)->newQuery()->findOrFail($id);

        if ($booking->isPaid()) {
            return back()->with('error', 'لا يمكن حذف حجز مدفوع — استخدم الاسترجاع أولًا');
        }

        $booking->payments()->delete();
        $booking->delete();

        return back()->with('status', 'تم حذف الحجز');
    }

    /** @return array<int, string> */
    private function relations(string $type): array
    {
        return match ($type) {
            'movie' => ['movie', 'package', 'showtime'],
            'game' => ['game', 'playTime'],
            default => [],
        };
    }
}
