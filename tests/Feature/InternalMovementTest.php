<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InternalMovement;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalMovementTest extends TestCase
{
    use RefreshDatabase;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        Category::create(['name' => 'Elektronik']);
        $this->administrator = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->administrator);
    }

    public function test_internal_movement_changes_location_only_and_records_history(): void
    {
        $item = $this->createItem();
        $this->createItem('INV-002', 'Ruang rapat');
        StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => $this->administrator->id,
            'direction' => 'in',
            'quantity' => 7,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'item_category' => $item->category,
            'item_location' => $item->location,
        ]);

        $this->get(route('internal-movements.index'))
            ->assertOk()
            ->assertSee('Ruang kerja')
            ->assertSee('Ruang rapat')
            ->assertSee('name="new_location"', false);

        $this->post(route('internal-movements.store'), [
            'inventory_item_id' => $item->id,
            'to_location' => 'Ruang rapat',
            'notes' => 'Dipindahkan untuk rapat',
        ])->assertRedirect(route('internal-movements.index'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'location' => 'Ruang rapat',
            'quantity' => 7,
        ]);
        $this->assertDatabaseHas('internal_movements', [
            'inventory_item_id' => $item->id,
            'user_id' => $this->administrator->id,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'from_location' => 'Ruang kerja',
            'to_location' => 'Ruang rapat',
            'quantity_snapshot' => 7,
            'notes' => 'Dipindahkan untuk rapat',
        ]);
        $this->assertDatabaseCount('stock_transactions', 1);
        $this->assertDatabaseHas('stock_transactions', [
            'inventory_item_id' => $item->id,
            'item_location' => 'Ruang kerja',
        ]);

        $this->get(route('internal-movements.index'))
            ->assertOk()
            ->assertSee('Riwayat mutasi internal')
            ->assertSee('Ruang kerja')
            ->assertSee('Ruang rapat')
            ->assertSee('Dipindahkan untuk rapat');
    }

    public function test_internal_movement_can_add_a_new_location(): void
    {
        $item = $this->createItem();

        $this->post(route('internal-movements.store'), [
            'inventory_item_id' => $item->id,
            'new_location' => 'Gudang baru',
        ])->assertRedirect(route('internal-movements.index'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'location' => 'Gudang baru',
            'quantity' => 7,
        ]);
        $this->assertDatabaseHas('internal_movements', [
            'inventory_item_id' => $item->id,
            'from_location' => 'Ruang kerja',
            'to_location' => 'Gudang baru',
            'quantity_snapshot' => 7,
        ]);
    }

    public function test_internal_movement_rejects_the_current_location_without_changing_stock(): void
    {
        $item = $this->createItem();

        $this->from(route('internal-movements.index'))
            ->post(route('internal-movements.store'), [
                'inventory_item_id' => $item->id,
                'to_location' => 'Ruang kerja',
            ])
            ->assertRedirect(route('internal-movements.index'))
            ->assertSessionHasErrors('to_location');

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'location' => 'Ruang kerja',
            'quantity' => 7,
        ]);
        $this->assertDatabaseCount('internal_movements', 0);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_internal_movement_requires_exactly_one_destination_choice(): void
    {
        $item = $this->createItem();

        $this->from(route('internal-movements.index'))
            ->post(route('internal-movements.store'), [
                'inventory_item_id' => $item->id,
            ])
            ->assertRedirect(route('internal-movements.index'))
            ->assertSessionHasErrors('to_location');

        $this->from(route('internal-movements.index'))
            ->post(route('internal-movements.store'), [
                'inventory_item_id' => $item->id,
                'to_location' => 'Ruang kerja',
                'new_location' => 'Ruang baru',
            ])
            ->assertRedirect(route('internal-movements.index'))
            ->assertSessionHasErrors('to_location');

        $this->assertDatabaseCount('internal_movements', 0);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'location' => 'Ruang kerja',
            'quantity' => 7,
        ]);
    }

    public function test_internal_movement_routes_are_restricted_to_administrators(): void
    {
        auth()->logout();

        $this->get(route('internal-movements.index'))->assertRedirect(route('login'));
        $this->post(route('internal-movements.store'), [])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->get(route('internal-movements.index'))->assertForbidden();
    }

    public function test_internal_movement_history_keeps_location_snapshot_after_item_deletion(): void
    {
        $item = $this->createItem();

        $this->post(route('internal-movements.store'), [
            'inventory_item_id' => $item->id,
            'new_location' => 'Ruang rapat',
        ])->assertRedirect(route('internal-movements.index'));

        $movement = InternalMovement::firstOrFail();
        $this->delete(route('inventory.destroy', $item));

        $this->assertDatabaseHas('internal_movements', [
            'id' => $movement->id,
            'inventory_item_id' => null,
            'item_code' => $item->code,
            'from_location' => 'Ruang kerja',
            'to_location' => 'Ruang rapat',
            'quantity_snapshot' => 7,
        ]);
    }

    private function createItem(string $code = 'INV-001', string $location = 'Ruang kerja'): InventoryItem
    {
        return InventoryItem::create([
            'code' => $code,
            'name' => 'Monitor',
            'category' => 'Elektronik',
            'location' => $location,
            'quantity' => 7,
            'condition' => 'baik',
        ]);
    }
}
