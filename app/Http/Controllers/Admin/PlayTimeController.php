<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\PlayTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayTimeController extends Controller
{
    public function index(Request $request): View
    {
        $query = PlayTime::with('game')->orderBy('day_of_week')->orderBy('start_time');

        if ($gameId = $request->query('game')) {
            $query->where('game_id', $gameId);
        }

        return view('admin.play-times.index', [
            'playTimes' => $query->paginate(40)->withQueryString(),
            'games' => Game::orderBy('name')->get(['id', 'name']),
            'days' => PlayTime::$dayNames,
            'selectedGame' => $request->query('game'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PlayTime::create($this->validated($request));

        return back()->with('status', 'تمت إضافة وقت اللعب');
    }

    public function update(Request $request, PlayTime $playTime): RedirectResponse
    {
        $playTime->update($this->validated($request));

        return back()->with('status', 'تم تحديث وقت اللعب');
    }

    public function destroy(PlayTime $playTime): RedirectResponse
    {
        if ($playTime->bookings()->exists()) {
            return back()->with('error', 'لا يمكن حذف وقت مرتبط بحجوزات');
        }

        $playTime->delete();

        return back()->with('status', 'تم حذف وقت اللعب');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'game_id' => ['required', 'exists:games,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}