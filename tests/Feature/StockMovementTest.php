<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InternalMovement;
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
            'location' => 'Ruang penyimpanan',
            'condition' => 'perlu_perbaikan',
            'purchase_date' => '2026-12-17',
            'quantity' => 3,
            'notes' => 'Restock',
        ])->assertRedirect(route('stock.in.create'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'quantity' => 8,
            'location' => 'Ruang penyimpanan',
            'condition' => 'perlu_perbaikan',
            'purchase_date' => '2026-12-17 00:00:00',
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'inventory_item_id' => $item->id,
            'direction' => 'in',
            'quantity' => 3,
            'notes' => 'Restock',
            'item_category' => 'Elektronik',
            'item_location' => 'Ruang penyimpanan',
        ]);

        $this->get(route('stock.in.create'))
            ->assertOk()
            ->assertSee('Riwayat barang masuk')
            ->assertSee('Restock');
    }

    public function test_stock_in_form_defaults_purchase_date_to_today_for_existing_items(): void
    {
        $this->travelTo('2026-12-17 10:30:00');
        $this->createItem(quantity: 1);

        $this->get(route('stock.in.create'))
            ->assertOk()
            ->assertSee('name="location"', false)
            ->assertSee('name="condition"', false)
            ->assertSee('name="purchase_date" type="date" value="2026-12-17"', false);
    }

    public function test_stock_in_limit_failure_does_not_update_existing_item_details(): void
    {
        $item = $this->createItem(quantity: 999999);

        $this->from(route('stock.in.create'))
            ->post(route('stock.in.store'), [
                'item_mode' => 'existing',
                'inventory_item_id' => $item->id,
                'location' => 'Ruang penyimpanan',
                'condition' => 'perlu_perbaikan',
                'purchase_date' => '2026-12-17',
                'quantity' => 1,
            ])
            ->assertRedirect(route('stock.in.create'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'quantity' => 999999,
            'location' => 'Ruang kerja',
            'condition' => 'baik',
            'purchase_date' => null,
        ]);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_incoming_and_outgoing_history_filters_apply_direction_and_date(): void
    {
        $monitor = $this->createItem(quantity: 5);
        $keyboard = InventoryItem::create([
            'code' => 'INV-002',
            'name' => 'Keyboard',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 3,
            'condition' => 'baik',
        ]);
        $this->createMovement('in', $monitor, '2026-12-16 10:00:00');
        $this->createMovement('in', $keyboard, '2026-12-17 10:00:00');
        $this->createMovement('out', $monitor, '2026-12-17 11:00:00');

        $this->get(route('stock.in.create', [
            'search' => 'Keyboard',
            'date_from' => '2026-12-17',
        ]))
            ->assertOk()
            ->assertViewHas('history', fn ($history) => $history->total() === 1
                && $history->first()->direction === 'in');

        $this->get(route('stock.out.create', [
            'search' => 'Monitor',
            'date_from' => '2026-12-17',
        ]))
            ->assertOk()
            ->assertViewHas('history', fn ($history) => $history->total() === 1
                && $history->first()->direction === 'out');
    }

    public function test_new_stock_item_rejects_duplicate_code_with_a_specific_message(): void
    {
        $item = $this->createItem(quantity: 5);

        $this->followingRedirects()
            ->from(route('stock.in.create'))
            ->post(route('stock.in.store'), [
                'item_mode' => 'new',
                'code' => ' inv-001 ',
                'name' => 'Laptop',
                'category' => 'Elektronik',
                'location' => 'Ruang kerja',
                'condition' => 'baik',
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertSee('Kode barang ini sudah ada. Harap ganti kode barang.')
            ->assertSee('data-code-duplicate-message="Kode barang ini sudah ada. Harap ganti kode barang."', false)
            ->assertSee('data-code-refresh', false);

        $this->assertDatabaseCount('inventory_items', 1);
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'quantity' => 5]);
    }

    public function test_code_suggestion_skips_existing_item_codes(): void
    {
        InventoryItem::create([
            'code' => 'INV-002',
            'name' => 'Monitor',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 1,
            'condition' => 'baik',
        ]);
        InventoryItem::create([
            'code' => 'INV-003',
            'name' => 'Keyboard',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 1,
            'condition' => 'baik',
        ]);

        $this->get(route('stock.in.suggest-code', ['current' => 'INV-004']))
            ->assertOk()
            ->assertExactJson(['code' => 'INV-005']);

        $this->assertDatabaseMissing('inventory_items', ['code' => 'INV-005']);
    }

    public function test_code_suggestion_is_restricted_to_administrators(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('stock.in.suggest-code'))
            ->assertForbidden();
    }

    public function test_stock_out_form_explains_when_there_is_no_available_stock(): void
    {
        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee('Tidak ada stok yang tersedia untuk dikeluarkan')
            ->assertSee(route('stock.in.create'));
    }

    public function test_stock_out_form_prefills_an_editable_invoice_and_current_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(10, 30));
        $this->createItem(quantity: 1);

        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee('name="invoice_number"', false)
            ->assertSee('value="OUT-20261216-', false)
            ->assertSee('type="datetime-local"', false)
            ->assertSee('value="2026-12-16T10:30"', false)
            ->assertSee('name="destination"', false);
    }

    public function test_stock_out_reduces_quantity_and_rejects_more_than_available(): void
    {
        $item = $this->createItem(quantity: 4);

        $this->post(route('stock.out.store'), [
            'inventory_item_id' => $item->id,
            'quantity' => 3,
            'invoice_number' => 'OUT-20261216-TEST0001',
            'destination' => 'Ruang rapat',
            'transaction_date' => '2026-12-16T10:30',
        ])->assertRedirect(route('stock.out.create'));

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'quantity' => 1]);
        $this->assertDatabaseHas('stock_transactions', [
            'inventory_item_id' => $item->id,
            'direction' => 'out',
            'quantity' => 3,
            'invoice_number' => 'OUT-20261216-TEST0001',
            'destination' => 'Ruang rapat',
            'transaction_date' => '2026-12-16 10:30:00',
        ]);
        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee('Riwayat barang keluar');
        $this->get(route('stock.out.create'))
            ->assertSee('OUT-20261216-TEST0001')
            ->assertSee('Ruang rapat');

        $this->from(route('stock.out.create'))
            ->post(route('stock.out.store'), [
                'inventory_item_id' => $item->id,
                'quantity' => 2,
                'invoice_number' => 'OUT-20261216-TEST0002',
                'destination' => 'Ruang rapat',
                'transaction_date' => '2026-12-16T10:30',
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
            'invoice_number' => 'OUT-20261216-TEST0003',
            'destination' => 'Ruang administrasi',
            'transaction_date' => '2026-12-16T10:30',
        ])->assertRedirect(route('stock.out.create'));

        $transaction = StockTransaction::firstOrFail();
        $incomingTransaction = StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => $this->administrator->id,
            'direction' => 'in',
            'quantity' => 1,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'item_category' => $item->category,
            'item_location' => $item->location,
            'notes' => 'Barang masuk lama',
        ]);
        $this->delete(route('inventory.destroy', $item));

        $this->assertDatabaseHas('stock_transactions', [
            'id' => $transaction->id,
            'inventory_item_id' => null,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'notes' => 'Dipinjam',
            'invoice_number' => 'OUT-20261216-TEST0003',
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'id' => $incomingTransaction->id,
            'inventory_item_id' => null,
            'item_code' => $item->code,
            'direction' => 'in',
        ]);

        $this->get(route('stock.out.create'))
            ->assertOk()
            ->assertSee($item->code)
            ->assertSee($item->name)
            ->assertSee('Barang telah dihapus. Kode barang: INV-001')
            ->assertSee('Barang keluar');

        $this->get(route('stock.in.create'))
            ->assertOk()
            ->assertSee('Barang telah dihapus. Kode barang: INV-001');

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Barang telah dihapus. Kode barang: INV-001');
    }

    public function test_stock_out_rejects_a_duplicate_invoice_without_changing_stock(): void
    {
        $item = $this->createItem(quantity: 2);
        $payload = [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'invoice_number' => 'OUT-DUPLICATE-001',
            'destination' => 'Ruang rapat',
            'transaction_date' => '2026-12-16T10:30',
        ];

        $this->post(route('stock.out.store'), $payload)
            ->assertRedirect(route('stock.out.create'));

        $this->from(route('stock.out.create'))
            ->post(route('stock.out.store'), $payload)
            ->assertRedirect(route('stock.out.create'))
            ->assertSessionHasErrors('invoice_number');

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'quantity' => 1]);
        $this->assertDatabaseCount('stock_transactions', 1);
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

    public function test_inventory_list_paginates_all_items_without_requiring_filters(): void
    {
        for ($index = 1; $index <= 11; $index++) {
            InventoryItem::create([
                'code' => sprintf('INV-%03d', $index),
                'name' => 'Barang '.$index,
                'category' => 'Elektronik',
                'location' => 'Ruang kerja',
                'quantity' => 1,
                'condition' => 'baik',
            ]);
        }

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('No.')
            ->assertSee('data-bulk-select-all', false)
            ->assertSee('data-bulk-delete-button', false)
            ->assertSee('<td>10</td>', false)
            ->assertViewHas('items', fn ($items) => $items->count() === 10 && $items->hasMorePages());

        $this->get(route('inventory.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<td>11</td>', false)
            ->assertViewHas('items', fn ($items) => $items->count() === 1
                && $items->first()->name === 'Barang 11');
    }

    public function test_bulk_delete_removes_selected_items_and_keeps_transaction_histories(): void
    {
        $firstItem = $this->createItem(quantity: 3);
        $secondItem = InventoryItem::create([
            'code' => 'INV-002',
            'name' => 'Keyboard',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 2,
            'condition' => 'baik',
        ]);
        $remainingItem = InventoryItem::create([
            'code' => 'INV-003',
            'name' => 'Meja',
            'category' => 'Furnitur',
            'location' => 'Ruang rapat',
            'quantity' => 1,
            'condition' => 'baik',
        ]);
        $stockTransaction = StockTransaction::create([
            'inventory_item_id' => $firstItem->id,
            'user_id' => $this->administrator->id,
            'direction' => 'in',
            'quantity' => 3,
            'item_code' => $firstItem->code,
            'item_name' => $firstItem->name,
            'item_category' => $firstItem->category,
            'item_location' => $firstItem->location,
        ]);
        $internalMovement = InternalMovement::create([
            'inventory_item_id' => $secondItem->id,
            'user_id' => $this->administrator->id,
            'item_code' => $secondItem->code,
            'item_name' => $secondItem->name,
            'from_location' => 'Ruang kerja',
            'to_location' => 'Ruang rapat',
            'quantity_snapshot' => $secondItem->quantity,
        ]);

        $this->delete(route('inventory.bulk-destroy'), [
            'item_ids' => [$firstItem->id, $secondItem->id],
        ])->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success', 'Berhasil menghapus 2 barang inventaris.');

        $this->assertDatabaseMissing('inventory_items', ['id' => $firstItem->id]);
        $this->assertDatabaseMissing('inventory_items', ['id' => $secondItem->id]);
        $this->assertModelExists($remainingItem);
        $this->assertDatabaseHas('stock_transactions', [
            'id' => $stockTransaction->id,
            'inventory_item_id' => null,
            'item_code' => $firstItem->code,
            'item_name' => $firstItem->name,
        ]);
        $this->assertDatabaseHas('internal_movements', [
            'id' => $internalMovement->id,
            'inventory_item_id' => null,
            'item_code' => $secondItem->code,
            'item_name' => $secondItem->name,
            'from_location' => 'Ruang kerja',
            'to_location' => 'Ruang rapat',
            'quantity_snapshot' => 2,
        ]);
    }

    public function test_bulk_delete_requires_at_least_one_selected_item(): void
    {
        $item = $this->createItem(quantity: 3);

        $this->from(route('inventory.index'))
            ->delete(route('inventory.bulk-destroy'), ['item_ids' => []])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHasErrors('item_ids');

        $this->assertModelExists($item);
    }

    public function test_bulk_delete_rejects_item_ids_that_do_not_exist(): void
    {
        $item = $this->createItem(quantity: 3);

        $this->from(route('inventory.index'))
            ->delete(route('inventory.bulk-destroy'), ['item_ids' => [999999]])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHasErrors('item_ids');

        $this->assertModelExists($item);
    }

    public function test_bulk_delete_limits_selections_to_one_page(): void
    {
        $itemIds = [];

        for ($index = 1; $index <= 11; $index++) {
            $itemIds[] = InventoryItem::create([
                'code' => sprintf('INV-%03d', $index),
                'name' => 'Barang '.$index,
                'category' => 'Elektronik',
                'location' => 'Ruang kerja',
                'quantity' => 1,
                'condition' => 'baik',
            ])->id;
        }

        $this->from(route('inventory.index'))
            ->delete(route('inventory.bulk-destroy'), ['item_ids' => $itemIds])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('inventory_items', 11);
    }

    public function test_bulk_delete_is_restricted_to_administrators(): void
    {
        $item = $this->createItem(quantity: 3);
        $this->actingAs(User::factory()->create(['is_admin' => false]));

        $this->delete(route('inventory.bulk-destroy'), ['item_ids' => [$item->id]])
            ->assertForbidden();

        $this->assertModelExists($item);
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

    private function createMovement(string $direction, InventoryItem $item, string $transactionDate): StockTransaction
    {
        return StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => $this->administrator->id,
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
