<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalMovement extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'user_id',
        'item_code',
        'item_name',
        'from_location',
        'to_location',
        'quantity_snapshot',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_snapshot' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
