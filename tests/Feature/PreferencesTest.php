<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_choice_persists_across_requests_and_can_be_changed_back(): void
    {
        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Buat akun administrator');

        $this->post(route('language.update'), [
            'locale' => 'en',
            'return_to' => '/setup',
        ])->assertRedirect('/setup');

        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Create administrator account')
            ->assertSee('<html lang="en">', false)
            ->assertDontSee('Buat akun administrator');

        $this->post(route('language.update'), [
            'locale' => 'id',
            'return_to' => '/setup',
        ])->assertRedirect('/setup');

        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Buat akun administrator')
            ->assertSee('<html lang="id">', false);
    }

    public function test_language_switch_rejects_external_redirect_destinations(): void
    {
        $this->post(route('language.update'), [
            'locale' => 'en',
            'return_to' => 'https://example.com',
        ])->assertRedirect(route('home'));
    }

    public function test_dashboard_and_inventory_labels_follow_the_selected_language(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Category::create(['name' => 'Furniture']);
        InventoryItem::create([
            'code' => 'INV-EN-1',
            'name' => 'Desk',
            'category' => 'Furniture',
            'location' => 'Office',
            'quantity' => 1,
            'condition' => 'perlu_perbaikan',
        ]);

        $this->post(route('language.update'), [
            'locale' => 'en',
            'return_to' => '/dashboard',
        ])->assertRedirect('/dashboard');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Inventory overview')
            ->assertSee('Recent items')
            ->assertSee('Needs repair');

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('All categories')
            ->assertSee('Item name')
            ->assertSee('Needs repair');
    }
}
