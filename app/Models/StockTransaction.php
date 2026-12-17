<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['direction'] ?? null, function (Builder $query, string $direction): void {
                if ($direction !== 'all') {
                    $query->where('direction', $direction);
                }
            })
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw('LOWER(item_name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(item_code) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(item_category, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(item_location, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(invoice_number, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(destination, \'\')) LIKE ?', [$pattern])
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]));
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $category): Builder => $query->where('item_category', $category))
            ->when($filters['location'] ?? null, function (Builder $query, string $location): void {
                $query->whereRaw('LOWER(COALESCE(item_location, \'\')) LIKE ?', ['%'.mb_strtolower($location).'%']);
            })
            ->when($filters['date_from'] ?? null, function (Builder $query, string $date): void {
                $query->whereRaw('DATE(COALESCE(transaction_date, created_at)) >= ?', [$date]);
            })
            ->when($filters['date_to'] ?? null, function (Builder $query, string $date): void {
                $query->whereRaw('DATE(COALESCE(transaction_date, created_at)) <= ?', [$date]);
            });
    }
}
