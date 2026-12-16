<?php

namespace App\Http\Controllers;

use App\Models\InternalMovement;
use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InternalMovementController extends Controller
{
    public function index(): View
    {
        return view('internal-movements.index', [
            'items' => InventoryItem::query()
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'location']),
            'locations' => InventoryItem::query()
                ->select('location')
                ->distinct()
                ->orderBy('location')
                ->pluck('location'),
            'movements' => InternalMovement::query()
                ->select([
                    'id',
                    'user_id',
                    'item_code',
                    'item_name',
                    'from_location',
                    'to_location',
                    'quantity_snapshot',
                    'notes',
                    'created_at',
                ])
                ->with('user:id,name')
                ->latest()
                ->paginate(10),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $locations = InventoryItem::query()
            ->select('location')
            ->distinct()
            ->pluck('location')
            ->all();
        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'to_location' => ['nullable', 'string', Rule::in($locations)],
            'new_location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $hasExistingLocation = filled($data['to_location'] ?? null);
        $hasNewLocation = filled($data['new_location'] ?? null);

        if ($hasExistingLocation === $hasNewLocation) {
            throw ValidationException::withMessages([
                'to_location' => __('Choose exactly one: an existing location or a new location.'),
            ]);
        }

        $destination = $hasNewLocation ? trim($data['new_location']) : $data['to_location'];

        $movement = DB::transaction(function () use ($data, $destination, $request): InternalMovement {
            $item = InventoryItem::query()
                ->lockForUpdate()
                ->findOrFail($data['inventory_item_id']);

            if (mb_strtolower($destination) === mb_strtolower(trim($item->location))) {
                throw ValidationException::withMessages([
                    'to_location' => __('The destination must be different from the current location.'),
                ]);
            }

            $source = $item->location;
            $item->update(['location' => $destination]);

            return InternalMovement::create([
                'inventory_item_id' => $item->id,
                'user_id' => $request->user()->id,
                'item_code' => $item->code,
                'item_name' => $item->name,
                'from_location' => $source,
                'to_location' => $item->location,
                'quantity_snapshot' => $item->quantity,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return to_route('internal-movements.index')
            ->with('success', __('Internal movement recorded for :item.', ['item' => $movement->item_name]));
    }
}
