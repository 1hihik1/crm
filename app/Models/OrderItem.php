<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'part_id', 'service_id', 'type', 'employee_id',
        'quantity', 'price', 'is_client_supplied',
    ];

    protected $casts = [
        'is_client_supplied' => 'boolean',
        'price' => 'float',
        'quantity' => 'integer',
    ];

    public function order() { return $this->belongsTo(Order::class); }
    public function part() { return $this->belongsTo(Part::class); }
    public function service() { return $this->belongsTo(Service::class); }
    public function mechanic() { return $this->belongsTo(User::class, 'employee_id'); }

    public function getTitleAttribute(): string
    {
        return $this->type === 'part'
            ? (string) $this->part?->name
            : (string) $this->service?->name;
    }
}
