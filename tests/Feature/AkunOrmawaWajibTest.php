<?php

namespace Tests\Feature;

use App\Models\Ormawa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunOrmawaWajibTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'keuangan']);
    }

    private function payload(string $role, array $extra = []): array
    {
        return array_merge([
            'nama' => 'Pengurus Baru',
            'email' => 'pengurusbaru@unusida.ac.id',
            'password' => 'RahasiaSekali123',
            'role' => $role,
        ], $extra);
    }

    public function test_akun_ormawa_tanpa_ormawa_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->post(route('users.store'), $this->payload('ormawa', ['id_ormawa' => '']))
            ->assertSessionHasErrors(['id_ormawa' => 'Pilih Ormawa untuk akun berperan Ormawa.']);

        $this->assertDatabaseMissing('users', ['email' => 'pengurusbaru@unusida.ac.id']);
    }

    public function test_akun_ormawa_dengan_ormawa_tersimpan(): void
    {
        $ormawa = Ormawa::create(['nama_ormawa' => 'UKM Robotika', 'jenis_ormawa' => 'UKM', 'status_aktif' => true]);

        $this->actingAs($this->admin())
            ->post(route('users.store'), $this->payload('ormawa', ['id_ormawa' => $ormawa->id_ormawa]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'pengurusbaru@unusida.ac.id', 'id_ormawa' => $ormawa->id_ormawa]);
    }

    public function test_peran_lain_boleh_tanpa_ormawa(): void
    {
        $this->actingAs($this->admin())
            ->post(route('users.store'), $this->payload('kemahasiswaan'))
            ->assertSessionHasNoErrors();
    }

    public function test_ubah_peran_menjadi_ormawa_tanpa_ormawa_ditolak(): void
    {
        $target = User::factory()->create(['role' => 'kemahasiswaan']);

        $this->actingAs($this->admin())
            ->put(route('users.update', $target), [
                'nama' => $target->nama,
                'email' => $target->email,
                'role' => 'ormawa',
            ])
            ->assertSessionHasErrors('id_ormawa');

        $this->assertSame('kemahasiswaan', $target->fresh()->role);
    }
}
