<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Setting;
use App\Models\Showtime;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Full-screen "cinema lobby" screen: what is playing today, refreshed
 * automatically on a TV / kiosk display.
 */
class TvController extends Controller
{
    public function index(Request $request): View
    {
        $day = $request->filled('day') ? (int) $request->query('day') : now()->dayOfWeek;
        $day = max(0, min(6, $day));

        $showtimes = Showtime::with('movie.genre')
            ->where('day_of_week', $day)
            ->whereHas('movie', fn ($q) => $q->where('status', Movie::STATUS_AVAILABLE))
            ->orderBy('start_time')
            ->get()
            ->groupBy('movie_id');

        $movies = $showtimes->map(function ($items) {
            $movie = $items->first()->movie;
            $movie->setRelation('todayShowtimes', $items->sortBy('start_time')->values());

            return $movie;
        })->values();

        $now = now();
        $current = $movies->first(fn ($movie) => $movie->todayShowtimes->contains(
            fn ($showtime) => $showtime->start_time <= $now->format('H:i:s') && $showtime->end_time >= $now->format('H:i:s')
        ));

        $comingSoon = Movie::with('genre')
            ->where('status', Movie::STATUS_COMING_SOON)
            ->orderBy('release_date')
            ->limit(8)
            ->get();

        return view('tv.index', [
            'movies' => $movies,
            'comingSoon' => $comingSoon,
            'day' => $day,
            'days' => Showtime::$dayNames,
            'current' => $current,
            'now' => $now,
            'rotateSeconds' => (int) Setting::get(Setting::TV_ROTATE_SECONDS, 12),
            'refreshSeconds' => (int) Setting::get(Setting::TV_REFRESH_SECONDS, 60),
        ]);
    }
}
