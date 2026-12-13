<?php

namespace App\Console\Commands;

use App\Models\Camera;
use App\Models\CameraLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CameraHealthCheck extends Command
{
    protected $signature = 'cameras:health-check {--only=all : Filter kamera: all|online|offline}';

    protected $description = 'Ping kamera dan ubah status ONLINE/OFFLINE secara otomatis';

    public function handle(): int
    {
        $threshold = max(1, (int) config('cameras.offline_threshold', 3));
        $attempts = max(1, (int) config('cameras.ping_attempts', 3));
        $delayMs = max(0, (int) config('cameras.ping_retry_delay_ms', 300));

        $only = strtolower((string) $this->option('only'));
        if (! in_array($only, ['all', 'online', 'offline'], true)) {
            $only = 'all';
        }

        $query = Camera::query()->whereNotIn('type', ['YOUTUBE', 'EMBED']);

        if ($only === 'online') {
            $query->where('status', 'ONLINE');
        } elseif ($only === 'offline') {
            $query->where('status', 'OFFLINE');
        }

        $cameras = $query->get();

        $ok = 0;
        $failed = 0;
        $changed = 0;

        foreach ($cameras as $camera) {
            Cache::forget('cam-ping-'.$camera->id);
            $camera->loadPing(25, $attempts, $delayMs);

            $checkedAt = now();
            $isOk = $camera->ping_ok;

            $camera->last_checked_at = $checkedAt;
            $camera->last_ping_ok = $isOk;

            if ($isOk) {
                $ok++;
                $camera->consecutive_failures = 0;

                if ($camera->status === 'OFFLINE') {
                    $this->changeStatus($camera, 'ONLINE');
                    $changed++;
                }
            } else {
                $failed++;

                if ($camera->status === 'ONLINE') {
                    $camera->consecutive_failures = (int) $camera->consecutive_failures + 1;

                    if ($camera->consecutive_failures >= $threshold) {
                        $this->changeStatus($camera, 'OFFLINE');
                        $changed++;
                    }
                }
            }

            $camera->saveQuietly();
        }

        $this->info(sprintf(
            'health-check[%s]: %d kamera | ok=%d | gagal=%d | status berubah=%d',
            $only,
            $cameras->count(),
            $ok,
            $failed,
            $changed
        ));

        return self::SUCCESS;
    }

    private function changeStatus(Camera $camera, string $status): void
    {
        CameraLog::create([
            'camera_id' => $camera->id,
            'action' => 'auto_status',
            'old_value' => $camera->status,
            'new_value' => $status,
            'user_id' => null,
        ]);

        $camera->status = $status;
    }
}
