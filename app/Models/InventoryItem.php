<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    public const CONDITIONS = [
        'baik' => 'Baik',
        'perlu_perbaikan' => 'Perlu diperbaiki',
        'rusak' => 'Rusak',
    ];

    protected $fillable = [
        'code',
        'name',
        'category',
        'location',
        'quantity',
        'condition',
        'purchase_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'quantity' => 'integer',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtoupper(trim($value)),
        );
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function internalMovements(): HasMany
    {
        return $this->hasMany(InternalMovement::class);
    }

    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(code) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(location) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$pattern]);
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $category): Builder => $query->where('category', $category))
            ->when($filters['location'] ?? null, function (Builder $query, string $location): void {
                $query->whereRaw('LOWER(location) LIKE ?', ['%'.mb_strtolower($location).'%']);
            })
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition): Builder => $query->where('condition', $condition));
    }
}
