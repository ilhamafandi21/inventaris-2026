<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryFilterRequest;
use App\Models\Category;
use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryItemController extends Controller
{
    private const PER_PAGE = 10;

    public function index(InventoryFilterRequest $request): View
    {
        return view('inventory.index', [
            'items' => InventoryItem::query()
                ->select(['id', 'code', 'name', 'category', 'location', 'quantity', 'condition', 'purchase_date'])
                ->filtered($request->validated())
                ->orderBy('code')
                ->simplePaginate(self::PER_PAGE)
                ->withQueryString(),
            'filters' => $request->validated(),
            'categories' => Category::query()->orderBy('name')->pluck('name'),
            'conditions' => InventoryItem::CONDITIONS,
        ]);
    }

    public function edit(InventoryItem $item): View
    {
        return view('inventory.edit', [
            'item' => $item,
            'categories' => $this->categories(),
            'conditions' => InventoryItem::CONDITIONS,
        ]);
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        $item->update($this->validatedData($request, $item));

        return to_route('inventory.index')->with('success', __('Inventory item updated successfully.'));
    }

    public function destroy(InventoryItem $item): RedirectResponse
    {
        $item->delete();

        return to_route('inventory.index')->with('success', __('Inventory item deleted successfully.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_ids' => [
                'required',
                'array',
                'min:1',
                'max:'.self::PER_PAGE,
                Rule::exists('inventory_items', 'id'),
            ],
            'item_ids.*' => ['required', 'integer'],
        ]);

        $deletedCount = InventoryItem::query()
            ->whereIn('id', $data['item_ids'])
            ->delete();

        return to_route('inventory.index')
            ->with('success', __('Deleted :count inventory items successfully.', ['count' => $deletedCount]));
    }

    private function validatedData(Request $request, ?InventoryItem $item = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_items', 'code')->ignore($item)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::exists('categories', 'name')],
            'location' => ['required', 'string', 'max:150'],
            'condition' => ['required', Rule::in(array_keys(InventoryItem::CONDITIONS))],
            'purchase_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function categories(): array
    {
        return Category::query()
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }
}
