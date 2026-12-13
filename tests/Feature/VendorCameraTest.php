<?php

namespace Tests\Feature;

use App\Models\Camera;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VendorCameraTest extends TestCase
{
    use RefreshDatabase;

    private function vendorUrl(string $token = 'TOKEN123'): string
    {
        return 'http://103.222.254.180:2881/livestream/iOS/'.$token;
    }

    private function fakeStart(array $stream = []): void
    {
        Http::fake([
            '*start-stream*' => Http::response($stream ?: [
                'ok' => true,
                'stream_id' => 'abc123',
                'hls_url' => '/static/hls/abc123/index.m3u8',
            ]),
        ]);
    }

    public function test_store_vendor_url_resolves_to_m3u8(): void
    {
        $this->fakeStart();

        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/cameras', [
            'name' => 'Vendor Cam',
            'type' => 'URL',
            'url' => $this->vendorUrl(),
        ]);

        $response->assertCreated();

        $camera = Camera::firstOrFail();

        $this->assertSame('URL', $camera->type);
        $this->assertSame('http://103.222.254.180:2881/static/hls/abc123/index.m3u8', $camera->url);
        $this->assertSame('TOKEN123', $camera->stream_token);
        $this->assertSame('abc123', $camera->stream_id);
        $this->assertSame('ONLINE', $camera->status);

        $this->assertArrayNotHasKey('stream_token', $response->json());
        $this->assertSame($this->vendorUrl(), $response->json('stream_source_url'));
    }

    public function test_store_vendor_url_is_saved_pending_when_vendor_fails(): void
    {
        $this->fakeStart(['ok' => false]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/cameras', [
            'name' => 'Vendor Pending',
            'type' => 'URL',
            'url' => $this->vendorUrl('TOKENDOWN'),
        ]);

        $response->assertCreated();

        $camera = Camera::firstOrFail();

        $this->assertSame('OFFLINE', $camera->status);
        $this->assertSame($this->vendorUrl('TOKENDOWN'), $camera->url);
        $this->assertSame('TOKENDOWN', $camera->stream_token);
        $this->assertNull($camera->stream_id);
        $this->assertNull($camera->ping_url);
    }

    public function test_store_vendor_url_with_invalid_format_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/cameras', [
            'name' => 'Bad Vendor',
            'type' => 'URL',
            'url' => 'https://example.com/not-a-vendor-link',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('url');
        $this->assertDatabaseCount('cameras', 0);
    }

    public function test_keepalive_starts_opens_and_pings_vendor_stream(): void
    {
        Http::fake([
            '*stream-ready*' => Http::response(['ready' => true]),
            '*start-stream*' => Http::response([
                'ok' => true,
                'stream_id' => 'abc123',
                'hls_url' => '/static/hls/abc123/index.m3u8',
            ]),
            '*/open/*' => Http::response('', 204),
            '*/ping/*' => Http::response('', 204),
        ]);

        $user = User::factory()->create();

        $camera = Camera::create([
            'name' => 'Vendor Live',
            'type' => 'URL',
            'url' => $this->vendorUrl(),
            'stream_token' => 'TOKEN123',
            'status' => 'OFFLINE',
            'user_id' => $user->id,
        ]);

        $this->artisan('cameras:vendor-keepalive')->assertSuccessful();

        $camera->refresh();

        $this->assertSame('http://103.222.254.180:2881/static/hls/abc123/index.m3u8', $camera->url);
        $this->assertSame('abc123', $camera->stream_id);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/open/abc123') && $request->method() === 'POST');
        Http::assertSent(fn ($request) => str_contains($request->url(), '/ping/abc123') && $request->method() === 'GET');
    }
}
