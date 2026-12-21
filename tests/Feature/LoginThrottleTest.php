<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'password';

    private function makeUser(string $email = 'tester@unusida.ac.id'): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => 'keuangan',
            'password' => bcrypt(self::PASSWORD),
        ]);
    }

    private function attempt(string $email, string $password, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login.submit'), ['email' => $email, 'password' => $password]);
    }

    private function failTimes(int $times, string $email = 'tester@unusida.ac.id', string $ip = '10.0.0.1'): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->attempt($email, 'salah-password', $ip)->assertSessionHasErrors('email');
        }
    }

    public function test_login_dikunci_setelah_batas_gagal_walau_password_benar(): void
    {
        $this->makeUser();

        $this->failTimes(5);

        // Percobaan ke-6 dengan password BENAR tetap ditolak selama dikunci
        $response = $this->attempt('tester@unusida.ac.id', self::PASSWORD);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_pesan_gagal_biasa_tidak_berubah_sebelum_batas_tercapai(): void
    {
        $this->makeUser();

        $this->attempt('tester@unusida.ac.id', 'salah-password')
            ->assertSessionHasErrors(['email' => 'Email resmi kampus atau password tidak sesuai.']);
    }

    public function test_variasi_huruf_dan_spasi_email_tidak_menghindari_penguncian(): void
    {
        $this->makeUser();

        foreach (['Tester@UNUSIDA.ac.id', ' tester@unusida.ac.id ', 'TESTER@unusida.AC.id', 'tester@unusida.ac.id', 'Tester@unusida.ac.id'] as $variant) {
            $this->attempt($variant, 'salah-password')->assertSessionHasErrors('email');
        }

        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_login_sukses_mereset_penghitung_akun_tersebut(): void
    {
        $this->makeUser();

        $this->failTimes(4);
        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->post(route('logout'));
        $this->assertGuest();

        // Penghitung kembali nol: empat gagal lagi masih belum terkunci, lalu sukses
        $this->failTimes(4);
        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_akun_lain_dari_ip_yang_sama_tidak_ikut_terkunci_oleh_batas_email(): void
    {
        $this->makeUser();
        $this->makeUser('lain@unusida.ac.id');

        $this->failTimes(5);

        $this->attempt('lain@unusida.ac.id', self::PASSWORD)->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_batas_per_ip_menahan_password_spraying_ke_banyak_akun(): void
    {
        config(['auth.login_throttle.ip_max_attempts' => 3]);

        $this->makeUser('satu@unusida.ac.id');
        $this->makeUser('dua@unusida.ac.id');
        $this->makeUser('tiga@unusida.ac.id');
        $this->makeUser('empat@unusida.ac.id');

        // Tiga akun berbeda dari satu IP, masing-masing gagal sekali
        foreach (['satu', 'dua', 'tiga'] as $nama) {
            $this->attempt("{$nama}@unusida.ac.id", 'salah-password')->assertSessionHasErrors('email');
        }

        // Akun keempat dengan password benar tetap ditolak karena IP sudah melewati batas
        $this->attempt('empat@unusida.ac.id', self::PASSWORD)->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
        $this->assertGuest();

        // IP lain tidak terpengaruh
        $this->attempt('empat@unusida.ac.id', self::PASSWORD, '10.0.0.99')->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_penguncian_berakhir_setelah_masa_tunggu(): void
    {
        $this->makeUser();

        $this->failTimes(5);
        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(301)->seconds();

        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_percobaan_saat_terkunci_tidak_memperpanjang_masa_kunci(): void
    {
        $this->makeUser();

        $this->failTimes(5);

        // Terus mencoba di tengah masa kunci tidak boleh menggeser waktu berakhirnya
        $this->travel(200)->seconds();
        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertSessionHasErrors('email');

        $this->travel(101)->seconds(); // total 301 detik sejak kegagalan pertama

        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_batas_dapat_dikonfigurasi(): void
    {
        config(['auth.login_throttle.max_attempts' => 2]);
        $this->makeUser();

        $this->failTimes(2);

        $this->attempt('tester@unusida.ac.id', self::PASSWORD)->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
