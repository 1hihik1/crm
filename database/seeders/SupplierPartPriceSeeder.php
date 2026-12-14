<?php

namespace Database\Seeders;

use App\Models\Part;
use App\Models\Supplier;
use App\Models\SupplierPartPrice;
use App\Models\SupplierPartTier;
use Illuminate\Database\Seeder;

class SupplierPartPriceSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = Supplier::orderBy('id')->get();
        $parts = Part::orderBy('id')->get();

        if ($suppliers->isEmpty() || $parts->isEmpty()) {
            return;
        }

        $factors = [0.92, 0.88, 0.90, 0.85, 0.95];
        $bulkDiscounts = [3, 5, 8, 4, 6];
        $minQuantities = [1, 2, 1, 3, 2];

        foreach ($suppliers as $index => $supplier) {
            $factor = $factors[$index % count($factors)];
            $maxQuantity = 40 + $index * 20;
            $minQuantity = $minQuantities[$index % count($minQuantities)];

            foreach ($parts as $part) {
                $basePrice = max(round((float) $part->retail_price * $factor * 0.65, 2), 1);

                SupplierPartPrice::updateOrCreate(
                    ['supplier_id' => $supplier->id, 'part_id' => $part->id],
                    [
                        'purchase_price' => $basePrice,
                        'min_quantity' => $minQuantity,
                        'max_quantity' => $maxQuantity,
                        'bulk_discount_percent' => $bulkDiscounts[$index % count($bulkDiscounts)],
                    ]
                );

                foreach ([5 => 0.03, 10 => 0.06, 20 => 0.10] as $minQty => $discount) {
                    if ($minQty > $maxQuantity) {
                        continue;
                    }

                    SupplierPartTier::updateOrCreate(
                        [
                            'supplier_id' => $supplier->id,
                            'part_id' => $part->id,
                            'min_quantity' => $minQty,
                        ],
                        ['price_per_unit' => max(round($basePrice * (1 - $discount), 2), 1)]
                    );
                }
            }
        }
    }
}
