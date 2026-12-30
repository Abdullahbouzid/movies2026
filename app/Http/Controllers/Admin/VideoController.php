<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\MovieVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        $query = MovieVideo::with('movie')->orderByDesc('id');

        if ($movieId = $request->query('movie')) {
            $query->where('movie_id', $movieId);
        }

        return view('admin.videos.index', [
            'videos' => $query->paginate(15)->withQueryString(),
            'movies' => Movie::orderBy('name')->get(['id', 'name']),
            'totalSize' => (int) MovieVideo::sum('size'),
        ]);
    }

    public function toggle(MovieVideo $video): RedirectResponse
    {
        $video->update(['is_published' => ! $video->is_published]);

        return back()->with('status', $video->is_published ? 'تم نشر الفيديو' : 'تم إخفاء الفيديو');
    }

    public function destroy(MovieVideo $video): RedirectResponse
    {
        Storage::disk('public')->delete($video->path);
        $video->delete();

        return back()->with('status', 'تم حذف الفيديو من القرص');
    }
}
