<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryItemController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::exists('categories', 'name')],
            'condition' => ['nullable', Rule::in(array_keys(InventoryItem::CONDITIONS))],
        ]);

        $items = InventoryItem::query()
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $query->where(function ($query) use ($pattern): void {
                    $query->whereRaw('LOWER(code) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(location) LIKE ?', [$pattern]);
                });
            })
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['condition'] ?? null, fn ($query, string $condition) => $query->where('condition', $condition))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'categories' => $this->categories(),
            'conditions' => InventoryItem::CONDITIONS,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('inventory.create', [
            'item' => null,
            'categories' => $this->categories(),
            'conditions' => InventoryItem::CONDITIONS,
            'suggestedCode' => $this->suggestedCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        InventoryItem::create($this->validatedData($request));

        return to_route('inventory.index')->with('success', __('Inventory item added successfully.'));
    }

    public function edit(InventoryItem $item): View
    {
        return view('inventory.edit', [
            'item' => $item,
            'categories' => $this->categories(),
            'conditions' => InventoryItem::CONDITIONS,
            'suggestedCode' => null,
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
            'quantity' => ['required', 'integer', 'min:0', 'max:999999'],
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

    private function suggestedCode(): string
    {
        $number = (int) InventoryItem::max('id') + 1;

        do {
            $code = 'INV-'.str_pad((string) $number++, 3, '0', STR_PAD_LEFT);
        } while (InventoryItem::where('code', $code)->exists());

        return $code;
    }
}
