<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    protected $service;

    public function __construct(ProductService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        return view('stock.index', [
            'products' => $this->service->listAll(),
            'stockValue' => $this->service->totalStockValue(),
            'lowStock' => $this->service->lowStockProducts(),
        ]);
    }

    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'opening_quantity' => 'nullable|integer|min:0',
        ]);

        $openingQuantity = (int) ($validated['opening_quantity'] ?? 0);
        unset($validated['opening_quantity']);
        $validated['quantity'] = 0;

        $product = $this->service->createProduct($validated);

        if ($openingQuantity > 0) {
            $this->service->recordPurchase(
                $product->id,
                $openingQuantity,
                (float) $validated['cost_price'],
                now()->format('Y-m-d'),
                'Opening stock'
            );
        }

        return redirect()->route('stock.index')->with('success', 'Product added successfully');
    }

    public function updateProduct(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
        ]);

        $this->service->updateProduct((int) $id, $validated);

        return redirect()->route('stock.index')->with('success', 'Product updated successfully');
    }

    public function destroyProduct($id)
    {
        $this->service->deleteProduct((int) $id);

        return redirect()->route('stock.index')->with('success', 'Product deleted successfully');
    }

    public function purchase(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'date' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);

        $this->service->recordPurchase(
            (int) $id,
            (int) $validated['quantity'],
            (float) $validated['unit_cost'],
            $validated['date'],
            $validated['note'] ?? null
        );

        return redirect()->route('stock.index')->with('success', 'Stock added successfully');
    }

    public function adjust(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|not_in:0',
            'date' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);

        $this->service->recordAdjustment(
            (int) $id,
            (int) $validated['quantity'],
            $validated['date'],
            $validated['note'] ?? null
        );

        return redirect()->route('stock.index')->with('success', 'Stock adjusted successfully');
    }
}
