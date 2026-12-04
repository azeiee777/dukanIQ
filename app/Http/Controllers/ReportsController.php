<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use App\Services\TransactionService;
use App\Services\UdhariService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only reporting. Every figure comes from the same service methods the
 * dashboard and exports use, so the numbers always agree.
 */
class ReportsController extends Controller
{
    public function __construct(
        protected TransactionService $transactions,
        protected ProductService $products,
        protected UdhariService $udhari,
    ) {
    }

    public function index(Request $request)
    {
        $userId = Auth::id();

        // Period: same semantics as the dashboard (defaults to this month).
        $filters = $request->only(['date', 'start_date', 'end_date']);
        $hasCustomRange = ! empty($filters['start_date']) && ! empty($filters['end_date']);
        if (! $hasCustomRange && empty($filters['date'])) {
            $filters['date'] = 'month';
        }

        $period = $this->transactions->getFilteredTransactions($userId, $filters);
        $income = (float) $period->where('type', 'sale')->sum('amount');
        $expense = (float) $period->where('type', 'expense')->sum('amount');

        $expenseByCategory = $period->where('type', 'expense')
            ->groupBy('category')
            ->map(fn ($rows) => (float) $rows->sum('amount'))
            ->sortDesc();

        // Six-month trend, independent of the selected period.
        $trendStart = now()->startOfMonth()->subMonths(5);
        $recent = $this->transactions->getFilteredTransactions($userId, [
            'start_date' => $trendStart->toDateString(),
            'end_date' => now()->toDateString(),
        ]);
        $trend = collect(range(0, 5))->map(function ($offset) use ($trendStart, $recent) {
            $month = $trendStart->copy()->addMonths($offset);
            $rows = $recent->filter(fn ($t) => Carbon::parse($t->date)->isSameMonth($month));

            return [
                'label' => $month->format('M'),
                'full' => $month->format('F Y'),
                'sales' => (float) $rows->where('type', 'sale')->sum('amount'),
                'expenses' => (float) $rows->where('type', 'expense')->sum('amount'),
            ];
        });

        return view('reports.index', [
            'filters' => $filters,
            'hasCustomRange' => $hasCustomRange,
            'summary' => [
                'income' => $income,
                'expense' => $expense,
                'profit' => $income - $expense,
                'count' => $period->count(),
                'salesCount' => $period->where('type', 'sale')->count(),
            ],
            'expenseByCategory' => $expenseByCategory,
            'trend' => $trend,
            'stockValue' => $this->products->totalStockValue(),
            'lowStockCount' => $this->products->lowStockProducts()->count(),
            'udhariTotals' => $this->udhari->totals(),
        ]);
    }
}
