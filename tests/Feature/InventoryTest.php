<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        InventoryItem::create([
            'code' => 'INV-003',
            'name' => 'Keyboard mekanis',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'quantity' => 3,
            'condition' => 'baik',
        ]);
        InventoryItem::create([
            'code' => 'INV-004',
            'name' => 'Meja rapat',
            'category' => 'Furnitur',
            'location' => 'Ruang rapat',
            'quantity' => 1,
            'condition' => 'baik',
        ]);

        $this->get(route('inventory.index', ['search' => 'keyboard']))
            ->assertOk()
            ->assertSee('Keyboard mekanis')
            ->assertDontSee('Meja rapat');

        $this->get(route('inventory.create'))->assertOk()->assertSee('Tambah barang');
        $this->get(route('inventory.edit', 1))->assertOk()->assertSee('Keyboard mekanis');
    }

    public function test_inventory_item_can_be_created_with_normalized_unique_code(): void
    {
        $this->post('/inventaris', [
            'code' => ' inv-101 ',
            'name' => 'Kursi kerja',
            'category' => 'Furnitur',
            'location' => 'Ruang rapat',
            'quantity' => 4,
            'condition' => 'baik',
        ])->assertRedirect(route('inventory.index'));

        $this->assertDatabaseHas('inventory_items', [
            'code' => 'INV-101',
            'name' => 'Kursi kerja',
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

        $this->from('/inventaris/create')
            ->post('/inventaris', [
                'code' => 'inv-001',
                'name' => 'Laptop cadangan',
                'category' => 'Elektronik',
                'location' => 'Ruang kerja',
                'quantity' => 1,
                'condition' => 'baik',
            ])
            ->assertRedirect('/inventaris/create')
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
            'quantity' => 3,
            'condition' => 'perlu_perbaikan',
        ]);

        $this->delete("/inventaris/{$item->id}")
            ->assertRedirect(route('inventory.index'));

        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }
}
