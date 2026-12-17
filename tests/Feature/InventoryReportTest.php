<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class InventoryReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Category::create(['name' => 'Elektronik']);
        Category::create(['name' => 'Furnitur']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_inventory_and_report_show_all_items_and_can_clear_filters(): void
    {
        $this->createItem('INV-001', 'Monitor', 'Elektronik', 'Ruang kerja');
        $this->createItem('INV-002', 'Meja rapat', 'Furnitur', 'Ruang rapat');

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Monitor')
            ->assertSee('Meja rapat')
            ->assertViewHas('items', fn ($items) => $items->count() === 2);

        $this->get(route('inventory.index', ['category' => 'Elektronik']))
            ->assertOk()
            ->assertSee('Monitor')
            ->assertDontSee('Meja rapat')
            ->assertSee('Hapus pemfilteran')
            ->assertSee(route('inventory.index'));

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Monitor')
            ->assertSee('Meja rapat')
            ->assertViewHas('items', fn ($items) => $items->total() === 2);
    }

    public function test_pdf_and_excel_exports_contain_filtered_inventory(): void
    {
        $this->createItem('INV-001', 'Monitor kantor', 'Elektronik', 'Ruang kerja');
        $this->createItem('INV-002', 'Meja rapat', 'Furnitur', 'Ruang rapat');
        $filters = [
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'condition' => 'baik',
        ];

        $this->get(route('reports.index', $filters))
            ->assertOk()
            ->assertSee('Monitor kantor')
            ->assertDontSee('Meja rapat')
            ->assertViewHas('items', fn ($items) => $items->total() === 1);

        $pdfResponse = $this->get(route('reports.pdf', $filters));
        $pdfResponse->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $excelResponse = $this->get(route('reports.excel', $filters));
        $excelResponse->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $excelContents = $excelResponse->streamedContent();
        $this->assertStringStartsWith("PK\x03\x04", $excelContents);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'inventory-report-');
        if ($temporaryFile === false) {
            $this->fail('Unable to create a temporary Excel file for verification.');
        }

        try {
            file_put_contents($temporaryFile, $excelContents);
            $spreadsheet = IOFactory::load($temporaryFile);

            $this->assertSame('Monitor kantor', $spreadsheet->getActiveSheet()->getCell('B5')->getValue());
            $this->assertSame(null, $spreadsheet->getActiveSheet()->getCell('B6')->getValue());

            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_movement_report_filters_transactions_by_type_search_and_date(): void
    {
        $monitor = $this->createItem('INV-001', 'Monitor', 'Elektronik', 'Ruang kerja');
        $desk = $this->createItem('INV-002', 'Meja rapat', 'Furnitur', 'Ruang rapat');
        $this->createMovement('in', $monitor, '2026-12-17 09:00:00');
        $this->createMovement('out', $desk, '2026-12-17 10:00:00');
        $this->createMovement('out', $monitor, '2026-12-16 10:00:00');

        $this->get(route('reports.index', [
            'movement_direction' => 'out',
            'movement_search' => 'Monitor',
            'movement_date_from' => '2026-12-17',
        ]))
            ->assertOk()
            ->assertSee('Laporan mutasi barang')
            ->assertViewHas('movements', fn ($movements) => $movements->total() === 0);

        $this->get(route('reports.index', [
            'movement_direction' => 'in',
            'movement_search' => 'Monitor',
            'movement_date_from' => '2026-12-17',
        ]))
            ->assertOk()
            ->assertViewHas('movements', fn ($movements) => $movements->total() === 1
                && $movements->first()->direction === 'in');
    }

    public function test_stock_movement_pdf_and_excel_exports_use_selected_filters(): void
    {
        $monitor = $this->createItem('INV-001', 'Monitor kantor', 'Elektronik', 'Ruang kerja');
        $desk = $this->createItem('INV-002', 'Meja rapat', 'Furnitur', 'Ruang rapat');
        $this->createMovement('in', $monitor, '2026-12-17 09:00:00');
        $this->createMovement('out', $monitor, '2026-12-17 10:00:00');
        $this->createMovement('out', $desk, '2026-12-17 11:00:00');
        $monitor->delete();

        $pdfResponse = $this->get(route('stock.movements.pdf', [
            'direction' => 'in',
            'search' => 'Monitor',
        ]));
        $pdfResponse->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $excelResponse = $this->get(route('stock.movements.excel', [
            'direction' => 'out',
            'search' => 'Monitor',
        ]));
        $excelResponse->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $excelContents = $excelResponse->streamedContent();

        $temporaryFile = tempnam(sys_get_temp_dir(), 'stock-movement-report-');
        if ($temporaryFile === false) {
            $this->fail('Unable to create a temporary Excel file for verification.');
        }

        try {
            file_put_contents($temporaryFile, $excelContents);
            $spreadsheet = IOFactory::load($temporaryFile);

            $this->assertSame('Monitor kantor', $spreadsheet->getActiveSheet()->getCell('D5')->getValue());
            $this->assertSame('Barang telah dihapus. Kode barang: INV-001', $spreadsheet->getActiveSheet()->getCell('E5')->getValue());
            $this->assertSame(null, $spreadsheet->getActiveSheet()->getCell('D6')->getValue());

            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_report_exports_require_an_authenticated_administrator(): void
    {
        auth()->logout();

        $this->get(route('reports.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.excel'))->assertRedirect(route('login'));
        $this->get(route('stock.movements.pdf', ['direction' => 'in']))->assertRedirect(route('login'));
        $this->get(route('stock.movements.excel', ['direction' => 'out']))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->get(route('reports.pdf'))->assertForbidden();
        $this->get(route('reports.excel'))->assertForbidden();
        $this->get(route('stock.movements.pdf', ['direction' => 'in']))->assertForbidden();
        $this->get(route('stock.movements.excel', ['direction' => 'out']))->assertForbidden();
    }

    public function test_database_seeder_creates_twenty_idempotent_sample_items(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('inventory_items', 20);
        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertViewHas('items', fn ($items) => $items->count() === 10 && $items->hasMorePages());
        $this->get(route('inventory.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('items', fn ($items) => $items->count() === 10 && ! $items->hasMorePages());

        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('inventory_items', 20);
    }

    private function createItem(string $code, string $name, string $category, string $location): InventoryItem
    {
        return InventoryItem::create([
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'location' => $location,
            'quantity' => 4,
            'condition' => 'baik',
        ]);
    }

    private function createMovement(string $direction, InventoryItem $item, string $transactionDate): StockTransaction
    {
        return StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => auth()->id(),
            'direction' => $direction,
            'quantity' => 1,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'item_category' => $item->category,
            'item_location' => $item->location,
            'transaction_date' => $transactionDate,
            'invoice_number' => $direction === 'out' ? 'OUT-'.$item->code : null,
            'destination' => $direction === 'out' ? 'Ruang rapat' : null,
        ]);
    }
}
