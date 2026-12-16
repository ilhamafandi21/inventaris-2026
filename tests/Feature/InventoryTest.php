<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Category::firstOrCreate(['name' => 'Elektronik']);
        Category::firstOrCreate(['name' => 'Furnitur']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_dashboard_shows_inventory_summary(): void
    {
        InventoryItem::create([
            'code' => 'INV-001',
            'name' => 'Laptop',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 2,
            'condition' => 'baik',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan inventaris')
            ->assertSee('Laptop');
    }

    public function test_inventory_list_and_form_pages_render_with_search_results(): void
    {
        $keyboard = InventoryItem::create([
            'code' => 'INV-003',
            'name' => 'Keyboard mekanis',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 3,
            'condition' => 'baik',
        ]);
        $desk = InventoryItem::create([
            'code' => 'INV-004',
            'name' => 'Meja rapat',
            'category' => 'Furnitur',
            'location' => 'Ruang rapat',
            'quantity' => 1,
            'condition' => 'baik',
        ]);
        $this->recordStockIn($keyboard);
        $this->recordStockOut($desk);

        $this->get(route('inventory.index', ['search' => 'keyboard']))
            ->assertOk()
            ->assertSee('Keyboard mekanis')
            ->assertDontSee('Meja rapat');

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Barang masuk')
            ->assertSee('Barang keluar')
            ->assertDontSee('Tambah barang');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Barang masuk')
            ->assertSee('Barang keluar')
            ->assertDontSee('Tambah barang');
        $this->get(route('stock.in.create'))
            ->assertOk()
            ->assertSee('Barang masuk')
            ->assertDontSee('Tambah barang');
        $this->assertFalse(Route::has('inventory.create'));
        $this->assertFalse(Route::has('inventory.store'));
        $this->get(route('inventory.edit', 1))->assertOk()->assertSee('Keyboard mekanis');
    }

    public function test_new_item_can_be_registered_through_stock_in_with_normalized_unique_code(): void
    {
        $this->post(route('stock.in.store'), [
            'item_mode' => 'new',
            'code' => ' inv-101 ',
            'name' => 'Kursi kerja',
            'category' => 'Furnitur',
            'location' => 'Ruang rapat',
            'condition' => 'baik',
            'quantity' => 4,
        ])->assertRedirect(route('stock.in.create'));

        $this->assertDatabaseHas('inventory_items', [
            'code' => 'INV-101',
            'name' => 'Kursi kerja',
            'quantity' => 4,
        ]);
    }

    public function test_duplicate_code_is_rejected_without_creating_another_item(): void
    {
        $item = InventoryItem::create([
            'code' => 'INV-001',
            'name' => 'Laptop',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 1,
            'condition' => 'baik',
        ]);

        $this->from(route('stock.in.create'))
            ->post(route('stock.in.store'), [
                'item_mode' => 'new',
                'code' => 'inv-001',
                'name' => 'Laptop cadangan',
                'category' => 'Elektronik',
                'location' => 'Ruang kerja',
                'condition' => 'baik',
                'quantity' => 1,
            ])
            ->assertRedirect(route('stock.in.create'))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('inventory_items', 1);
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'name' => 'Laptop']);
    }

    public function test_inventory_item_can_be_updated_and_deleted(): void
    {
        $item = InventoryItem::create([
            'code' => 'INV-002',
            'name' => 'Monitor',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 2,
            'condition' => 'baik',
        ]);

        $this->put("/inventaris/{$item->id}", [
            'code' => 'INV-002',
            'name' => 'Monitor baru',
            'category' => 'Elektronik',
            'location' => 'Ruang rapat',
            'quantity' => 3,
            'condition' => 'perlu_perbaikan',
        ])->assertRedirect(route('inventory.index'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'name' => 'Monitor baru',
            'quantity' => 2,
            'condition' => 'perlu_perbaikan',
        ]);

        $this->delete("/inventaris/{$item->id}")
            ->assertRedirect(route('inventory.index'));

        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }

    private function recordStockIn(InventoryItem $item): void
    {
        StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => auth()->id(),
            'direction' => 'in',
            'quantity' => 3,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'item_category' => $item->category,
            'item_location' => $item->location,
        ]);
    }

    private function recordStockOut(InventoryItem $item): void
    {
        StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => auth()->id(),
            'direction' => 'out',
            'quantity' => 1,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'item_category' => $item->category,
            'item_location' => $item->location,
        ]);
    }
}
