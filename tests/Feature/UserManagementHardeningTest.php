<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class UserManagementHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $attributes = []): User
    {
        $factory = User::factory();

        if ($role === 'ormawa') {
            $factory = $factory->denganOrmawa();
        }

        return $factory->create(array_merge([
            'role' => $role,
            'password' => Hash::make('password'),
        ], $attributes));
    }

    /** Payload edit pengguna yang valid untuk $user dengan peran $role. */
    private function editPayload(User $user, string $role, array $extra = []): array
    {
        return array_merge([
            'nama' => $user->nama,
            'email' => $user->email,
            'role' => $role,
            'id_ormawa' => User::factory()->denganOrmawa()->make()->id_ormawa,
        ], $extra);
    }

    // ------------------------------------------------ penjaga Biro Keuangan terakhir

    public function test_akun_keuangan_terakhir_tidak_dapat_diubah_ke_peran_lain(): void
    {
        $keuangan = $this->makeUser('keuangan');

        $this->actingAs($keuangan)
            ->put(route('users.update', $keuangan), $this->editPayload($keuangan, 'ormawa'))
            ->assertSessionHasErrors('role');

        $this->assertSame('keuangan', $keuangan->fresh()->role);
    }

    public function test_akun_keuangan_terakhir_tetap_boleh_diedit_selama_perannya_sama(): void
    {
        $keuangan = $this->makeUser('keuangan');

        $this->actingAs($keuangan)
            ->put(route('users.update', $keuangan), $this->editPayload($keuangan, 'keuangan', ['nama' => 'Biro Keuangan Baru']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Biro Keuangan Baru', $keuangan->fresh()->nama);
    }

    public function test_keuangan_boleh_diubah_perannya_bila_ada_akun_keuangan_lain(): void
    {
        $lama = $this->makeUser('keuangan');
        $baru = $this->makeUser('keuangan');

        // Estafet: akun lama diturunkan setelah akun keuangan lain tersedia
        $this->actingAs($baru)
            ->put(route('users.update', $lama), $this->editPayload($lama, 'ormawa'))
            ->assertSessionHasNoErrors();

        $this->assertSame('ormawa', $lama->fresh()->role);
    }

    public function test_pengguna_non_keuangan_tidak_terpengaruh_penjaga(): void
    {
        $keuangan = $this->makeUser('keuangan');
        $dpm = $this->makeUser('dpm');

        $this->actingAs($keuangan)
            ->put(route('users.update', $dpm), $this->editPayload($dpm, 'kemahasiswaan'))
            ->assertSessionHasNoErrors();

        $this->assertSame('kemahasiswaan', $dpm->fresh()->role);
    }

    // ------------------------------------------------------- log aktivitas admin

    public function test_reset_password_dicatat_di_log_tanpa_password_sementara(): void
    {
        Log::spy();
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser('ormawa');

        $this->actingAs($admin)->post(route('users.reset-password', $target))->assertSessionHas('success');

        Log::shouldHaveReceived('info')->once()->withArgs(function (string $pesan, array $konteks) use ($admin, $target): bool {
            return $pesan === 'admin.user.password_reset'
                && $konteks['actor_id'] === $admin->id_user
                && $konteks['target_id'] === $target->id_user
                && ! str_contains(json_encode($konteks), 'Unusida-');
        });
    }

    public function test_pembuatan_akun_dicatat_di_log_tanpa_password(): void
    {
        Log::spy();
        $admin = $this->makeUser('keuangan');

        $this->actingAs($admin)->post(route('users.store'), [
            'nama' => 'Pengurus Baru',
            'email' => 'pengurusbaru@unusida.ac.id',
            'password' => 'RahasiaSekali123',
            'role' => 'ormawa',
            'id_ormawa' => User::factory()->denganOrmawa()->make()->id_ormawa,
        ])->assertSessionHasNoErrors();

        $dibuat = User::where('email', 'pengurusbaru@unusida.ac.id')->firstOrFail();

        Log::shouldHaveReceived('info')->once()->withArgs(function (string $pesan, array $konteks) use ($admin, $dibuat): bool {
            return $pesan === 'admin.user.created'
                && $konteks['actor_id'] === $admin->id_user
                && $konteks['target_id'] === $dibuat->id_user
                && $konteks['role'] === 'ormawa'
                && ! str_contains(json_encode($konteks), 'RahasiaSekali123');
        });
    }

    public function test_perubahan_peran_dan_password_dicatat_tanpa_membocorkan_nilainya(): void
    {
        Log::spy();
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser('ormawa');

        $this->actingAs($admin)
            ->put(route('users.update', $target), $this->editPayload($target, 'dpm', ['password' => 'PasswordBaruRahasia9']))
            ->assertSessionHasNoErrors();

        Log::shouldHaveReceived('info')->once()->withArgs(function (string $pesan, array $konteks) use ($target): bool {
            return $pesan === 'admin.user.updated'
                && $konteks['target_id'] === $target->id_user
                && $konteks['role_from'] === 'ormawa'
                && $konteks['role_to'] === 'dpm'
                && $konteks['password_changed'] === true
                && in_array('role', $konteks['changed_fields'], true)
                && ! in_array('password', $konteks['changed_fields'], true)
                && ! str_contains(json_encode($konteks), 'PasswordBaruRahasia9');
        });
    }

    public function test_edit_tanpa_password_dicatat_sebagai_password_tidak_berubah(): void
    {
        Log::spy();
        $admin = $this->makeUser('keuangan');
        $target = $this->makeUser('ormawa');

        $this->actingAs($admin)
            ->put(route('users.update', $target), $this->editPayload($target, 'ormawa', ['nama' => 'Nama Lain']))
            ->assertSessionHasNoErrors();

        Log::shouldHaveReceived('info')->once()->withArgs(
            fn (string $pesan, array $konteks): bool => $pesan === 'admin.user.updated'
                && $konteks['password_changed'] === false
                && $konteks['changed_fields'] === ['nama']
        );
    }
}
