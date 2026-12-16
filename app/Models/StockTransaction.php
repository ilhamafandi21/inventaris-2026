<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    public const DIRECTIONS = [
        'in' => 'Stock in',
        'out' => 'Stock out',
    ];

    protected $fillable = [
        'inventory_item_id',
        'user_id',
        'direction',
        'quantity',
        'item_code',
        'item_name',
        'item_category',
        'item_location',
        'notes',
        'invoice_number',
        'destination',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'transaction_date' => 'datetime',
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
