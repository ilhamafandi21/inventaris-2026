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
            ['code' => 'INV-006', 'name' => 'Keyboard Logitech K120', 'category' => 'Elektronik', 'location' => 'Ruang Administrasi', 'quantity' => 10, 'condition' => 'baik', 'purchase_date' => '2025-03-08'],
            ['code' => 'INV-007', 'name' => 'Mouse Logitech M185', 'category' => 'Elektronik', 'location' => 'Ruang Administrasi', 'quantity' => 10, 'condition' => 'baik', 'purchase_date' => '2025-03-08'],
            ['code' => 'INV-008', 'name' => 'Meja kerja', 'category' => 'Furnitur', 'location' => 'Ruang Administrasi', 'quantity' => 8, 'condition' => 'baik', 'purchase_date' => '2024-09-17'],
            ['code' => 'INV-009', 'name' => 'Lemari arsip besi', 'category' => 'Furnitur', 'location' => 'Ruang Keuangan', 'quantity' => 3, 'condition' => 'baik', 'purchase_date' => '2024-04-22'],
            ['code' => 'INV-010', 'name' => 'Papan tulis kaca', 'category' => 'Furnitur', 'location' => 'Ruang Rapat', 'quantity' => 2, 'condition' => 'baik', 'purchase_date' => '2024-07-14'],
            ['code' => 'INV-011', 'name' => 'Telepon IP Yealink', 'category' => 'Elektronik', 'location' => 'Resepsionis', 'quantity' => 4, 'condition' => 'baik', 'purchase_date' => '2024-12-02'],
            ['code' => 'INV-012', 'name' => 'Scanner dokumen Canon', 'category' => 'Elektronik', 'location' => 'Ruang Administrasi', 'quantity' => 2, 'condition' => 'baik', 'purchase_date' => '2023-10-19'],
            ['code' => 'INV-013', 'name' => 'UPS APC 1200VA', 'category' => 'Elektronik', 'location' => 'Ruang Server', 'quantity' => 2, 'condition' => 'perlu_perbaikan', 'purchase_date' => '2023-05-11'],
            ['code' => 'INV-014', 'name' => 'Stapler besar', 'category' => 'ATK', 'location' => 'Ruang Administrasi', 'quantity' => 6, 'condition' => 'baik', 'purchase_date' => '2025-01-20'],
            ['code' => 'INV-015', 'name' => 'Kertas A4 80gsm', 'category' => 'ATK', 'location' => 'Gudang', 'quantity' => 25, 'condition' => 'baik', 'purchase_date' => '2025-04-03'],
            ['code' => 'INV-016', 'name' => 'Map folder gantung', 'category' => 'ATK', 'location' => 'Ruang Keuangan', 'quantity' => 30, 'condition' => 'baik', 'purchase_date' => '2025-02-13'],
            ['code' => 'INV-017', 'name' => 'Pendingin ruangan 1 PK', 'category' => 'Peralatan', 'location' => 'Ruang Rapat', 'quantity' => 1, 'condition' => 'baik', 'purchase_date' => '2022-08-29'],
            ['code' => 'INV-018', 'name' => 'Dispenser galon bawah', 'category' => 'Peralatan', 'location' => 'Pantry', 'quantity' => 1, 'condition' => 'baik', 'purchase_date' => '2023-02-16'],
            ['code' => 'INV-019', 'name' => 'Kamera pengawas CCTV', 'category' => 'Elektronik', 'location' => 'Ruang Server', 'quantity' => 6, 'condition' => 'baik', 'purchase_date' => '2024-01-09'],
            ['code' => 'INV-020', 'name' => 'Router MikroTik', 'category' => 'Elektronik', 'location' => 'Ruang Server', 'quantity' => 2, 'condition' => 'rusak', 'purchase_date' => '2022-11-30'],
        ];

        foreach ($items as $item) {
            Category::firstOrCreate(['name' => $item['category']]);
            InventoryItem::firstOrCreate(['code' => $item['code']], $item);
        }
    }
}
