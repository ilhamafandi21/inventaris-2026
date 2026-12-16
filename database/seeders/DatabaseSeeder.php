<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\InventoryItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'INV-001', 'name' => 'Laptop Lenovo ThinkPad', 'category' => 'Elektronik', 'location' => 'Ruang Administrasi', 'quantity' => 8, 'condition' => 'baik', 'purchase_date' => '2025-01-15'],
            ['code' => 'INV-002', 'name' => 'Monitor Dell 24 inci', 'category' => 'Elektronik', 'location' => 'Ruang Administrasi', 'quantity' => 6, 'condition' => 'baik', 'purchase_date' => '2025-02-10'],
            ['code' => 'INV-003', 'name' => 'Kursi kerja ergonomis', 'category' => 'Furnitur', 'location' => 'Ruang Rapat', 'quantity' => 12, 'condition' => 'baik', 'purchase_date' => '2024-11-20'],
            ['code' => 'INV-004', 'name' => 'Printer laser Brother', 'category' => 'Elektronik', 'location' => 'Ruang Keuangan', 'quantity' => 2, 'condition' => 'perlu_perbaikan', 'purchase_date' => '2023-08-05'],
            ['code' => 'INV-005', 'name' => 'Proyektor Epson', 'category' => 'Elektronik', 'location' => 'Ruang Rapat', 'quantity' => 1, 'condition' => 'baik', 'purchase_date' => '2024-06-12'],
        ];

        foreach ($items as $item) {
            Category::firstOrCreate(['name' => $item['category']]);
            InventoryItem::firstOrCreate(['code' => $item['code']], $item);
        }
    }
}
