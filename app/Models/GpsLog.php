<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GpsLog extends Model
{
    protected $fillable = ['vehicle_id', 'lat', 'lng', 'speed', 'captured_at'];

    protected function casts(): array
    {
        return [
            'lat' => 'double',
            'lng' => 'double',
            'speed' => 'double',
            'captured_at' => 'datetime',
        ];
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
}
