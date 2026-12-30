<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GamePrice;
use App\Models\PlayTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        return view('admin.games.index', [
            'games' => Game::withCount(['prices', 'playTimes', 'bookings'])->orderBy('sort_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.games.form', [
            'game' => new Game(['is_active' => true, 'sort_order' => 0]),
            'days' => PlayTime::$dayNames,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $game = Game::create($this->validated($request));
        $this->syncPrices($game, $request);
        $this->syncPlayTimes($game, $request);

        return redirect()->route('admin.games.edit', $game)->with('status', 'تمت إضافة اللعبة');
    }

    public function edit(Game $game): View
    {
        $game->load(['prices', 'playTimes']);

        return view('admin.games.form', [
            'game' => $game,
            'days' => PlayTime::$dayNames,
        ]);
    }

    public function update(Request $request, Game $game): RedirectResponse
    {
        $game->update($this->validated($request));
        $this->syncPrices($game, $request);
        $this->syncPlayTimes($game, $request);

        return back()->with('status', 'تم تحديث اللعبة');
    }

    public function destroy(Game $game): RedirectResponse
    {
        if ($game->bookings()->exists() || $game->tournaments()->exists()) {
            return back()->with('error', 'لا يمكن حذف لعبة مرتبطة بحجوزات أو بطولات');
        }

        $game->prices()->delete();
        $game->playTimes()->delete();
        $game->delete();

        return redirect()->route('admin.games.index')->with('status', 'تم حذف اللعبة');
    }

    public function toggle(Game $game): RedirectResponse
    {
        $game->update(['is_active' => ! $game->is_active]);

        return back()->with('status', $game->is_active ? 'تم تفعيل اللعبة' : 'تم إخفاء اللعبة من الموقع');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:16'],
            'meta' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'color_from' => ['nullable', 'string', 'max:9'],
            'color_to' => ['nullable', 'string', 'max:9'],
            'badge' => ['nullable', 'string', 'max:20'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'ratings_count' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function syncPrices(Game $game, Request $request): void
    {
        $rows = collect($request->input('prices', []))
            ->filter(fn ($row) => filled($row['label'] ?? null) && filled($row['minutes'] ?? null) && filled($row['price'] ?? null))
            ->values();

        if ($rows->isEmpty()) {
            return;
        }

        $game->prices()->delete();

        $rows->each(function ($row, $index) use ($game) {
            GamePrice::create([
                'game_id' => $game->id,
                'label' => $row['label'],
                'minutes' => (int) $row['minutes'],
                'price' => (float) $row['price'],
                'is_default' => (bool) ($row['is_default'] ?? false) || $index === 0,
                'sort_order' => $index,
            ]);
        });
    }

    private function syncPlayTimes(Game $game, Request $request): void
    {
        $rows = collect($request->input('play_times', []))
            ->filter(fn ($row) => filled($row['start_time'] ?? null) && filled($row['end_time'] ?? null))
            ->values();

        if ($rows->isEmpty()) {
            return;
        }

        $game->playTimes()->delete();

        $rows->each(fn ($row) => PlayTime::create([
            'game_id' => $game->id,
            'day_of_week' => (int) $row['day_of_week'],
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'is_active' => (bool) ($row['is_active'] ?? true),
        ]));
    }
}
