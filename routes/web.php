<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirstRunController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', FirstRunController::class)->name('home');
Route::get('/setup', [SetupController::class, 'create'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:5,1')->name('setup.store');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

Route::middleware(['auth', 'administrator'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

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
