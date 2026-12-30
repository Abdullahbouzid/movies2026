<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\TreasuryClosing;
use App\Models\TreasuryTransaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class TreasuryService
{
    public function openingBalance(): float
    {
        return (float) Setting::get(Setting::TREASURY_OPENING_BALANCE, 0);
    }

    public function balance(?string $untilDate = null): float
    {
        $in = (float) TreasuryTransaction::query()
            ->in()
            ->when($untilDate, fn ($q) => $q->whereDate('occurred_on', '<=', $untilDate))
            ->sum('amount');

        $out = (float) TreasuryTransaction::query()
            ->out()
            ->when($untilDate, fn ($q) => $q->whereDate('occurred_on', '<=', $untilDate))
            ->sum('amount');

        return round($this->openingBalance() + $in - $out, 2);
    }

    public function totalIn(?string $date = null): float
    {
        return (float) TreasuryTransaction::query()
            ->in()
            ->when($date, fn ($q) => $q->whereDate('occurred_on', $date))
            ->sum('amount');
    }

    public function totalOut(?string $date = null): float
    {
        return (float) TreasuryTransaction::query()
            ->out()
            ->when($date, fn ($q) => $q->whereDate('occurred_on', $date))
            ->sum('amount');
    }

    public function recordIn(float $amount, string $category, ?string $reference, ?string $description, ?int $paymentId, ?User $user, ?string $date = null): TreasuryTransaction
    {
        return TreasuryTransaction::create([
            'direction' => TreasuryTransaction::DIRECTION_IN,
            'category' => $category,
            'amount' => round($amount, 2),
            'reference' => $reference,
            'description' => $description,
            'payment_id' => $paymentId,
            'user_id' => $user?->id,
            'occurred_on' => $date ?? CarbonImmutable::now()->toDateString(),
        ]);
    }

    public function recordOut(float $amount, string $category, ?string $reference, ?string $description, ?User $user, ?string $date = null): TreasuryTransaction
    {
        return TreasuryTransaction::create([
            'direction' => TreasuryTransaction::DIRECTION_OUT,
            'category' => $category,
            'amount' => round($amount, 2),
            'reference' => $reference,
            'description' => $description,
            'user_id' => $user?->id,
            'occurred_on' => $date ?? CarbonImmutable::now()->toDateString(),
        ]);
    }

    /**
     * Breakdown of the cash coming in, grouped by booking category.
     *
     * @return Collection<string, float>
     */
    public function incomeByCategory(?string $from = null, ?string $to = null): Collection
    {
        return TreasuryTransaction::query()
            ->in()
            ->when($from, fn ($q) => $q->whereDate('occurred_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('occurred_on', '<=', $to))
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (float) $v);
    }


    /**
     * Income split per revenue stream (movie tickets, games, club, café).
     * Each row carries the period total, today's total, payment count and the
     * share of the period income so the panel can show "where the money came from".
     *
     * @return array<string, array{label:string,period:float,today:float,count:int,share:float}>
     */
    public function incomeBySource(?string $from = null, ?string $to = null): array
    {
        $sources = [
            TreasuryTransaction::CATEGORY_MOVIE,
            TreasuryTransaction::CATEGORY_GAME,
            TreasuryTransaction::CATEGORY_CLUB,
            TreasuryTransaction::CATEGORY_CAFE,
        ];

        $base = fn () => TreasuryTransaction::query()->in()
            ->when($from, fn ($q) => $q->whereDate('occurred_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('occurred_on', '<=', $to));

        $period = $base()
            ->whereIn('category', $sources)
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as payments')
            ->groupBy('category')
            ->get()
            ->keyBy('category');

        $today = $base()
            ->whereIn('category', $sources)
            ->whereDate('occurred_on', now()->toDateString())
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $grand = (float) $period->sum('total');

        $rows = [];

        foreach ($sources as $source) {
            $total = (float) ($period[$source]->total ?? 0);

            $rows[$source] = [
                'label' => TreasuryTransaction::CATEGORIES[$source],
                'period' => $total,
                'today' => (float) ($today[$source] ?? 0),
                'count' => (int) ($period[$source]->payments ?? 0),
                'share' => $grand > 0 ? round($total / $grand * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    /**
     * Per-day movement used by the daily closing screen.
     *
     * @return array{opening:float,in:float,out:float,closing:float,count:int}
     */
    public function dailySummary(string $date): array
    {
        $previousClosing = TreasuryClosing::query()
            ->whereDate('closing_date', '<', $date)
            ->orderByDesc('closing_date')
            ->first();

        $opening = $previousClosing
            ? (float) $previousClosing->closing_balance
            : $this->openingBalance();

        $in = $this->totalIn($date);
        $out = $this->totalOut($date);

        return [
            'opening' => round($opening, 2),
            'in' => round($in, 2),
            'out' => round($out, 2),
            'closing' => round($opening + $in - $out, 2),
            'count' => TreasuryTransaction::onDate($date)->count(),
        ];
    }

    public function closeDay(string $date, ?float $countedCash, ?string $notes, User $user): TreasuryClosing
    {
        $summary = $this->dailySummary($date);
        $difference = $countedCash === null ? 0 : round($countedCash - $summary['closing'], 2);

        return TreasuryClosing::updateOrCreate(
            ['closing_date' => $date],
            [
                'opening_balance' => $summary['opening'],
                'total_in' => $summary['in'],
                'total_out' => $summary['out'],
                'closing_balance' => $summary['closing'],
                'counted_cash' => $countedCash,
                'difference' => $difference,
                'notes' => $notes,
                'closed_by' => $user->id,
            ],
        );
    }
}
