<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Menjaga template environment agar tidak "melenceng" dari baseline keamanan.
 */
class EnvTemplatesTest extends TestCase
{
    /** @return array<string, string> */
    private function parse(string $file): array
    {
        $values = [];
        foreach (file(base_path($file), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $values[trim($key)] = trim($value, " \t\"'");
        }

        return $values;
    }

    /**
     * Semua nama kunci di sebuah template, termasuk yang sengaja dikomentari (# KEY=nilai).
     *
     * @return list<string>
     */
    private function keys(string $file): array
    {
        $keys = [];
        foreach (file(base_path($file), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = ltrim(trim($line), "# \t");
            if (preg_match('/^([A-Z][A-Z0-9_]*)=/', $line, $m)) {
                $keys[] = $m[1];
            }
        }

        return array_values(array_unique($keys));
    }

    public function test_template_production_memakai_baseline_keamanan(): void
    {
        $env = $this->parse('.env.production.example');

        $this->assertSame('production', $env['APP_ENV']);
        $this->assertSame('false', $env['APP_DEBUG']);
        $this->assertStringStartsWith('https://', $env['APP_URL']);
        $this->assertSame('mysql', $env['DB_CONNECTION']);
        $this->assertSame('true', $env['SESSION_ENCRYPT']);
        $this->assertSame('true', $env['SESSION_SECURE_COOKIE']);
        $this->assertSame('info', $env['LOG_LEVEL']);
        $this->assertNotSame('', $env['LOGIN_MAX_ATTEMPTS']);
    }

    public function test_template_production_tidak_berisi_rahasia_nyata(): void
    {
        $env = $this->parse('.env.production.example');

        $this->assertSame('', $env['APP_KEY']);
        $this->assertStringStartsWith('GANTI_', $env['DB_PASSWORD']);
        $this->assertStringStartsWith('GANTI_', $env['DB_USERNAME']);
    }

    public function test_template_lokal_mengenkripsi_session(): void
    {
        $this->assertSame('true', $this->parse('.env.example')['SESSION_ENCRYPT']);
    }

    public function test_kunci_env_penting_template_production_tercakup_di_template_lokal(): void
    {
        // Setiap kunci non-rahasia di template production harus dikenal oleh template lokal
        // atau oleh konfigurasi aplikasi, sehingga tidak ada kunci salah ketik.
        $known = array_merge(
            $this->keys('.env.example'),
            ['LOGIN_MAX_ATTEMPTS', 'LOGIN_IP_MAX_ATTEMPTS', 'LOGIN_DECAY_SECONDS',
                'SECURITY_HEADERS_ENABLED', 'SECURITY_HSTS_MAX_AGE', 'SESSION_SECURE_COOKIE',
                'SESSION_SAME_SITE', 'LOG_DAILY_DAYS', 'TRUSTED_PROXIES'],
        );

        foreach ($this->keys('.env.production.example') as $key) {
            $this->assertContains($key, $known, "Kunci {$key} di template production tidak dikenal.");
        }
    }
}
