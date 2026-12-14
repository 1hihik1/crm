<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPartTier extends Model
{
    protected $fillable = ['supplier_id', 'part_id', 'min_quantity', 'price_per_unit'];

    protected $casts = ['price_per_unit' => 'float'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function part()
    {
        return $this->belongsTo(Part::class);
    }
}
