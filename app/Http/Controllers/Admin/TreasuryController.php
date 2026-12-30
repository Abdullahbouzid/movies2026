<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TreasuryClosing;
use App\Models\TreasuryTransaction;
use App\Services\TreasuryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TreasuryController extends Controller
{
    public function index(Request $request, TreasuryService $treasury): View
    {
        $from = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: now()->toDateString();

        $transactions = TreasuryTransaction::with(['user', 'payment'])
            ->when($request->query('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->query('direction'), fn ($q, $direction) => $q->where('direction', $direction))
            ->whereDate('occurred_on', '>=', $from)
            ->whereDate('occurred_on', '<=', $to)
            ->latest('occurred_on')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.treasury.index', [
            'transactions' => $transactions,
            'balance' => $treasury->balance(),
            'opening' => $treasury->openingBalance(),
            'todayIn' => $treasury->totalIn(now()->toDateString()),
            'todayOut' => $treasury->totalOut(now()->toDateString()),
            'rangeIn' => (float) TreasuryTransaction::query()->in()
                ->whereDate('occurred_on', '>=', $from)
                ->whereDate('occurred_on', '<=', $to)
                ->sum('amount'),
            'rangeOut' => (float) TreasuryTransaction::query()->out()
                ->whereDate('occurred_on', '>=', $from)
                ->whereDate('occurred_on', '<=', $to)
                ->sum('amount'),
            'byCategory' => $treasury->incomeByCategory($from, $to),
            'sources' => $treasury->incomeBySource($from, $to),
            'from' => $from,
            'to' => $to,
            'categories' => TreasuryTransaction::CATEGORIES,
        ]);
    }

    public function storeOut(Request $request, TreasuryService $treasury): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['required', Rule::in([
                TreasuryTransaction::CATEGORY_EXPENSE,
                TreasuryTransaction::CATEGORY_WITHDRAWAL,
                TreasuryTransaction::CATEGORY_ADJUSTMENT,
            ])],
            'description' => ['required', 'string', 'max:255'],
            'occurred_on' => ['nullable', 'date'],
        ]);

        $treasury->recordOut(
            (float) $data['amount'],
            $data['category'],
            null,
            $data['description'],
            $request->user(),
            $data['occurred_on'] ?? null,
        );

        return back()->with('status', 'تم تسجيل حركة صادرة في الخزينة');
    }

    public function closing(Request $request, TreasuryService $treasury): View
    {
        $date = $request->query('date') ?: now()->toDateString();

        return view('admin.treasury.closing', [
            'date' => $date,
            'summary' => $treasury->dailySummary($date),
            'dayTransactions' => TreasuryTransaction::with('user')->onDate($date)->latest('id')->get(),
            'closings' => TreasuryClosing::with('closedBy')->latest('closing_date')->limit(14)->get(),
            'currency' => Setting::get(Setting::CURRENCY, 'د.ل'),
        ]);
    }

    public function close(Request $request, TreasuryService $treasury): RedirectResponse
    {
        $data = $request->validate([
            'closing_date' => ['required', 'date'],
            'counted_cash' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $closing = $treasury->closeDay(
            $data['closing_date'],
            isset($data['counted_cash']) ? (float) $data['counted_cash'] : null,
            $data['notes'] ?? null,
            $request->user(),
        );

        $message = 'تم إغلاق يوم ' . $data['closing_date'] . ' برصيد ' . number_format((float) $closing->closing_balance, 2);

        if ($closing->counted_cash !== null && (float) $closing->difference !== 0.0) {
            $message .= ' — فرق الجرد: ' . number_format((float) $closing->difference, 2);
        }

        return back()->with('status', $message);
    }
}
