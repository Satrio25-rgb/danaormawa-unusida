<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Ormawa;
use App\Models\User;
use App\Services\AnggaranService;
use Carbon\Carbon;
use Database\Seeders\KategoriAnggaranSeeder;
use Database\Seeders\OrmawaAnggaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaOrmawaTest extends TestCase
{
    use RefreshDatabase;

    private Ormawa $ormawa;

    private User $keuangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $this->ormawa = Ormawa::where('jenis_ormawa', 'UKM')->firstOrFail();
        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();
    }

    public function test_keuangan_mengubah_nama_dan_jenis_tanpa_mengubah_pagu(): void
    {
        $pagu = Anggaran::where('id_ormawa', $this->ormawa->id_ormawa)->pluck('pagu_anggaran', 'id_anggaran');

        $this->actingAs($this->keuangan)
            ->put(route('ormawa.update', $this->ormawa), ['nama_ormawa' => 'UKM Nama Baru', 'jenis_ormawa' => 'HIMA'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['UKM Nama Baru', 'HIMA'], [$this->ormawa->fresh()->nama_ormawa, $this->ormawa->fresh()->jenis_ormawa]);
        $this->assertEquals($pagu, Anggaran::where('id_ormawa', $this->ormawa->id_ormawa)->pluck('pagu_anggaran', 'id_anggaran'));
    }

    public function test_nama_milik_ormawa_lain_ditolak_tetapi_nama_sendiri_boleh(): void
    {
        $lain = Ormawa::where('id_ormawa', '!=', $this->ormawa->id_ormawa)->firstOrFail();

        $this->actingAs($this->keuangan)
            ->put(route('ormawa.update', $this->ormawa), ['nama_ormawa' => $lain->nama_ormawa, 'jenis_ormawa' => 'UKM'])
            ->assertSessionHasErrors('nama_ormawa');

        $this->actingAs($this->keuangan)
            ->put(route('ormawa.update', $this->ormawa), ['nama_ormawa' => $this->ormawa->nama_ormawa, 'jenis_ormawa' => 'UKM'])
            ->assertSessionHasNoErrors();
    }

    public function test_jenis_di_luar_daftar_ditolak_kecuali_jenis_lama(): void
    {
        $this->actingAs($this->keuangan)
            ->put(route('ormawa.update', $this->ormawa), ['nama_ormawa' => 'X', 'jenis_ormawa' => 'Komunitas'])
            ->assertSessionHasErrors('jenis_ormawa');

        $this->ormawa->update(['jenis_ormawa' => 'Komunitas']);

        $this->actingAs($this->keuangan)
            ->put(route('ormawa.update', $this->ormawa), ['nama_ormawa' => 'X', 'jenis_ormawa' => 'Komunitas'])
            ->assertSessionHasNoErrors();
    }

    public function test_ormawa_nonaktif_tidak_mendapat_pagu_baru_dan_bisa_diaktifkan_lagi(): void
    {
        $this->actingAs($this->keuangan)
            ->post(route('ormawa.status', $this->ormawa), ['status_aktif' => 0]);
        // Kirim ganda tidak membalikkan status.
        $this->actingAs($this->keuangan)
            ->post(route('ormawa.status', $this->ormawa), ['status_aktif' => 0]);

        $this->assertFalse($this->ormawa->fresh()->status_aktif);

        app(AnggaranService::class)->generatePaguAwal('2030/2031', Carbon::parse('2030-09-01'), Carbon::parse('2031-08-31'));
        $this->assertDatabaseMissing('anggaran', ['id_ormawa' => $this->ormawa->id_ormawa, 'periode' => '2030/2031']);

        $this->actingAs($this->keuangan)->post(route('ormawa.status', $this->ormawa), ['status_aktif' => 1]);
        $this->assertTrue($this->ormawa->fresh()->status_aktif);
    }

    public function test_peran_lain_ditolak_dan_tidak_melihat_daftar_kelola(): void
    {
        foreach (['ormawa', 'dpm', 'kemahasiswaan'] as $role) {
            $user = User::where('role', $role)->firstOrFail();

            $this->actingAs($user)->put(route('ormawa.update', $this->ormawa), ['nama_ormawa' => 'X', 'jenis_ormawa' => 'UKM'])->assertForbidden();
            $this->actingAs($user)->post(route('ormawa.status', $this->ormawa), ['status_aktif' => 0])->assertForbidden();
            $this->actingAs($user)->get(route('anggaran.index'))->assertOk()->assertDontSee('Kelola Ormawa');
        }

        $this->actingAs($this->keuangan)->get(route('anggaran.index'))->assertOk()->assertSee('Kelola Ormawa');
        $this->assertTrue($this->ormawa->fresh()->status_aktif);
    }

    public function test_nama_berbahaya_di_escape_pada_atribut(): void
    {
        $this->ormawa->update(['nama_ormawa' => 'UKM "><script>x</script>']);

        $this->actingAs($this->keuangan)->get(route('anggaran.index'))
            ->assertOk()
            ->assertDontSee('"><script>x</script>', false);
    }
}
