<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\TournamentAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.announcements.index', [
            'announcements' => TournamentAnnouncement::with('tournament')->latest('id')->paginate(15),
            'tournaments' => Tournament::orderBy('name')->get(['id', 'name']),
            'editing' => $request->filled('edit') ? TournamentAnnouncement::find($request->query('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        TournamentAnnouncement::create($this->validated($request));

        return back()->with('status', 'تم نشر الإعلان');
    }

    public function update(Request $request, TournamentAnnouncement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return redirect()->route('admin.announcements.index')->with('status', 'تم تحديث الإعلان');
    }

    public function destroy(TournamentAnnouncement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('status', 'تم حذف الإعلان');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'tournament_id' => ['nullable', 'exists:tournaments,id'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:2000'],
            'badge' => ['nullable', 'string', 'max:40'],
            'is_published' => ['nullable', 'boolean'],
        ]) + [
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') ? now() : null,
        ];
    }
}
