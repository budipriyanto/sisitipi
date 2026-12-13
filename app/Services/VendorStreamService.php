<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class VendorStreamService
{
    public function base(): string
    {
        return rtrim((string) config('cameras.vendor_103_base', 'http://103.222.254.180:2881'), '/');
    }

    public function isVendorUrl(?string $url): bool
    {
        if (! $url) {
            return false;
        }

        $target = parse_url($url);
        $base = parse_url($this->base());

        if (! $target || ! $base || empty($target['host']) || empty($base['host'])) {
            return false;
        }

        return strcasecmp($target['host'], $base['host']) === 0
            && (int) ($target['port'] ?? $this->defaultPort($target)) === (int) ($base['port'] ?? $this->defaultPort($base));
    }

    /**
     * Whether the URL is the vendor HTML player page (/livestream/iOS/{token}).
     */
    public function isPlayerUrl(?string $url): bool
    {
        return $this->extractToken($url) !== null;
    }

    public function extractToken(?string $url): ?string
    {
        if (! $this->isVendorUrl($url)) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        if (! preg_match('#/livestream/iOS/([^/]+)/?$#', $path, $matches)) {
            return null;
        }

        $token = trim($matches[1]);

        return $token !== '' ? $token : null;
    }

    public function isVendorStreamUrl(?string $url): bool
    {
        if (! $this->isVendorUrl($url)) {
            return false;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        return (bool) preg_match('#/static/hls/([^/]+)/#', $path);
    }

    public function streamIdFromUrl(?string $url): ?string
    {
        if (! $this->isVendorUrl($url)) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        return preg_match('#/static/hls/([^/]+)/#', $path, $matches) ? $matches[1] : null;
    }

    /**
     * Start (or refresh) the vendor stream for a token.
     *
     * @return array{ok: bool, stream_id: string, hls_url: string, token: string}|null
     */
    public function start(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->timeout(6)
                ->connectTimeout(3)
                ->get($this->base().'/start-stream/'.rawurlencode($token));

            $data = $response->json();
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($data) || empty($data['ok'])) {
            return null;
        }

        $streamId = isset($data['stream_id']) ? trim((string) $data['stream_id']) : '';
        $hlsUrl = isset($data['hls_url']) ? trim((string) $data['hls_url']) : '';

        if ($streamId === '' || $hlsUrl === '') {
            return null;
        }

        return [
            'ok' => true,
            'stream_id' => $streamId,
            'hls_url' => $this->absolute($hlsUrl),
            'token' => $token,
        ];
    }

    public function ready(string $streamId): bool
    {
        if (trim($streamId) === '') {
            return false;
        }

        try {
            $data = Http::acceptJson()
                ->timeout(6)
                ->connectTimeout(3)
                ->get($this->base().'/stream-ready/'.rawurlencode($streamId))
                ->json();
        } catch (\Throwable) {
            return false;
        }

        return is_array($data) && ! empty($data['ready']);
    }

    public function open(string $streamId): bool
    {
        return $this->withoutContent('post', '/open/'.rawurlencode(trim($streamId)));
    }

    public function ping(string $streamId): bool
    {
        return $this->withoutContent('get', '/ping/'.rawurlencode(trim($streamId)));
    }

    private function withoutContent(string $method, string $path): bool
    {
        try {
            $response = Http::acceptJson()
                ->timeout(6)
                ->connectTimeout(3)
                ->{$method}($this->base().$path);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function absolute(string $url): string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return $this->base().'/'.ltrim($url, '/');
    }

    private function defaultPort(array $parts): int
    {
        return ($parts['scheme'] ?? 'http') === 'https' ? 443 : 80;
    }
}
