<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'itemCount' => InventoryItem::count(),
            'unitCount' => (int) InventoryItem::sum('quantity'),
            'lowStockCount' => InventoryItem::where('quantity', '<=', 3)->count(),
            'categoryCount' => InventoryItem::query()->distinct('category')->count('category'),
            'latestItems' => InventoryItem::latest()->limit(5)->get(),
        ]);
    }
}
