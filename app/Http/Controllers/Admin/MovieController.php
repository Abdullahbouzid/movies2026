<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieVideo;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function index(Request $request): View
    {
        $query = Movie::with('genre')->withCount(['showtimes', 'videos', 'bookings']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('admin.movies.index', [
            'movies' => $query->orderByDesc('id')->paginate(12)->withQueryString(),
            'statuses' => [
                Movie::STATUS_AVAILABLE => 'معروض الآن',
                Movie::STATUS_COMING_SOON => 'قريبًا',
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.movies.form', [
            'movie' => new Movie(['status' => Movie::STATUS_AVAILABLE, 'duration' => 120, 'age_rating' => '+12']),
            'genres' => Genre::orderBy('name')->get(),
            'packages' => Package::orderBy('seats_count')->get(),
            'prices' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $movie = Movie::create($this->validated($request));
        $this->syncPrices($movie, $request);

        return redirect()->route('admin.movies.edit', $movie)->with('status', 'تمت إضافة الفيلم — أضف أوقات العرض والفيديوهات من نفس الصفحة');
    }

    public function edit(Movie $movie): View
    {
        $movie->load(['videos', 'packages', 'showtimes']);

        return view('admin.movies.form', [
            'movie' => $movie,
            'genres' => Genre::orderBy('name')->get(),
            'packages' => Package::orderBy('seats_count')->get(),
            'prices' => $movie->packages->mapWithKeys(fn ($p) => [$p->id => (float) $p->pivot->price])->all(),
        ]);
    }

    public function update(Request $request, Movie $movie): RedirectResponse
    {
        $movie->update($this->validated($request));
        $this->syncPrices($movie, $request);

        return back()->with('status', 'تم تحديث بيانات الفيلم');
    }

    public function destroy(Movie $movie): RedirectResponse
    {
        if ($movie->bookings()->exists()) {
            return back()->with('error', 'لا يمكن حذف فيلم مرتبط بحجوزات');
        }

        foreach ($movie->videos as $video) {
            Storage::disk('public')->delete($video->path);
        }

        $movie->videos()->delete();
        $movie->packages()->detach();
        $movie->showtimes()->delete();
        $movie->delete();

        return redirect()->route('admin.movies.index')->with('status', 'تم حذف الفيلم');
    }

    public function storeVideo(Request $request, Movie $movie): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:trailer,teaser,feature'],
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska,video/ogg', 'max:1048576'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'video.mimetypes' => 'صيغة الفيديو غير مدعومة. استخدم MP4 أو WebM أو MOV.',
            'video.max' => 'حجم الفيديو يتجاوز 1 جيجابايت.',
        ]);

        $file = $request->file('video');
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'video';
        $path = $file->storeAs('movies/' . $movie->id, $name . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension(), 'public');

        MovieVideo::create([
            'movie_id' => $movie->id,
            'title' => $data['title'],
            'path' => $path,
            'mime' => $file->getClientMimeType() ?: 'video/mp4',
            'size' => $file->getSize(),
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'type' => $data['type'],
            'is_published' => $request->boolean('is_published', true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return back()->with('status', 'تم رفع الفيديو وحفظه على القرص العام');
    }

    public function destroyVideo(Movie $movie, MovieVideo $video): RedirectResponse
    {
        abort_unless($video->movie_id === $movie->id, 404);

        Storage::disk('public')->delete($video->path);
        $video->delete();

        return back()->with('status', 'تم حذف الفيديو');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'genre_id' => ['required', 'exists:genres,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', 'max:600'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'ratings_count' => ['nullable', 'integer', 'min:0'],
            'age_rating' => ['nullable', 'string', 'max:10'],
            'status' => ['required', 'in:available,coming_soon'],
            'badge' => ['nullable', 'string', 'max:30'],
            'release_date' => ['nullable', 'date'],
            'image' => ['nullable', 'string', 'max:255'],
            'poster_from' => ['nullable', 'string', 'max:9'],
            'poster_to' => ['nullable', 'string', 'max:9'],
            'accent_icon' => ['nullable', 'string', 'max:16'],
        ]);
    }

    private function syncPrices(Movie $movie, Request $request): void
    {
        $prices = collect($request->input('prices', []))
            ->filter(fn ($price, $packageId) => $price !== null && $price !== '' && Package::whereKey($packageId)->exists())
            ->mapWithKeys(fn ($price, $packageId) => [(int) $packageId => ['price' => round((float) $price, 2)]]);

        $movie->packages()->sync($prices->all());
    }
}
