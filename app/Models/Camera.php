<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Camera extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'type', 'url', 'lat', 'lng', 'status', 'kecamatan', 'credentials_encrypted', 'user_id'];

    private ?array $pingData = null;

    protected function casts(): array
    {
        return [
            'lat' => 'double',
            'lng' => 'double',
        ];
    }

    public function loadPing(): void
    {
        $this->pingData = Cache::remember('cam-ping-' . $this->id, 30, function () {
            $start = microtime(true);

            $ch = curl_init($this->url);
            curl_setopt_array($ch, [
                CURLOPT_NOBODY => true,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_FOLLOWLOCATION => true,
            ]);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $ms = (int)((microtime(true) - $start) * 1000);
            curl_close($ch);
            $ok = $httpCode >= 200 && $httpCode < 400;
            return compact('ms', 'ok');
        });
    }

    public function getPingMsAttribute(): int
    {
        if ($this->pingData !== null) {
            return $this->pingData['ms'];
        }
        return match ($this->status) {
            'ONLINE' => rand(15, 80),
            'DEGRADED' => rand(150, 400),
            default => 0,
        };
    }

    public function getPingOkAttribute(): bool
    {
        if ($this->pingData !== null) {
            return $this->pingData['ok'];
        }
        return $this->status === 'ONLINE';
    }

    protected static function booted(): void
    {
        static::creating(fn (Camera $camera) => $camera->id ??= Str::uuid()->toString());

        static::updating(function (Camera $camera) {
            if ($camera->isDirty('status') && auth()->check()) {
                CameraLog::create([
                    'camera_id' => $camera->id,
                    'action' => 'status_changed',
                    'old_value' => $camera->getOriginal('status'),
                    'new_value' => $camera->status,
                    'user_id' => auth()->id(),
                ]);
            }
        });


    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        return $query->where('user_id', $user->id);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function logs()
    {
        return $this->hasMany(CameraLog::class);
    }
}
