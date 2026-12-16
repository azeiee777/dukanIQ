<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UdhariController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'time' => now()->toDateTimeString(),
    ]);
})->name('health');

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
});

Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('clean.period')->name('dashboard');

    // Stock (V2 module)
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::post('/stock/products', [StockController::class, 'storeProduct'])->name('stock.products.store');
    Route::put('/stock/products/{id}', [StockController::class, 'updateProduct'])->name('stock.products.update');
    Route::delete('/stock/products/{id}', [StockController::class, 'destroyProduct'])->name('stock.products.destroy');
    Route::post('/stock/products/{id}/purchase', [StockController::class, 'purchase'])->name('stock.products.purchase');
    Route::post('/stock/products/{id}/adjust', [StockController::class, 'adjust'])->name('stock.products.adjust');
    Route::get('/stock/export', [StockController::class, 'export'])->middleware('throttle:exports')->name('stock.export');

    // Udhari (V2 module)
    Route::get('/udhari', [UdhariController::class, 'index'])->name('udhari.index');
    Route::post('/udhari/parties', [UdhariController::class, 'storeParty'])->name('udhari.parties.store');
    Route::get('/udhari/parties/{id}', [UdhariController::class, 'showParty'])->name('udhari.parties.show');
    Route::put('/udhari/parties/{id}', [UdhariController::class, 'updateParty'])->name('udhari.parties.update');
    Route::delete('/udhari/parties/{id}', [UdhariController::class, 'destroyParty'])->name('udhari.parties.destroy');
    Route::post('/udhari/parties/{id}/entries', [UdhariController::class, 'storeEntry'])->name('udhari.entries.store');
    Route::delete('/udhari/entries/{id}', [UdhariController::class, 'destroyEntry'])->name('udhari.entries.destroy');
    Route::get('/udhari/export', [UdhariController::class, 'export'])->middleware('throttle:exports')->name('udhari.export');

    // Reports (V2 module)
    Route::get('/reports', [ReportsController::class, 'index'])->middleware('clean.period')->name('reports.index');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:sensitive')->name('profile.destroy');

    // Transactions
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');

    // Export (Must be defined BEFORE the {id} route if utilizing similar paths, or use a distinct path)
    Route::get('/transactions/export', [TransactionController::class, 'export'])->middleware(['clean.period', 'throttle:exports'])->name('transactions.export');

    // Delete
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
});

require __DIR__ . '/auth.php';
