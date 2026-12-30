<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    protected $fillable = [
        'tournament_id', 'round', 'round_label', 'position',
        'player_one_id', 'player_two_id', 'winner_id', 'score_one', 'score_two',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $match) {
            if ($match->wasChanged('winner_id') || $match->wasRecentlyCreated) {
                $match->propagateWinner();
            }
        });
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function playerOne(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'player_one_id');
    }

    public function playerTwo(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'player_two_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'winner_id');
    }

    public function label(): string
    {
        return ($this->playerOne?->name ?? '—') . ' × ' . ($this->playerTwo?->name ?? '—');
    }

    public function isBye(): bool
    {
        return ($this->player_one_id === null) !== ($this->player_two_id === null);
    }

    public function isPlayable(): bool
    {
        return $this->player_one_id !== null && $this->player_two_id !== null;
    }

    /**
     * Push the winner into the next round slot so the bracket advances without
     * manual re-entry. Winning the final closes the tournament.
     */
    public function propagateWinner(): void
    {
        if (! $this->winner_id) {
            return;
        }

        $next = static::where('tournament_id', $this->tournament_id)
            ->where('round', $this->round + 1)
            ->where('position', (int) ceil($this->position / 2))
            ->first();

        if (! $next) {
            $this->closeIfFinal();

            return;
        }

        $slot = $this->position % 2 === 1 ? 'player_one_id' : 'player_two_id';

        if ($next->{$slot} !== $this->winner_id) {
            $next->{$slot} = $this->winner_id;
            $next->save();
        }
    }

    /**
     * Only a completed last round of a multi-round bracket closes the
     * tournament; this keeps the draw (which creates rounds one by one) from
     * marking it finished early.
     */
    private function closeIfFinal(): void
    {
        $lastRound = (int) static::where('tournament_id', $this->tournament_id)->max('round');

        $roundComplete = ! static::where('tournament_id', $this->tournament_id)
            ->where('round', $this->round)
            ->whereNull('winner_id')
            ->exists();

        $tournament = $this->tournament;

        if ($tournament && $lastRound > 1 && $this->round === $lastRound && $roundComplete && $tournament->status !== 'finished') {
            $tournament->update(['status' => 'finished']);
        }
    }
}
