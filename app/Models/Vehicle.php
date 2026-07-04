<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'plate_number', 'driver_name', 'lat', 'lng', 'status'];

    protected function casts(): array
    {
        return [
            'lat' => 'double',
            'lng' => 'double',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Vehicle $vehicle) => $vehicle->id ??= Str::uuid()->toString());
    }

    public function gpsLogs()
    {
        return $this->hasMany(GpsLog::class);
    }

    public function emergencyLogs()
    {
        return $this->hasMany(EmergencyLog::class);
    }
}
