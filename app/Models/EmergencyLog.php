<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;

class EmergencyLog extends Model
{
    protected $fillable = ['vehicle_id', 'user_id', 'lat', 'lng', 'road', 'desa', 'kecamatan', 'photo', 'status', 'captured_at', 'source', 'description', 'responded_at', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'lat' => 'double',
            'lng' => 'double',
            'captured_at' => 'datetime',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function reverseGeocode(float $lat, float $lng): array
    {
        try {
            $res = Http::timeout(3)->get('https://nominatim.openstreetmap.org/reverse', [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'json',
                'accept-language' => 'id',
            ]);

            if ($res->successful()) {
                $addr = $res->json('address') ?? [];
                $road = $addr['road'] ?? $addr['pedestrian'] ?? null;
                $desa = $addr['village'] ?? $addr['hamlet'] ?? $addr['town'] ?? $addr['city_district'] ?? null;
                $kecamatan = $addr['county'] ?? $addr['state_district'] ?? null;
                if ($kecamatan && str_starts_with($kecamatan, 'Kecamatan ')) {
                    $kecamatan = substr($kecamatan, 10);
                } elseif ($kecamatan && str_starts_with($kecamatan, 'Kec. ')) {
                    $kecamatan = substr($kecamatan, 5);
                }

                return ['road' => $road, 'desa' => $desa, 'kecamatan' => $kecamatan];
            }
        } catch (\Throwable $e) {
            // fail silently
        }

        return ['road' => null, 'desa' => null, 'kecamatan' => null];
    }
}
