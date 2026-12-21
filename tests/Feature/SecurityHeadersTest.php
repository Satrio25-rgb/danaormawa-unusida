<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_html_publik_membawa_header_pengaman_dan_csp(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
    }

    public function test_hsts_hanya_dikirim_pada_https(): void
    {
        // Permintaan HTTP biasa: tanpa HSTS
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');

        // Permintaan HTTPS: HSTS dikirim (URL harus berskema https, kalau tidak Symfony membuang flag HTTPS)
        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_hsts_dapat_dimatikan_lewat_konfigurasi(): void
    {
        // Kontrol: dengan konfigurasi bawaan, HTTPS memang mendapat HSTS
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');

        config(['security.hsts_max_age' => 0]);

        $this->get('https://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_halaman_pengguna_login_tidak_boleh_disimpan_cache(): void
    {
        $user = User::factory()->create(['role' => 'ormawa']);

        $response = $this->actingAs($user)->get(route('notifikasi.index'));

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_halaman_tamu_tidak_dipaksa_no_store(): void
    {
        $response = $this->get(route('login'));

        $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_respons_non_html_tidak_mendapat_csp_tetapi_tetap_nosniff(): void
    {
        // CSP ketat pada PDF dapat memblokir viewer bawaan browser, jadi hanya HTML yang diberi CSP.
        Route::middleware('web')->get('/_tes-pdf', fn () => response('%PDF-1.4', 200, [
            'Content-Type' => 'application/pdf',
        ]));

        $response = $this->get('/_tes-pdf');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_csp_dapat_dikosongkan_tanpa_mematikan_header_lain(): void
    {
        config(['security.csp' => '']);

        $response = $this->get(route('login'));

        $response->assertHeaderMissing('Content-Security-Policy');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_semua_header_dapat_dimatikan(): void
    {
        config(['security.headers_enabled' => false]);

        $response = $this->get(route('login'));

        $response->assertHeaderMissing('X-Content-Type-Options');
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_respons_error_403_tetap_membawa_header_pengaman(): void
    {
        $ormawa = User::factory()->create(['role' => 'ormawa']);

        $response = $this->actingAs($ormawa)->get(route('users.index'));

        $response->assertForbidden();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
