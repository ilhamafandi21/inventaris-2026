<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirstRunController;
use App\Http\Controllers\InternalMovementController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\StockTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', FirstRunController::class)->name('home');
Route::get('/setup', [SetupController::class, 'create'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:5,1')->name('setup.store');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::post('/language', [LanguageController::class, 'update'])->name('language.update');

Route::middleware(['auth', 'administrator'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/mutasi-internal', [InternalMovementController::class, 'index'])->name('internal-movements.index');
    Route::post('/mutasi-internal', [InternalMovementController::class, 'store'])->name('internal-movements.store');
    Route::get('/barang-masuk/kode-baru', [StockTransactionController::class, 'suggestCode'])->name('stock.in.suggest-code');
    Route::get('/barang-masuk', [StockTransactionController::class, 'createIncoming'])->name('stock.in.create');
    Route::post('/barang-masuk', [StockTransactionController::class, 'storeIncoming'])->name('stock.in.store');
    Route::get('/barang-keluar', [StockTransactionController::class, 'createOutgoing'])->name('stock.out.create');
    Route::post('/barang-keluar', [StockTransactionController::class, 'storeOutgoing'])->name('stock.out.store');
    Route::get('/mutasi-stok/{direction}/pdf', [StockTransactionController::class, 'exportPdf'])
        ->where('direction', 'in|out|all')
        ->name('stock.movements.pdf');
    Route::get('/mutasi-stok/{direction}/excel', [StockTransactionController::class, 'exportExcel'])
        ->where('direction', 'in|out|all')
        ->name('stock.movements.excel');
    Route::get('/laporan', [InventoryReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/pdf', [InventoryReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/laporan/excel', [InventoryReportController::class, 'excel'])->name('reports.excel');

    Route::resource('kategori', CategoryController::class, [
        'parameters' => ['kategori' => 'category'],
        'names' => [
            'index' => 'categories.index',
            'create' => 'categories.create',
            'store' => 'categories.store',
            'edit' => 'categories.edit',
            'update' => 'categories.update',
            'destroy' => 'categories.destroy',
        ],
    ])->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::delete('/inventaris/hapus-terpilih', [InventoryItemController::class, 'bulkDestroy'])
        ->name('inventory.bulk-destroy');

    Route::resource('inventaris', InventoryItemController::class, [
        'parameters' => ['inventaris' => 'item'],
        'names' => [
            'index' => 'inventory.index',
            'edit' => 'inventory.edit',
            'update' => 'inventory.update',
            'destroy' => 'inventory.destroy',
        ],
    ])->only(['index', 'edit', 'update', 'destroy']);
});
