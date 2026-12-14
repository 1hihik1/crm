<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
    public const CATEGORIES = [
        'oil' => ['label' => 'Масло и двигатель', 'icon' => 'oil'],
        'tires' => ['label' => 'Шины и давление', 'icon' => 'tire'],
        'brakes' => ['label' => 'Тормоза', 'icon' => 'brake'],
        'engine' => ['label' => 'Двигатель', 'icon' => 'engine'],
        'check' => ['label' => 'Общая проверка', 'icon' => 'check'],
        'other' => ['label' => 'Прочее', 'icon' => 'info'],
    ];

    protected $fillable = ['car_id', 'order_id', 'user_id', 'category', 'title', 'body'];

    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? 'Рекомендация';
    }

    public function getIconAttribute(): string
    {
        return self::CATEGORIES[$this->category]['icon'] ?? 'info';
    }
}
