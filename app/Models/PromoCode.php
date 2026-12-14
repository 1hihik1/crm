<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code', 'title', 'description', 'type', 'value', 'service_category',
        'min_amount', 'max_discount', 'usage_limit', 'used_count', 'is_active', 'expires_at',
    ];

    protected $casts = [
        'value' => 'float',
        'min_amount' => 'float',
        'max_discount' => 'float',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'promo_code_user')
            ->withPivot(['assigned_at', 'used_at', 'order_id'])
            ->withTimestamps();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function isAvailable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return $this->usage_limit === null || $this->used_count < $this->usage_limit;
    }

    public function appliesToCategory(?string $category): bool
    {
        return $this->service_category === null
            || $this->service_category === ''
            || $this->service_category === $category;
    }

    /**
     * Скидка по промокоду для указанной суммы.
     */
    public function discountFor(float $amount): float
    {
        if ($amount <= 0 || ! $this->appliesToAmount($amount)) {
            return 0;
        }

        $discount = $this->type === 'percent'
            ? $amount * $this->value / 100
            : $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return round(min($discount, $amount), 2);
    }

    public function appliesToAmount(float $amount): bool
    {
        return $amount >= (float) $this->min_amount;
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'percent'
            ? '−'.rtrim(rtrim(number_format($this->value, 1, ',', ' '), '0'), ',').'%'
            : '−'.number_format($this->value, 0, '.', ' ').' ₽';
    }
}
