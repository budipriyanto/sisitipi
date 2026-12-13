<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Services\VendorStreamService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class StreamProxyController extends Controller
{
    private const CACHE_DIR = 'stream-cache';

    private const TS_CACHE_TTL = 3600;

    private const M3U8_CACHE_TTL = 5;

    public function __invoke(Request $request, Camera $camera, string $path = '')
    {
        $vendor = app(VendorStreamService::class);

        if ($camera->type === 'URL'
            && ($vendor->isPlayerUrl($camera->url) || trim((string) $camera->stream_id) === '')
            && ! $this->ensureVendorStream($camera, $vendor)) {
            return $this->streamError(503, 'pending');
        }

        $url = $camera->url;

        if ($path) {
            $base = dirname($url);
            $url = rtrim($base, '/').'/'.$path;
        }

        $isM3u8 = str_ends_with($url, '.m3u8') || str_contains($url, '.m3u8?');
        $isTs = str_ends_with($url, '.ts') || str_contains($url, '.ts?');

        $cacheKey = md5($url);
        $cacheDir = self::CACHE_DIR.'/'.$camera->id;

        if ($isTs) {
            $cachePath = $cacheDir.'/'.$cacheKey.'.ts';
            if (Storage::exists($cachePath)) {
                $cachedAt = Storage::lastModified($cachePath);
                if (time() - $cachedAt < self::TS_CACHE_TTL) {
                    return response(Storage::get($cachePath), 200, [
                        'Content-Type' => 'video/mp2t',
                        'Cache-Control' => 'public, max-age='.self::TS_CACHE_TTL,
                        'Access-Control-Allow-Origin' => '*',
                    ]);
                }
            }
        }

        if ($isM3u8) {
            $cachePath = $cacheDir.'/'.$cacheKey.'.m3u8';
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
                ->connectTimeout(4)
                ->withoutVerifying()
                ->retry($isM3u8 ? 2 : 1, 200, null, false)
                ->get($url);

            if (! $response->ok() && $isM3u8 && $camera->type === 'URL'
                && $camera->stream_token && $this->ensureVendorStream($camera, $vendor)) {
                $url = $camera->url;
                if ($path) {
                    $url = rtrim(dirname($url), '/').'/'.$path;
                }

                $response = Http::timeout(10)
                    ->connectTimeout(4)
                    ->withoutVerifying()
                    ->get($url);
            }

            $contentType = $response->header('Content-Type') ?? 'application/octet-stream';

            if (! $response->ok()) {
                $status = $response->status() === 404 ? 404 : 502;

                return $this->streamError($status, 'upstream_'.$response->status());
            }

            $body = $response->body();

            if ($isM3u8) {
                if (! Storage::exists($cacheDir)) {
                    Storage::makeDirectory($cacheDir);
                }
                Storage::put($cacheDir.'/'.$cacheKey.'.m3u8', $body);

                $body = $this->rewriteM3u8($body, $camera->id);

                return response($body, 200, [
                    'Content-Type' => 'application/vnd.apple.mpegurl',
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'X-Stream-Status' => 'ok',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }

            if ($isTs) {
                if (! Storage::exists($cacheDir)) {
                    Storage::makeDirectory($cacheDir);
                }
                Storage::put($cacheDir.'/'.$cacheKey.'.ts', $body);

                return response($body, 200, [
                    'Content-Type' => $contentType,
                    'Cache-Control' => 'public, max-age='.self::TS_CACHE_TTL,
                    'X-Stream-Status' => 'ok',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }

            return response($body, 200, [
                'Content-Type' => $contentType,
                'Cache-Control' => 'no-cache',
                'X-Stream-Status' => 'ok',
            ]);
        } catch (\Throwable $e) {
            return $this->streamError(504, 'unreachable');
        }
    }

    private function ensureVendorStream(Camera $camera, VendorStreamService $vendor): bool
    {
        if (! $camera->stream_token) {
            return false;
        }

        $throttleKey = 'vendor-proxy-start:'.$camera->id;

        if (Cache::has($throttleKey)) {
            return false;
        }

        Cache::put($throttleKey, true, 10);

        $resolved = $vendor->start((string) $camera->stream_token);

        if (! $resolved) {
            return false;
        }

        $camera->url = $resolved['hls_url'];
        $camera->stream_id = $resolved['stream_id'];
        $camera->saveQuietly();

        Cache::forget('vendor-open:'.$camera->id);

        return true;
    }

    private function streamError(int $status, string $reason): Response
    {
        return response('', $status, [
            'X-Stream-Status' => 'error',
            'X-Stream-Error' => $reason,
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    private function rewriteM3u8(string $body, string $cameraId): string
    {
        $lines = explode("\n", $body);
        foreach ($lines as &$line) {
            $line = trim($line);
            if ($line && ! str_starts_with($line, '#') && ! str_starts_with($line, 'http')) {
                $line = url('/api/proxy/stream/'.$cameraId.'/'.$line);
            } elseif ($line && ! str_starts_with($line, '#') && str_starts_with($line, 'http')) {
                $relative = basename(parse_url($line, PHP_URL_PATH));
                $line = url('/api/proxy/stream/'.$cameraId.'/'.$relative);
            }
        }

        return implode("\n", $lines);
    }
}
