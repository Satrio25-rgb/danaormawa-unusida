<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Daftar proxy tepercaya (TRUSTED_PROXIES) menentukan apakah header X-Forwarded-*
 * dipercaya. Ini krusial bagi pembatas login per-IP: tanpa proxy tepercaya di
 * belakang reverse proxy, semua pengguna terlihat berasal dari satu IP.
 */
class TrustedProxiesTest extends TestCase
{
    private const PROXY_IP = '10.0.0.5';

    private const CLIENT_IP = '203.0.113.9';

    protected function setUp(): void
    {
        parent::setUp();

        TrustProxies::flushState();

        Route::get('/_tes-ip', fn (Request $request) => $request->ip().'|'.($request->isSecure() ? 'https' : 'http'));
    }

    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    private function konfigurasi(string $nilai): void
    {
        config(['security.trusted_proxies' => $nilai]);

        (new AppServiceProvider($this->app))->boot();
    }

    private function lewatProxy(string $remoteAddr = self::PROXY_IP): string
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $remoteAddr])
            ->withHeaders([
                'X-Forwarded-For' => self::CLIENT_IP,
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('/_tes-ip')
            ->getContent();
    }

    public function test_bawaan_tidak_mempercayai_header_forwarded(): void
    {
        $this->assertSame('', (string) config('security.trusted_proxies'));

        $this->assertSame(self::PROXY_IP.'|http', $this->lewatProxy());
    }

    public function test_proxy_terdaftar_membuat_ip_klien_dan_skema_terbaca(): void
    {
        $this->konfigurasi(self::PROXY_IP);

        $this->assertSame(self::CLIENT_IP.'|https', $this->lewatProxy());
    }

    public function test_daftar_cidr_dipisah_koma_didukung(): void
    {
        $this->konfigurasi('127.0.0.1, 10.0.0.0/8');

        $this->assertSame(self::CLIENT_IP.'|https', $this->lewatProxy());
    }

    public function test_sumber_di_luar_daftar_tidak_dipercaya(): void
    {
        $this->konfigurasi('10.0.0.0/8');

        // Penyerang yang menjangkau aplikasi langsung tidak boleh bisa memalsukan IP lewat header.
        $this->assertSame('198.51.100.7|http', $this->lewatProxy('198.51.100.7'));
    }

    public function test_bintang_mempercayai_semua_sumber(): void
    {
        $this->konfigurasi('*');

        $this->assertSame(self::CLIENT_IP.'|https', $this->lewatProxy('198.51.100.7'));
    }
}
