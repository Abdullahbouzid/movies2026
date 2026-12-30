<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CafeBooking;
use App\Models\ClubBooking;
use App\Models\GameBooking;
use App\Models\Showtime;
use App\Models\TreasuryTransaction;
use App\Services\TreasuryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TreasuryService $treasury): View
    {
        $today = now()->toDateString();

        $movieBookings = Booking::with(['movie', 'package', 'showtime'])->latest('id')->limit(6)->get();

        $pending = Booking::where('payment_status', 'pending')->count()
            + GameBooking::where('payment_status', 'pending')->count()
            + ClubBooking::where('payment_status', 'pending')->count()
            + CafeBooking::where('payment_status', 'pending')->count();

        $todayShowtimes = Showtime::with('movie')
            ->where('day_of_week', now()->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        $seatsToday = (int) Booking::whereDate('show_date', $today)->sum('seats');
        $capacityToday = (int) $todayShowtimes->sum('capacity');

        return view('admin.dashboard', [
            'revenueToday' => $treasury->totalIn($today),
            'expensesToday' => $treasury->totalOut($today),
            'balance' => $treasury->balance(),
            'pending' => $pending,
            'bookingsToday' => Booking::whereDate('show_date', $today)->count()
                + GameBooking::whereDate('play_date', $today)->count(),
            'attendedToday' => Booking::whereDate('show_date', $today)->where('attendance_status', 'attended')->count(),
            'recentBookings' => $movieBookings,
            'recentTransactions' => TreasuryTransaction::with('user')->latest('id')->limit(8)->get(),
            'todayShowtimes' => $todayShowtimes,
            'seatsToday' => $seatsToday,
            'capacityToday' => $capacityToday,
            'incomeByCategory' => $treasury->incomeByCategory($today, $today),
            'incomeSources' => $treasury->incomeBySource($today, $today),
            'weekly' => collect(range(6, 0))->map(function ($daysAgo) use ($treasury) {
                $date = now()->subDays($daysAgo)->toDateString();

                return [
                    'label' => now()->subDays($daysAgo)->translatedFormat('D'),
                    'date' => $date,
                    'in' => $treasury->totalIn($date),
                ];
            }),
        ]);
    }
}
