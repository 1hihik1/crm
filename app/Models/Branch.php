<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'name', 'address', 'city', 'phone', 'email', 'description',
        'latitude', 'longitude', 'opens_at', 'closes_at', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function workplaces()
    {
        return $this->hasManyThrough(Workplace::class, Room::class);
    }

    public function employees()
    {
        return $this->hasMany(User::class);
    }

    public function mechanics()
    {
        return $this->hasMany(User::class)->where('staff_role', User::STAFF_MECHANIC);
    }

    public function managers()
    {
        return $this->hasMany(User::class)->where('staff_role', User::STAFF_MANAGER);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getFullAddressAttribute(): string
    {
        return trim(($this->city ?: 'Саратов').', '.$this->address);
    }

    public function getWorkingHoursAttribute(): string
    {
        return substr((string) $this->opens_at, 0, 5).'–'.substr((string) $this->closes_at, 0, 5);
    }
}
