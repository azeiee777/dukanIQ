<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use App\Services\TransactionService;
use App\Services\UdhariService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $service;
    protected $products;
    protected $udhari;

    public function __construct(TransactionService $service, ProductService $products, UdhariService $udhari)
    {
        $this->service = $service;
        $this->products = $products;
        $this->udhari = $udhari;
    }

    public function index(Request $request)
    {
        $userId = Auth::id();

        // Default to the current month when no period is chosen, so the numbers
        // match the "This month" chip the UI highlights. A custom range wins.
        $filters = $request->all();
        $hasCustomRange = !empty($filters['start_date']) && !empty($filters['end_date']);
        if (!$hasCustomRange && empty($filters['date'])) {
            $filters['date'] = 'month';
        }

        // Get transactions based on current filters (Date, Type, Category)
        $transactions = $this->service->getFilteredTransactions($userId, $filters);

        // Calculate stats based on the FILTERED view.
        // Example: If viewing "This Month", stats will show profit for this month only.
        $income = $transactions->where('type', 'sale')->sum('amount');
        $expense = $transactions->where('type', 'expense')->sum('amount');
        $cashProfit = $income - $expense;

        // Business Position: what you hold + are owed, net of what you owe.
        // Kept deliberately separate from Cash Profit above (see plan notes) —
        // stock and receivables aren't cash in hand yet.
        $stockValue = $this->products->totalStockValue();
        $udhariTotals = $this->udhari->totals();
        $businessPosition = $stockValue + $udhariTotals['net'];

        // Read-only context for the UI: the comparable previous period and a
        // cash-flow series. Both reuse getFilteredTransactions with the same
        // type/category scope, so they always agree with the figures above.
        $scope = array_intersect_key($filters, array_flip(['type', 'category']));

        return view('dashboard', [
            'transactions' => $transactions,
            'products' => $this->products->listAll(true),
            'stats' => [
                'income' => $income,
                'expense' => $expense,
                'profit' => $cashProfit,
            ],
            'previous' => $this->previousPeriod($userId, $filters, $hasCustomRange, $scope),
            'cashflow' => $this->cashflow($userId, $filters, $hasCustomRange, $scope),
            'position' => [
                'stockValue' => $stockValue,
                'receivable' => $udhariTotals['receivable'],
                'payable' => $udhariTotals['payable'],
                'net' => $businessPosition,
                'totalWorth' => $cashProfit + $businessPosition,
            ],
            // Pass filters back to view to keep UI state active
            'currentFilters' => [
                'date' => $filters['date'] ?? 'month',
                'type' => $request->get('type', 'all'),
                'category' => $request->get('category', 'all')
            ]
        ]);
    }

    /**
     * Totals for the period you'd naturally compare against:
     * today → yesterday, this month → same days last month,
     * custom range → the equally long range just before it. All time → none.
     */
    private function previousPeriod(int $userId, array $filters, bool $hasCustomRange, array $scope): ?array
    {
        $today = Carbon::today();

        if ($hasCustomRange) {
            $start = Carbon::parse($filters['start_date'])->startOfDay();
            $end = Carbon::parse($filters['end_date'])->startOfDay();
            $days = $start->diffInDays($end) + 1;
            [$from, $to, $label] = [$start->copy()->subDays($days), $start->copy()->subDay(), "vs previous {$days} days"];
        } elseif (($filters['date'] ?? null) === 'today') {
            [$from, $to, $label] = [$today->copy()->subDay(), $today->copy()->subDay(), 'vs yesterday'];
        } elseif (($filters['date'] ?? null) === 'month') {
            $from = $today->copy()->startOfMonth()->subMonthNoOverflow();
            $to = $from->copy()->day(min($today->day, $from->daysInMonth));
            $label = 'vs same days last month';
        } else {
            return null;
        }

        $rows = $this->service->getFilteredTransactions($userId, $scope + [
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
        ]);
        $income = (float) $rows->where('type', 'sale')->sum('amount');
        $expense = (float) $rows->where('type', 'expense')->sum('amount');

        return ['income' => $income, 'expense' => $expense, 'profit' => $income - $expense, 'label' => $label];
    }

    /**
     * Cash-flow buckets for the hero chart. Daily for short windows (last 30
     * days for today/this month, or a custom range up to 45 days); monthly for
     * longer ranges and all time (last 12 months).
     */
    private function cashflow(int $userId, array $filters, bool $hasCustomRange, array $scope): array
    {
        $today = Carbon::today();

        if ($hasCustomRange) {
            $from = Carbon::parse($filters['start_date'])->startOfDay();
            $to = Carbon::parse($filters['end_date'])->startOfDay();
            $daily = $from->diffInDays($to) <= 45;
            if (! $daily) {
                $from = $from->copy()->startOfMonth()->max($to->copy()->startOfMonth()->subMonths(23));
            }
            $title = $daily ? 'Selected range' : 'Selected range, by month';
        } elseif (($filters['date'] ?? null) === 'all') {
            [$from, $to, $daily, $title] = [$today->copy()->startOfMonth()->subMonths(11), $today, false, 'Last 12 months'];
        } else {
            [$from, $to, $daily, $title] = [$today->copy()->subDays(29), $today, true, 'Last 30 days'];
        }

        $rows = $this->service->getFilteredTransactions($userId, $scope + [
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
        ]);

        $key = fn ($date) => Carbon::parse($date)->format($daily ? 'Y-m-d' : 'Y-m');
        $grouped = $rows->groupBy(fn ($t) => $key($t->date));

        $buckets = [];
        for ($cursor = $from->copy(); $cursor->lte($to); $daily ? $cursor->addDay() : $cursor->addMonthNoOverflow()) {
            $k = $cursor->format($daily ? 'Y-m-d' : 'Y-m');
            $items = $grouped->get($k, collect());
            $buckets[] = [
                'label' => $daily ? $cursor->format('j M') : $cursor->format('M'),
                'full' => $daily ? $cursor->format('D, d M Y') : $cursor->format('F Y'),
                'sales' => (float) $items->where('type', 'sale')->sum('amount'),
                'expenses' => (float) $items->where('type', 'expense')->sum('amount'),
            ];
        }

        return ['title' => $title, 'daily' => $daily, 'buckets' => $buckets];
    }
}
