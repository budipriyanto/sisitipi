<?php

namespace App\Models;

use App\Services\VendorStreamService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Camera extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'type', 'url', 'stream_token', 'stream_id', 'lat', 'lng', 'status', 'consecutive_failures', 'last_checked_at', 'last_ping_ok', 'kecamatan', 'credentials_encrypted', 'user_id'];

    protected $hidden = ['stream_token', 'credentials_encrypted'];

    protected $appends = ['ping_url', 'stream_source_url'];

    private ?array $pingData = null;

    protected function casts(): array
    {
        return [
            'lat' => 'double',
            'lng' => 'double',
            'consecutive_failures' => 'integer',
            'last_checked_at' => 'datetime',
            'last_ping_ok' => 'boolean',
        ];
    }

    /**
     * URL health-check = URL stream apa adanya. Tidak menebak struktur path,
     * sehingga URL dengan path berbeda (mis. /atcs/xxx.stream/playlist.m3u8)
     * tetap bisa diperiksa. YouTube/Embed dan halaman player vendor tidak di-ping.
     */
    public function getPingUrlAttribute(): ?string
    {
        if (in_array($this->getAttribute('type'), ['YOUTUBE', 'EMBED'], true)) {
            return null;
        }

        $url = trim((string) $this->getAttributeFromArray('url'));

        if ($url === '' || app(VendorStreamService::class)->isPlayerUrl($url)) {
            return null;
        }

        return $url;
    }

    /**
     * Link halaman player vendor asli (/livestream/iOS/{token}) untuk form edit.
     */
    public function getStreamSourceUrlAttribute(): ?string
    {
        $token = $this->getAttributeFromArray('stream_token');

        if ($this->getAttribute('type') !== 'URL' || ! $token) {
            return null;
        }

        return app(VendorStreamService::class)->base().'/livestream/iOS/'.$token;
    }

    public function hasVendorStream(): bool
    {
        return $this->getAttribute('type') === 'URL' && (bool) $this->getAttributeFromArray('stream_token');
    }

    public function pingTargetUrl(): string
    {
        return (string) $this->getPingUrlAttribute();
    }

    public function loadPing(int $ttl = 25, ?int $attempts = null, ?int $delayMs = null): void
    {
        $target = $this->pingTargetUrl();
        if ($target === '') {
            $this->pingData = [
                'ms' => 0,
                'ok' => false,
                'http_code' => 0,
                'checked_at' => now()->toIso8601String(),
            ];

            return;
        }

        $attempts = max(1, $attempts ?? 1);
        $delayMs = max(0, $delayMs ?? (int) config('cameras.ping_retry_delay_ms', 300));

        $this->pingData = Cache::remember('cam-ping-'.$this->id, $ttl, function () use ($target, $attempts, $delayMs) {
            $result = null;

            for ($i = 0; $i < $attempts; $i++) {
                $result = $this->performPing($target);

                if ($result['ok']) {
                    break;
                }

                if ($i < $attempts - 1 && $delayMs > 0) {
                    usleep($delayMs * 1000);
                }
            }

            return $result;
        });
    }

    private function performPing(string $target): array
    {
        $start = microtime(true);

        $ch = curl_init($target);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $ms = (int) round((microtime(true) - $start) * 1000);
        curl_close($ch);
        unset($body);

        $ok = $errno === 0 && $httpCode >= 200 && $httpCode < 400;

        return [
            'ms' => $ms,
            'ok' => $ok,
            'http_code' => $httpCode,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function getPingMsAttribute(): int
    {
        if ($this->pingData !== null) {
            return (int) $this->pingData['ms'];
        }

        return 0;
    }

    public function getPingOkAttribute(): bool
    {
        if ($this->pingData !== null) {
            return (bool) $this->pingData['ok'];
        }

        return $this->status === 'ONLINE';
    }

    public function getPingCheckedAtAttribute(): ?string
    {
        return $this->pingData['checked_at'] ?? null;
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
