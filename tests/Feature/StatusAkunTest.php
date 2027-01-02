<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StatusAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'keuangan', 'email' => 'admin@unusida.ac.id']);
        $this->user = User::factory()->denganOrmawa()->create([
            'role' => 'ormawa',
            'email' => 'ormawa@unusida.ac.id',
            'password' => Hash::make('rahasia1'),
        ]);
    }

    public function test_akun_nonaktif_tidak_bisa_login_dan_bisa_diaktifkan_lagi(): void
    {
        $this->ubahStatus($this->user, false)->assertSessionHas('success');
        $this->assertFalse($this->user->fresh()->status_aktif);
        auth()->logout();
        $this->flushSession();

        $this->login('rahasia1')->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi Biro Keuangan.']);
        $this->assertGuest();
        $this->login('salah-sekali')->assertSessionHasErrors(['email' => 'Email resmi kampus atau password tidak sesuai.']);

        $this->ubahStatus($this->user, true);
        auth()->logout();
        $this->flushSession();

        $this->login('rahasia1')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_sesi_yang_sedang_berjalan_langsung_diputus(): void
    {
        $this->user->forceFill(['status_aktif' => false])->save();

        $this->actingAs($this->user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_tidak_bisa_menonaktifkan_diri_sendiri(): void
    {
        $this->ubahStatus($this->admin, false)->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->status_aktif);
    }

    public function test_akun_keuangan_nonaktif_tidak_dihitung_sebagai_cadangan(): void
    {
        User::factory()->create(['role' => 'keuangan'])->forceFill(['status_aktif' => false])->save();

        $this->actingAs($this->admin)
            ->put(route('users.update', $this->admin), ['nama' => 'A', 'email' => $this->admin->email, 'role' => 'ormawa', 'id_ormawa' => $this->user->id_ormawa])
            ->assertSessionHasErrors('role');
    }

    public function test_akun_nonaktif_tidak_dikirimi_notifikasi(): void
    {
        $this->user->forceFill(['status_aktif' => false])->save();

        app(NotifikasiService::class)->kirimKeRole('ormawa', 'Judul', 'Pesan');

        $this->assertDatabaseCount('notifikasi', 0);
    }

    public function test_admin_tidak_bisa_reset_password_akun_sendiri(): void
    {
        $lama = $this->admin->password;

        $this->actingAs($this->admin)
            ->post(route('users.reset-password', $this->admin))
            ->assertSessionHas('error');

        $this->assertSame($lama, $this->admin->fresh()->password);
    }

    public function test_hanya_keuangan_yang_bisa_mengubah_status(): void
    {
        $this->actingAs($this->user)
            ->post(route('users.status', $this->admin), ['status_aktif' => 0])
            ->assertForbidden();
    }

    public function test_setelah_reset_wajib_ganti_password(): void
    {
        $this->actingAs($this->admin)->post(route('users.reset-password', $this->user))->assertSessionHas('success');
        preg_match('/Unusida-[A-Z0-9]{6}/', session('success'), $cocok);
        auth()->logout();
        $this->flushSession();

        $this->login($cocok[0]);
        $this->get(route('dashboard'))->assertRedirect(route('password.wajib'));
        $this->get(route('proposal.index'))->assertRedirect(route('password.wajib'));
        $this->get(route('password.wajib'))->assertOk()->assertSee('Ganti password dulu');

        // Password sementara tidak boleh dipakai lagi sebagai password baru.
        $this->gantiPassword($cocok[0], $cocok[0])->assertSessionHasErrorsIn('passwordUpdate', 'password');
        $this->assertTrue($this->user->fresh()->wajib_ganti_password);

        $this->gantiPassword($cocok[0], 'password-baru')->assertRedirect(route('dashboard'));
        $this->assertFalse($this->user->fresh()->wajib_ganti_password);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_password_yang_diubah_admin_lewat_edit_juga_wajib_diganti(): void
    {
        $this->actingAs($this->admin)->put(route('users.update', $this->user), [
            'nama' => $this->user->nama,
            'email' => $this->user->email,
            'role' => 'ormawa',
            'id_ormawa' => $this->user->id_ormawa,
            'password' => 'dari-admin',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($this->user->fresh()->wajib_ganti_password);
    }

    private function ubahStatus(User $target, bool $aktif)
    {
        return $this->actingAs($this->admin)
            ->post(route('users.status', $target), ['status_aktif' => $aktif ? 1 : 0]);
    }

    private function login(string $password)
    {
        return $this->post(route('login.submit'), ['email' => $this->user->email, 'password' => $password]);
    }

    private function gantiPassword(string $lama, string $baru)
    {
        return $this->put(route('password.update'), [
            'current_password' => $lama,
            'password' => $baru,
            'password_confirmation' => $baru,
        ]);
    }
}
