<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPartPrice extends Model
{
    protected $fillable = ['supplier_id', 'part_id', 'purchase_price', 'min_quantity', 'max_quantity', 'bulk_discount_percent'];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'bulk_discount_percent' => 'float',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(SupplierPartTier::class, 'part_id', 'part_id')
            ->where('supplier_id', $this->supplier_id)
            ->orderBy('min_quantity');
    }

    public static function priceFor(int $supplierId, int $partId): ?float
    {
        $price = static::query()
            ->where('supplier_id', $supplierId)
            ->where('part_id', $partId)
            ->value('purchase_price');

        return $price !== null ? (float) $price : null;
    }

    public static function bestPriceFor(int $supplierId, int $partId, int $quantity): ?float
    {
        $offer = static::query()
            ->where('supplier_id', $supplierId)
            ->where('part_id', $partId)
            ->first();

        return $offer?->priceForQuantity(max(1, $quantity));
    }

    public function priceForQuantity(int $quantity): float
    {
        $tier = SupplierPartTier::query()
            ->where('supplier_id', $this->supplier_id)
            ->where('part_id', $this->part_id)
            ->where('min_quantity', '<=', max(1, $quantity))
            ->orderByDesc('min_quantity')
            ->first();

        if ($tier) {
            return (float) $tier->price_per_unit;
        }

        return (float) $this->purchase_price;
    }
}
