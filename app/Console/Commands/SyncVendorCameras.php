<?php

namespace App\Console\Commands;

use App\Models\Camera;
use App\Services\VendorStreamService;
use Illuminate\Console\Command;

class SyncVendorCameras extends Command
{
    protected $signature = 'cameras:sync-vendor {--camera= : ID kamera tertentu}';

    protected $description = 'Normalisasi kamera vendor: link /livestream/iOS/{token} menjadi .m3u8';

    public function handle(VendorStreamService $vendor): int
    {
        $query = Camera::query();

        if ($id = $this->option('camera')) {
            $query->whereKey($id);
        } else {
            $query->where(function ($q) {
                $q->where('url', 'like', '%/livestream/iOS/%')
                    ->orWhere(function ($q) {
                        $q->where('type', 'URL')->whereNotNull('stream_token');
                    });
            });
        }

        $cameras = $query->get();

        $resolved = 0;
        $pending = 0;

        foreach ($cameras as $camera) {
            $token = $vendor->extractToken($camera->url) ?: $camera->stream_token;

            if (! $token) {
                continue;
            }

            $camera->type = 'URL';
            $camera->stream_token = $token;

            $alreadyResolved = $camera->stream_id
                && ! $vendor->isPlayerUrl($camera->url);

            if ($alreadyResolved) {
                $camera->saveQuietly();
                $resolved++;

                continue;
            }

            $result = $vendor->start($token);

            if ($result) {
                $camera->url = $result['hls_url'];
                $camera->stream_id = $result['stream_id'];
                $camera->status = 'ONLINE';
                $resolved++;
            } else {
                $camera->stream_id = null;
                $camera->status = 'OFFLINE';
                $pending++;
            }

            $camera->saveQuietly();
        }

        $this->info(sprintf(
            'sync-vendor: %d kamera | resolved=%d | pending=%d',
            $cameras->count(),
            $resolved,
            $pending
        ));

        return self::SUCCESS;
    }
}
