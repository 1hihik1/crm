<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    protected $fillable = [
        'name', 'manufacturer', 'category', 'brand', 'type', 'description',
        'characteristics', 'condition', 'retail_price', 'image_path',
    ];

    protected $casts = [
        'characteristics' => 'array',
        'retail_price' => 'float',
    ];

    public function compatibleModels()
    {
        return $this->belongsToMany(CarModel::class, 'part_compatibility');
    }

    public function stock()
    {
        return $this->hasMany(Warehouse::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function supplierPrices()
    {
        return $this->hasMany(SupplierPartPrice::class);
    }

    public function supplierTiers()
    {
        return $this->hasMany(SupplierPartTier::class);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_part')
            ->withPivot(['quantity', 'is_required'])
            ->withTimestamps();
    }

    public function getStockQuantityAttribute(): int
    {
        return (int) $this->stock()->sum('quantity');
    }

    public function isCompatibleWith(Car $car): bool
    {
        $models = $this->compatibleModels;

        if ($models->isEmpty()) {
            return true; // универсальная позиция
        }

        return $models->contains(function (CarModel $model) use ($car) {
            return mb_strtolower($model->brand) === mb_strtolower((string) $car->brand)
                && mb_strtolower($model->model) === mb_strtolower((string) $car->model);
        });
    }
}
