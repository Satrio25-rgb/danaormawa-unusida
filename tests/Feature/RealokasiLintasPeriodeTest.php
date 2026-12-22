<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Ormawa;
use App\Models\Realokasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealokasiLintasPeriodeTest extends TestCase
{
    use RefreshDatabase;

    private Anggaran $asal;

    private Anggaran $tujuanPeriodeBaru;

    private User $dpm;

    private User $kemahasiswaan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $this->kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();

        // Sumber: dana beku 2026/2027. Tujuan: periode 2027/2028 yang sudah dibuka.
        $this->asal = $this->anggaranAktifAtauBeku('Semita Tari');
        $this->tujuanPeriodeBaru = $this->anggaranAktifAtauBeku('HIMA Teknik Informatika')->replicate();
        $this->tujuanPeriodeBaru->periode = '2027/2028';
        $this->tujuanPeriodeBaru->save();
    }

    private function anggaranAktifAtauBeku(string $namaOrmawa): Anggaran
    {
        return Anggaran::where('id_ormawa', Ormawa::where('nama_ormawa', $namaOrmawa)->value('id_ormawa'))
            ->where('periode', '2026/2027')
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataDraf(): array
    {
        return [
            'id_anggaran_asal' => $this->asal->id_anggaran,
            'id_anggaran_tujuan' => $this->tujuanPeriodeBaru->id_anggaran,
            'nominal_realokasi' => 100000,
            'alasan' => 'Uji realokasi lintas periode anggaran.',
        ];
    }

    private function drafLintasPeriode(string $status): Realokasi
    {
        return Realokasi::create($this->dataDraf() + [
            'status_realokasi' => $status,
            'id_pembuat' => $this->dpm->id_user,
        ]);
    }

    public function test_draf_lintas_periode_ditolak(): void
    {
        $jumlah = Realokasi::count();

        $this->actingAs($this->dpm)
            ->post(route('realokasi.store'), $this->dataDraf())
            ->assertSessionHasErrors('id_anggaran_tujuan');

        $this->assertSame($jumlah, Realokasi::count());
    }

    public function test_perbaikan_draf_ke_periode_lain_ditolak(): void
    {
        $realokasi = $this->drafLintasPeriode('revisi');

        $this->actingAs($this->dpm)
            ->put(route('realokasi.update', $realokasi), $this->dataDraf())
            ->assertSessionHasErrors('id_anggaran_tujuan');

        $this->assertSame('revisi', $realokasi->fresh()->status_realokasi);
    }

    public function test_draf_lama_lintas_periode_tidak_bisa_disetujui_tetapi_bisa_ditolak(): void
    {
        $realokasi = $this->drafLintasPeriode('draf');

        $this->actingAs($this->kemahasiswaan)
            ->post(route('realokasi.validasi', $realokasi), ['keputusan' => 'disetujui'])
            ->assertSessionHasErrors('id_anggaran_tujuan');
        $this->assertSame('draf', $realokasi->fresh()->status_realokasi);

        $this->actingAs($this->kemahasiswaan)
            ->post(route('realokasi.validasi', $realokasi), [
                'keputusan' => 'ditolak',
                'catatan_validator' => 'Periode berbeda.',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('ditolak', $realokasi->fresh()->status_realokasi);
    }

    public function test_eksekusi_lintas_periode_ditolak_dan_saldo_tidak_berubah(): void
    {
        $realokasi = $this->drafLintasPeriode('disetujui');
        $saldoAsal = $this->asal->saldo_tersedia;
        $saldoTujuan = $this->tujuanPeriodeBaru->saldo_tersedia;

        $this->actingAs($this->dpm)
            ->post(route('realokasi.eksekusi', $realokasi))
            ->assertSessionHasErrors('id_anggaran_tujuan');

        $this->assertSame($saldoAsal, $this->asal->fresh()->saldo_tersedia);
        $this->assertSame($saldoTujuan, $this->tujuanPeriodeBaru->fresh()->saldo_tersedia);
        $this->assertSame('disetujui', $realokasi->fresh()->status_realokasi);
    }
}
