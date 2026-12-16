<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_stock_in_form_uses_categories_and_prefills_an_editable_sequential_code(): void
    {
        $category = Category::create(['name' => 'Elektronik']);
        InventoryItem::create([
            'code' => 'INV-001',
            'name' => 'Monitor',
            'category' => $category->name,
            'location' => 'Ruang kerja',
            'quantity' => 1,
            'condition' => 'baik',
        ]);

        $this->get(route('stock.in.create'))
            ->assertOk()
            ->assertSee('value="INV-002"', false)
            ->assertSee('value="Elektronik"', false)
            ->assertSee('Elektronik</option>', false)
            ->assertSee('<select id="category" name="category" required>', false);

        $this->post(route('stock.in.store'), [
            'item_mode' => 'new',
            'code' => 'MONITOR-01',
            'name' => 'Monitor cadangan',
            'category' => 'Elektronik',
            'location' => 'Ruang kerja',
            'condition' => 'baik',
            'quantity' => 1,
            'item_notes' => 'Monitor pengganti',
            'notes' => 'Penerimaan perdana',
        ])->assertRedirect(route('stock.in.create'));

        $this->assertDatabaseHas('inventory_items', [
            'code' => 'MONITOR-01',
            'category' => 'Elektronik',
            'quantity' => 1,
            'notes' => 'Monitor pengganti',
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'direction' => 'in',
            'item_code' => 'MONITOR-01',
            'quantity' => 1,
            'notes' => 'Penerimaan perdana',
        ]);
    }

    public function test_categories_can_be_created_renamed_and_deleted_only_when_unused(): void
    {
        $this->post(route('categories.store'), ['name' => 'Furnitur'])
            ->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Furnitur')->firstOrFail();
        $this->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Furnitur');

        $item = InventoryItem::create([
            'code' => 'INV-009',
            'name' => 'Meja',
            'category' => $category->name,
            'location' => 'Ruang kerja',
            'quantity' => 1,
            'condition' => 'baik',
        ]);

        $this->put(route('categories.update', $category), ['name' => 'Perabot kantor'])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'category' => 'Perabot kantor',
        ]);

        $this->delete(route('categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $item->delete();

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
