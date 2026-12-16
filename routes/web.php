<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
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
