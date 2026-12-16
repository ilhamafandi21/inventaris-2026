<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        Category::create(['name' => 'Elektronik']);
        Category::create(['name' => 'Furnitur']);
        $this->administrator = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->administrator);
    }

    public function test_stock_in_increases_existing_item_quantity_and_records_history(): void
    {
        $item = $this->createItem(quantity: 5);

        $this->post(route('stock.in.store'), [
            'item_mode' => 'existing',
            'inventory_item_id' => $item->id,
            'quantity' => 3,
            'notes' => 'Restock',
        ])->assertRedirect(route('stock.in.create'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'quantity' => 8,
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'inventory_item_id' => $item->id,
            'direction' => 'in',
            'quantity' => 3,
            'notes' => 'Restock',
            'item_category' => 'Elektronik',
            'item_location' => 'Ruang kerja',
        ]);

        $this->get(route('stock.in.create'))
            ->assertOk()
            ->assertSee('Riwayat barang masuk')
            ->assertSee('Restock');
    }

    public function test_stock_out_form_explains_when_there_is_no_available_stock(): void
    {
        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee('Tidak ada stok yang tersedia untuk dikeluarkan')
            ->assertSee(route('stock.in.create'));
    }

    public function test_stock_out_reduces_quantity_and_rejects_more_than_available(): void
    {
        $item = $this->createItem(quantity: 4);

        $this->post(route('stock.out.store'), [
            'inventory_item_id' => $item->id,
            'quantity' => 3,
        ])->assertRedirect(route('stock.out.create'));

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'quantity' => 1]);
        $this->assertDatabaseHas('stock_transactions', [
            'inventory_item_id' => $item->id,
            'direction' => 'out',
            'quantity' => 3,
        ]);
        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee('Riwayat barang keluar');

        $this->from(route('stock.out.create'))
            ->post(route('stock.out.store'), [
                'inventory_item_id' => $item->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('stock.out.create'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'quantity' => 1]);
        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_stock_history_keeps_a_snapshot_when_an_item_is_deleted(): void
    {
        $item = $this->createItem(quantity: 2);

        $this->post(route('stock.out.store'), [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'notes' => 'Dipinjam',
        ])->assertRedirect(route('stock.out.create'));

        $transaction = StockTransaction::firstOrFail();
        $this->delete(route('inventory.destroy', $item));

        $this->assertDatabaseHas('stock_transactions', [
            'id' => $transaction->id,
            'inventory_item_id' => null,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'notes' => 'Dipinjam',
        ]);

        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee($item->code)
            ->assertSee($item->name)
            ->assertSee('Barang keluar');
    }

    public function test_inventory_list_shows_all_items_and_filters_by_item_details(): void
    {
        $target = $this->createItem(quantity: 5);
        $other = InventoryItem::create([
            'code' => 'INV-002',
            'name' => 'Meja',
            'category' => 'Furnitur',
            'location' => 'Ruang rapat',
            'quantity' => 2,
            'condition' => 'baik',
        ]);

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Monitor')
            ->assertSee('Meja')
            ->assertViewHas('items', fn ($items) => $items->count() === 2);

        $this->get(route('inventory.index', [
            'search' => 'MONITOR',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'condition' => 'baik',
        ]))
            ->assertOk()
            ->assertSee('Monitor')
            ->assertDontSee('Meja')
            ->assertViewHas('items', fn ($items) => $items->count() === 1
                && $items->first()->name === 'Monitor');
    }

    private function createItem(int $quantity): InventoryItem
    {
        return InventoryItem::create([
            'code' => 'INV-001',
            'name' => 'Monitor',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => $quantity,
            'condition' => 'baik',
        ]);
    }
}
