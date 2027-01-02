<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionHardeningTest extends TestCase
{
    use RefreshDatabase;

    /** Halaman internal ringan yang hanya butuh login + salah satu peran internal. */
    private function halamanInternal(): string
    {
        return route('notifikasi.index');
    }

    private function makeUser(string $role = 'ormawa'): User
    {
        return User::factory()->denganOrmawa()->create([
            'role' => $role,
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * Login sebagai $user lalu kembalikan hash password yang tersimpan di sesinya,
     * yaitu "sidik jari" sesi perangkat tersebut.
     */
    private function sidikJariSesi(User $user): string
    {
        $this->actingAs($user)->get($this->halamanInternal())->assertOk();

        $hash = session('password_hash_web');
        $this->assertNotEmpty($hash);

        return $hash;
    }

    /** Simulasikan perangkat lain yang masih membawa sesi lama milik $user. */
    private function requestDariSesiLama(User $user, string $sidikJari)
    {
        return $this->actingAs($user->fresh())
            ->withSession(['password_hash_web' => $sidikJari])
            ->get($this->halamanInternal());
    }

    public function test_ganti_password_sendiri_mencabut_sesi_lain_tetapi_sesi_aktif_tetap_valid(): void
    {
        $user = $this->makeUser();
        $lama = $this->sidikJariSesi($user);

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertSessionHas('success')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));

        // Sesi yang sedang dipakai tetap valid (tidak ter-logout sendiri)
        $this->get($this->halamanInternal())->assertOk();
        $this->assertNotSame($lama, session('password_hash_web'));

        // Perangkat lain yang membawa sesi lama ditolak
        $this->requestDariSesiLama($user, $lama)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_kontrol_sesi_lama_masih_valid_selama_password_tidak_berubah(): void
    {
        $user = $this->makeUser();
        $lama = $this->sidikJariSesi($user);

        $this->requestDariSesiLama($user, $lama)->assertOk();
        $this->assertAuthenticated();
    }

    public function test_reset_password_oleh_keuangan_mencabut_sesi_lama_pengguna(): void
    {
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser();
        $lama = $this->sidikJariSesi($target);

        $this->actingAs($admin)
            ->post(route('users.reset-password', $target))
            ->assertSessionHas('success');

        $this->requestDariSesiLama($target, $lama)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_mengubah_password_lewat_edit_pengguna_mencabut_sesi_lama(): void
    {
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser();
        $lama = $this->sidikJariSesi($target);

        $this->actingAs($admin)->put(route('users.update', $target), [
            'nama' => $target->nama,
            'email' => $target->email,
            'password' => 'EstafetBaru2027',
            'role' => 'ormawa',
            'id_ormawa' => $target->id_ormawa,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('EstafetBaru2027', $target->fresh()->password));
        $this->requestDariSesiLama($target, $lama)->assertRedirect(route('login'));
    }

    public function test_edit_pengguna_tanpa_ganti_password_tidak_mencabut_sesi(): void
    {
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser();
        $lama = $this->sidikJariSesi($target);
        $tokenLama = $target->fresh()->remember_token;

        $this->actingAs($admin)->put(route('users.update', $target), [
            'nama' => 'Nama Diubah',
            'email' => $target->email,
            'role' => 'ormawa',
            'id_ormawa' => $target->id_ormawa,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Diubah', $target->fresh()->nama);
        $this->assertSame($tokenLama, $target->fresh()->remember_token);
        $this->requestDariSesiLama($target, $lama)->assertOk();
    }

    public function test_remember_token_diputar_saat_reset_dan_saat_admin_ganti_password(): void
    {
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser();

        $awal = $target->fresh()->remember_token;
        $this->actingAs($admin)->post(route('users.reset-password', $target));
        $setelahReset = $target->fresh()->remember_token;
        $this->assertNotSame($awal, $setelahReset);
        $this->assertSame(60, strlen($setelahReset));

        $this->actingAs($admin)->put(route('users.update', $target), [
            'nama' => $target->nama,
            'email' => $target->email,
            'password' => 'PasswordLain456',
            'role' => 'ormawa',
            'id_ormawa' => $target->id_ormawa,
        ]);
        $this->assertNotSame($setelahReset, $target->fresh()->remember_token);
    }
}
