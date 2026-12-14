<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['branch_id', 'name', 'address', 'area', 'purpose'];

    public function branch() { return $this->belongsTo(Branch::class); }
    public function storageLocations() { return $this->hasMany(StorageLocation::class); }
    public function workplaces() { return $this->hasMany(Workplace::class); }
}
