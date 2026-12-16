<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use App\Services\SpreadsheetReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockController extends Controller
{
    protected $service;
    protected $reports;

    public function __construct(ProductService $service, SpreadsheetReportService $reports)
    {
        $this->service = $service;
        $this->reports = $reports;
    }

    public function export()
    {
        $spreadsheet = new Spreadsheet();
        $this->reports->writeStockSheet($spreadsheet, $this->service->listAll(), asNewSheet: false);

        $writer = new Xlsx($spreadsheet);
        $filename = 'dukaniq-stock-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        ]);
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
            'cost_price' => 'required|numeric|min:0|max:9999999999',
            'sell_price' => 'required|numeric|min:0|max:9999999999',
            'low_stock_threshold' => 'required|integer|min:0|max:1000000',
            'opening_quantity' => 'nullable|integer|min:0|max:1000000',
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
            'cost_price' => 'required|numeric|min:0|max:9999999999',
            'sell_price' => 'required|numeric|min:0|max:9999999999',
            'low_stock_threshold' => 'required|integer|min:0|max:1000000',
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
            'quantity' => 'required|integer|min:1|max:1000000',
            'unit_cost' => 'required|numeric|min:0|max:9999999999',
            'date' => 'required|date|after:1999-12-31|before:2100-01-01',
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
            'quantity' => 'required|integer|not_in:0|between:-1000000,1000000',
            'date' => 'required|date|after:1999-12-31|before:2100-01-01',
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
