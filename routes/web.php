<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirstRunController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SetupController;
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

    Route::resource('inventaris', InventoryItemController::class, [
        'parameters' => ['inventaris' => 'item'],
        'names' => [
            'index' => 'inventory.index',
            'create' => 'inventory.create',
            'store' => 'inventory.store',
            'edit' => 'inventory.edit',
            'update' => 'inventory.update',
            'destroy' => 'inventory.destroy',
        ],
    ])->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
});
