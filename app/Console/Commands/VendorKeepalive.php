<?php

namespace App\Console\Commands;

use App\Models\Camera;
use App\Services\VendorStreamService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class VendorKeepalive extends Command
{
    protected $signature = 'cameras:vendor-keepalive';

    protected $description = 'Jaga stream vendor (tipe URL) tetap hidup: start/open/ping';

    public function handle(VendorStreamService $vendor): int
    {
        $cameras = Camera::query()
            ->where('type', 'URL')
            ->whereNotNull('stream_token')
            ->get();

        $started = 0;
        $opened = 0;
        $pinged = 0;

        foreach ($cameras as $camera) {
            $streamId = trim((string) $camera->stream_id);
            $ready = $streamId !== '' && $vendor->ready($streamId);

            if (! $ready) {
                $lastStart = (int) Cache::get('vendor-start-last:'.$camera->id, 0);

                if (time() - $lastStart >= 15) {
                    Cache::put('vendor-start-last:'.$camera->id, time(), 120);

                    $resolved = $vendor->start((string) $camera->stream_token);

                    if ($resolved) {
                        $camera->url = $resolved['hls_url'];
                        $camera->stream_id = $resolved['stream_id'];
                        $camera->saveQuietly();

                        $streamId = $resolved['stream_id'];
                        $ready = $vendor->ready($streamId);
                        Cache::forget('vendor-open:'.$camera->id);
                        $started++;
                    }
                }
            }

            if ($streamId === '' || ! $ready) {
                continue;
            }

            $openKey = 'vendor-open:'.$camera->id;

            if (! Cache::get($openKey)) {
                if ($vendor->open($streamId)) {
                    Cache::put($openKey, true, 3600);
                    $opened++;
                }
            }

            if ($vendor->ping($streamId)) {
                $pinged++;
            }
        }

        $this->info(sprintf(
            'vendor-keepalive: %d kamera | started=%d | opened=%d | pinged=%d',
            $cameras->count(),
            $started,
            $opened,
            $pinged
        ));

        return self::SUCCESS;
    }
}
