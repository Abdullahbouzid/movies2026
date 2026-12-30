<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentParticipant;
use App\Support\TournamentDraw;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TournamentController extends Controller
{
    public function index(): View
    {
        return view('admin.tournaments.index', [
            'tournaments' => Tournament::with('game')
                ->withCount(['participants', 'matches'])
                ->latest('id')
                ->get(),
            'statuses' => Tournament::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('admin.tournaments.form', [
            'tournament' => new Tournament(['format' => 'knockout', 'status' => 'upcoming']),
            'games' => Game::orderBy('name')->get(['id', 'name']),
            'statuses' => Tournament::STATUSES,
            'formats' => Tournament::FORMATS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tournament = Tournament::create($this->validated($request));

        return redirect()->route('admin.tournaments.edit', $tournament)->with('status', 'تم إنشاء البطولة — أضف المشاركين ثم نفّذ القرعة');
    }

    public function edit(Tournament $tournament): View
    {
        $tournament->load(['participants', 'matches.playerOne', 'matches.playerTwo', 'matches.winner', 'game']);

        return view('admin.tournaments.form', [
            'tournament' => $tournament,
            'games' => Game::orderBy('name')->get(['id', 'name']),
            'statuses' => Tournament::STATUSES,
            'formats' => Tournament::FORMATS,
        ]);
    }

    public function update(Request $request, Tournament $tournament): RedirectResponse
    {
        $tournament->update($this->validated($request));

        return back()->with('status', 'تم تحديث البطولة');
    }

    public function destroy(Tournament $tournament): RedirectResponse
    {
        $tournament->matches()->delete();
        $tournament->participants()->delete();
        $tournament->delete();

        return redirect()->route('admin.tournaments.index')->with('status', 'تم حذف البطولة');
    }

    public function storeParticipant(Request $request, Tournament $tournament): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        if ($tournament->isDrawn()) {
            return back()->with('error', 'لا يمكن إضافة مشاركين بعد إجراء القرعة — أعد القرعة أولًا');
        }

        $tournament->participants()->create($data);

        return back()->with('status', 'تمت إضافة المشارك');
    }

    public function destroyParticipant(Tournament $tournament, TournamentParticipant $participant): RedirectResponse
    {
        abort_unless($participant->tournament_id === $tournament->id, 404);

        if ($tournament->isDrawn()) {
            return back()->with('error', 'أعد القرعة قبل تعديل المشاركين');
        }

        $participant->delete();

        return back()->with('status', 'تم حذف المشارك');
    }

    public function draw(Tournament $tournament, TournamentDraw $draw): RedirectResponse
    {
        if ($tournament->participants()->count() < 2) {
            return back()->with('error', 'تحتاج إلى مشاركين اثنين على الأقل لإجراء القرعة');
        }

        $draw->draw($tournament);

        return back()->with('status', 'تمت القرعة وبناء جدول المباريات');
    }

    public function score(Request $request, Tournament $tournament, TournamentMatch $match): RedirectResponse
    {
        abort_unless($match->tournament_id === $tournament->id, 404);

        $data = $request->validate([
            'score_one' => ['nullable', 'integer', 'min:0', 'max:999'],
            'score_two' => ['nullable', 'integer', 'min:0', 'max:999'],
            'winner_id' => ['nullable', 'integer', 'exists:tournament_participants,id'],
        ]);

        $winnerId = $data['winner_id'] ?? null;

        if (! $winnerId && isset($data['score_one'], $data['score_two']) && $data['score_one'] !== null && $data['score_two'] !== null && $data['score_one'] !== $data['score_two']) {
            $winnerId = $data['score_one'] > $data['score_two'] ? $match->player_one_id : $match->player_two_id;
        }

        if ($winnerId && ! in_array($winnerId, [$match->player_one_id, $match->player_two_id], true)) {
            return back()->with('error', 'الفائز يجب أن يكون أحد طرفي المباراة');
        }

        $match->update([
            'score_one' => $data['score_one'] ?? null,
            'score_two' => $data['score_two'] ?? null,
            'winner_id' => $winnerId,
        ]);

        if ($tournament->status === 'drawn') {
            $tournament->update(['status' => 'running']);
        }

        return back()->with('status', 'تم حفظ نتيجة المباراة وتحديث الدور التالي');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'game_id' => ['required', 'exists:games,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'participants_count' => ['nullable', 'integer', 'min:2', 'max:512'],
            'format' => ['required', 'in:knockout,league,groups'],
            'status' => ['required', 'in:upcoming,open,drawn,running,finished'],
            'entry_fee' => ['nullable', 'numeric', 'min:0'],
            'prize' => ['nullable', 'numeric', 'min:0'],
            'starts_on' => ['nullable', 'date'],
            'starts_at' => ['nullable', 'date_format:H:i'],
        ]);
    }
}
