<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class StreamCacheClear extends Command
{
    protected $signature = 'stream-cache:clear';

    protected $description = 'Hapus file .ts / .m3u8 expired di stream-cache';

    private const TS_TTL = 3600;
    private const M3U8_TTL = 2;
    private const CACHE_DIR = 'stream-cache';

    public function handle(): int
    {
        $root = Storage::path(self::CACHE_DIR);

        if (! is_dir($root)) {
            $this->info('stream-cache kosong / tidak ada.');
            return self::SUCCESS;
        }

        $deleted = 0;
        $now = time();

        foreach (glob($root . '/*/*') as $file) {
            if (! is_file($file)) continue;

            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $age = $now - filemtime($file);

            $ttl = match ($ext) {
                'ts' => self::TS_TTL,
                'm3u8' => self::M3U8_TTL,
                default => null,
            };

            if ($ttl !== null && $age > $ttl) {
                unlink($file);
                $deleted++;
            }
        }

        // Hapus folder kamera yang sudah kosong
        foreach (glob($root . '/*', GLOB_ONLYDIR) as $dir) {
            if (count(glob($dir . '/*')) === 0) {
                rmdir($dir);
            }
        }

        $this->info("stream-cache: {$deleted} file expired dihapus.");
        return self::SUCCESS;
    }
}
