<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class StreamProxyController extends Controller
{
    private const CACHE_DIR = 'stream-cache';
    private const TS_CACHE_TTL = 3600;
    private const M3U8_CACHE_TTL = 2;

    public function __invoke(Request $request, Camera $camera, string $path = '')
    {
        $url = $camera->url;

        if ($path) {
            $base = dirname($url);
            $url = rtrim($base, '/') . '/' . $path;
        }

        $isM3u8 = str_ends_with($url, '.m3u8') || str_contains($url, '.m3u8?');
        $isTs = str_ends_with($url, '.ts') || str_contains($url, '.ts?');

        $cacheKey = md5($url);
        $cacheDir = self::CACHE_DIR . '/' . $camera->id;

        if ($isTs) {
            $cachePath = $cacheDir . '/' . $cacheKey . '.ts';
            if (Storage::exists($cachePath)) {
                $cachedAt = Storage::lastModified($cachePath);
                if (time() - $cachedAt < self::TS_CACHE_TTL) {
                    return response(Storage::get($cachePath), 200, [
                        'Content-Type' => 'video/mp2t',
                        'Cache-Control' => 'public, max-age=' . self::TS_CACHE_TTL,
                        'Access-Control-Allow-Origin' => '*',
                    ]);
                }
            }
        }

        if ($isM3u8) {
            $cachePath = $cacheDir . '/' . $cacheKey . '.m3u8';
            if (Storage::exists($cachePath)) {
                $cachedAt = Storage::lastModified($cachePath);
                if (time() - $cachedAt < self::M3U8_CACHE_TTL) {
                    $body = Storage::get($cachePath);
                    $body = $this->rewriteM3u8($body, $camera->id);

                    return response($body, 200, [
                        'Content-Type' => 'application/vnd.apple.mpegurl',
                        'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    ]);
                }
            }
        }

        try {
            $response = Http::timeout(10)
                ->withoutVerifying()
                ->get($url);

            $contentType = $response->header('Content-Type') ?? 'application/octet-stream';

            if (! $response->ok()) {
                return response('', $response->status());
            }

            $body = $response->body();

            if ($isM3u8) {
                if (! Storage::exists($cacheDir)) {
                    Storage::makeDirectory($cacheDir);
                }
                Storage::put($cacheDir . '/' . $cacheKey . '.m3u8', $body);

                $body = $this->rewriteM3u8($body, $camera->id);

                return response($body, 200, [
                    'Content-Type' => 'application/vnd.apple.mpegurl',
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                ]);
            }

            if ($isTs) {
                if (! Storage::exists($cacheDir)) {
                    Storage::makeDirectory($cacheDir);
                }
                Storage::put($cacheDir . '/' . $cacheKey . '.ts', $body);

                return response($body, 200, [
                    'Content-Type' => $contentType,
                    'Cache-Control' => 'public, max-age=' . self::TS_CACHE_TTL,
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }

            return response($body, 200, [
                'Content-Type' => $contentType,
                'Cache-Control' => 'no-cache',
            ]);
        } catch (\Exception $e) {
            return response('', 500);
        }
    }

    private function rewriteM3u8(string $body, string $cameraId): string
    {
        $lines = explode("\n", $body);
        foreach ($lines as &$line) {
            $line = trim($line);
            if ($line && ! str_starts_with($line, '#') && ! str_starts_with($line, 'http')) {
                $line = url('/api/proxy/stream/' . $cameraId . '/' . $line);
            } elseif ($line && ! str_starts_with($line, '#') && str_starts_with($line, 'http')) {
                $relative = basename(parse_url($line, PHP_URL_PATH));
                $line = url('/api/proxy/stream/' . $cameraId . '/' . $relative);
            }
        }

        return implode("\n", $lines);
    }
}
