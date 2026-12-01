<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use App\Services\TransactionService;
use App\Services\UdhariService;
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

        return view('dashboard', [
            'transactions' => $transactions,
            'products' => $this->products->listAll(true),
            'stats' => [
                'income' => $income,
                'expense' => $expense,
                'profit' => $cashProfit,
            ],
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
}