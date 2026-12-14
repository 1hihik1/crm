<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    public const CATEGORIES = [
        'oil' => 'Замена масла',
        'tires' => 'Шиномонтаж',
        'detailing' => 'Детейлинг',
        'brakes' => 'Тормоза',
        'diagnostics' => 'Диагностика',
        'engine' => 'Двигатель',
        'suspension' => 'Подвеска',
        'other' => 'Прочее',
    ];

    protected $fillable = [
        'name', 'description', 'price', 'category', 'duration_minutes', 'buffer_minutes',
    ];

    protected $casts = [
        'price' => 'float',
        'duration_minutes' => 'integer',
        'buffer_minutes' => 'integer',
    ];

    public function parts()
    {
        return $this->belongsToMany(Part::class, 'service_part')
            ->withPivot(['quantity', 'is_required'])
            ->withTimestamps();
    }

    public function mechanics()
    {
        return $this->belongsToMany(User::class, 'mechanic_service')->withTimestamps();
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Прочее';
    }

    public function getDurationLabelAttribute(): string
    {
        $minutes = (int) $this->duration_minutes;
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? $hours.' ч ' : '').($rest ? $rest.' мин' : '')) ?: '—';
    }

    public function estimatedPartsPrice(): float
    {
        return (float) $this->parts->sum(fn ($part) => (float) $part->retail_price * (int) $part->pivot->quantity);
    }
}
