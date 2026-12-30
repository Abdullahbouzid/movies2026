<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Showtime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShowtimeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Showtime::with('movie')->orderBy('day_of_week')->orderBy('start_time');

        if ($movieId = $request->query('movie')) {
            $query->where('movie_id', $movieId);
        }

        if ($request->filled('day')) {
            $query->where('day_of_week', (int) $request->query('day'));
        }

        return view('admin.showtimes.index', [
            'showtimes' => $query->paginate(40)->withQueryString(),
            'movies' => Movie::orderBy('name')->get(['id', 'name']),
            'days' => Showtime::$dayNames,
            'selectedMovie' => $request->query('movie'),
            'selectedDay' => $request->query('day'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->overlaps($data)) {
            return back()->withInput()->with('error', 'يوجد عرض آخر لنفس الفيلم يتقاطع مع هذا الوقت');
        }

        Showtime::create($data);

        return back()->with('status', 'تمت إضافة وقت العرض');
    }

    public function update(Request $request, Showtime $showtime): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->overlaps($data, $showtime->id)) {
            return back()->withInput()->with('error', 'يوجد عرض آخر لنفس الفيلم يتقاطع مع هذا الوقت');
        }

        $showtime->update($data);

        return back()->with('status', 'تم تحديث وقت العرض');
    }

    public function destroy(Showtime $showtime): RedirectResponse
    {
        if ($showtime->bookings()->exists()) {
            return back()->with('error', 'لا يمكن حذف عرض مرتبط بحجوزات');
        }

        $showtime->delete();

        return back()->with('status', 'تم حذف وقت العرض');
    }

    /**
     * Copy one day's schedule to the other six days of the week.
     */
    public function duplicateDay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'movie_id' => ['nullable', 'exists:movies,id'],
        ]);

        $source = Showtime::where('day_of_week', $data['day_of_week'])
            ->when($data['movie_id'] ?? null, fn ($q, $id) => $q->where('movie_id', $id))
            ->get();

        if ($source->isEmpty()) {
            return back()->with('error', 'لا توجد أوقات عرض في اليوم المحدد');
        }

        $created = 0;

        foreach (range(0, 6) as $day) {
            if ($day === (int) $data['day_of_week']) {
                continue;
            }

            foreach ($source as $showtime) {
                $exists = Showtime::where('movie_id', $showtime->movie_id)
                    ->where('day_of_week', $day)
                    ->where('start_time', $showtime->start_time)
                    ->exists();

                if (! $exists) {
                    Showtime::create([
                        'movie_id' => $showtime->movie_id,
                        'day_of_week' => $day,
                        'start_time' => $showtime->start_time,
                        'end_time' => $showtime->end_time,
                        'capacity' => $showtime->capacity,
                    ]);
                    $created++;
                }
            }
        }

        return back()->with('status', "تم نسخ الجدول إلى بقية الأيام ({$created} عرض جديد)");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'movie_id' => ['required', 'exists:movies,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function overlaps(array $data, ?int $ignoreId = null): bool
    {
        return Showtime::where('movie_id', $data['movie_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                    ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                    ->orWhere(fn ($inner) => $inner->where('start_time', '<=', $data['start_time'])->where('end_time', '>=', $data['end_time']));
            })
            ->exists();
    }
}
