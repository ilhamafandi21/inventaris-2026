<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $inventoryStatistics = InventoryItem::query()
            ->selectRaw(
                'COUNT(*) as item_count, COALESCE(SUM(quantity), 0) as unit_count, '
                .'SUM(CASE WHEN quantity <= ? THEN 1 ELSE 0 END) as low_stock_count',
                [3],
            )
            ->first();

        return view('dashboard', [
            'itemCount' => (int) $inventoryStatistics->item_count,
            'unitCount' => (int) $inventoryStatistics->unit_count,
            'lowStockCount' => (int) $inventoryStatistics->low_stock_count,
            'categoryCount' => Category::count(),
            'latestItems' => InventoryItem::query()
                ->latest('updated_at')
                ->limit(5)
                ->get(['id', 'code', 'name', 'category', 'location', 'quantity', 'condition']),
        ]);
    }
}
