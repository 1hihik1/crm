<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    protected $fillable = ['user_id', 'brand', 'model', 'year', 'vin', 'license_plate', 'image_path'];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function recommendations()
    {
        return $this->hasMany(Recommendation::class)->latest();
    }

    public function getTitleAttribute(): string
    {
        return trim($this->brand.' '.$this->model);
    }

    public function setLicensePlateAttribute($value): void
    {
        $this->attributes['license_plate'] = self::normalizeLicensePlate($value);
    }

    public static function normalizeLicensePlate(?string $plate): ?string
    {
        if ($plate === null) {
            return null;
        }

        $plate = trim(mb_strtoupper($plate));
        if ($plate === '') {
            return null;
        }

        $plate = strtr($plate, [
            'A' => 'А', 'B' => 'В', 'E' => 'Е', 'K' => 'К', 'M' => 'М',
            'H' => 'Н', 'O' => 'О', 'P' => 'Р', 'C' => 'С', 'T' => 'Т',
            'Y' => 'У', 'X' => 'Х',
        ]);

        $compact = preg_replace('/\s+/', '', $plate);

        if (preg_match('/^([АВЕКМНОРСТУХ]\d{3}[АВЕКМНОРСТУХ]{2})(\d{2,3})?$/u', $compact, $matches)) {
            return $matches[1].' '.($matches[2] ?? '64');
        }

        return $plate;
    }
}
