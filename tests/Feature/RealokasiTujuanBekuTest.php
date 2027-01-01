<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Realokasi;
use App\Models\User;
use App\Services\RealokasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RealokasiTujuanBekuTest extends TestCase
{
    use RefreshDatabase;

    private User $dpm;

    private User $kemahasiswaan;

    private Realokasi $draf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->dpm = User::where('role', 'dpm')->firstOrFail();
        $this->kemahasiswaan = User::where('role', 'kemahasiswaan')->firstOrFail();
        $this->draf = Realokasi::where('status_realokasi', 'draf')->firstOrFail();
    }

    public function test_draf_tidak_bisa_disetujui_bila_penerima_sudah_dibekukan(): void
    {
        $this->bekukanPenerima();

        try {
            app(RealokasiService::class)->validasiDraf($this->draf, $this->kemahasiswaan, 'disetujui');
            $this->fail('Draf ke anggaran beku seharusnya tidak bisa disetujui.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_anggaran_tujuan', $e->errors());
        }

        $this->assertSame('draf', $this->draf->fresh()->status_realokasi);
    }

    public function test_draf_masih_bisa_ditolak_bila_penerima_sudah_dibekukan(): void
    {
        $this->bekukanPenerima();

        app(RealokasiService::class)->validasiDraf($this->draf, $this->kemahasiswaan, 'ditolak', 'Penerima sudah beku.');

        $this->assertSame('ditolak', $this->draf->fresh()->status_realokasi);
    }

    public function test_eksekusi_ke_anggaran_beku_dibatalkan_tanpa_memindahkan_saldo(): void
    {
        $this->setujui();
        $this->bekukanPenerima();

        $this->assertEksekusiDibatalkan();
    }

    public function test_eksekusi_ke_ormawa_nonaktif_dibatalkan_tanpa_memindahkan_saldo(): void
    {
        $this->setujui();
        $this->draf->anggaranTujuan->ormawa->update(['status_aktif' => false]);

        $this->assertEksekusiDibatalkan();
    }

    private function setujui(): void
    {
        app(RealokasiService::class)->validasiDraf($this->draf, $this->kemahasiswaan, 'disetujui');
    }

    private function bekukanPenerima(): void
    {
        Anggaran::findOrFail($this->draf->id_anggaran_tujuan)->update(['status_anggaran' => 'dibekukan']);
    }

    private function assertEksekusiDibatalkan(): void
    {
        $asal = Anggaran::findOrFail($this->draf->id_anggaran_asal)->saldo_tersedia;
        $tujuan = Anggaran::findOrFail($this->draf->id_anggaran_tujuan)->saldo_tersedia;

        $this->actingAs($this->dpm)
            ->post(route('realokasi.eksekusi', $this->draf))
            ->assertSessionHasErrors('id_anggaran_tujuan');

        $this->assertSame($asal, Anggaran::findOrFail($this->draf->id_anggaran_asal)->saldo_tersedia);
        $this->assertSame($tujuan, Anggaran::findOrFail($this->draf->id_anggaran_tujuan)->saldo_tersedia);
        $this->assertSame('ditolak', $this->draf->fresh()->status_realokasi);
        $this->assertStringContainsString('Dibatalkan sistem', $this->draf->fresh()->catatan_validator);
        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $this->dpm->id_user,
            'judul' => 'Realokasi Dibatalkan Sistem',
        ]);
    }
}
