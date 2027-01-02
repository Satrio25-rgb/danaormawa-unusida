<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Models\User;
use App\Services\LpjService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenutupanDanSisaDanaTest extends TestCase
{
    use RefreshDatabase;

    private Anggaran $anggaran;

    private User $ormawa;

    private User $keuangan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->ormawa = User::where('email', 'himati@unusida.ac.id')->firstOrFail();
        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();
        $this->anggaran = $this->buatAnggaran($this->ormawa->id_ormawa);
    }

    public function test_tutup_periode_membatalkan_proposal_yang_belum_cair(): void
    {
        $menunggu = $this->buatProposal('disetujui');
        $cair = $this->buatProposal('dicairkan');

        $this->actingAs($this->keuangan)
            ->post(route('anggaran.close-periode'), ['periode' => 'UJI'])
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $menunggu->fresh()->status_proposal);
        $this->assertSame('dicairkan', $cair->fresh()->status_proposal);
        $this->assertDatabaseHas('jejak_persetujuan', [
            'id_proposal' => $menunggu->id_proposal,
            'keputusan' => 'dibatalkan',
            'id_verifikator' => $this->keuangan->id_user,
        ]);
    }

    public function test_tutup_periode_menolak_realokasi_yang_belum_dieksekusi(): void
    {
        $tujuan = $this->buatAnggaran(User::where('email', 'himatk@unusida.ac.id')->value('id_ormawa'));
        $realokasi = Realokasi::create([
            'id_anggaran_asal' => $this->anggaran->id_anggaran,
            'id_anggaran_tujuan' => $tujuan->id_anggaran,
            'nominal_realokasi' => 100000,
            'alasan' => 'Pengalihan dana untuk pengujian.',
            'status_realokasi' => 'disetujui',
            'id_pembuat' => User::where('role', 'dpm')->value('id_user'),
        ]);

        $this->actingAs($this->keuangan)->post(route('anggaran.close-periode'), ['periode' => 'UJI']);

        $this->assertSame('ditolak', $realokasi->fresh()->status_realokasi);
    }

    public function test_tanggal_kegiatan_harus_dalam_masa_anggaran(): void
    {
        $data = [
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => 'Uji Tanggal',
            'nominal_pengajuan' => 100000,
        ];
        $berkas = fn () => UploadedFile::fake()->create('proposal.pdf', 10, 'application/pdf');

        foreach (['2025-12-31', '2027-01-01'] as $tanggal) {
            $this->actingAs($this->ormawa)
                ->post(route('proposal.store'), $data + ['tanggal_kegiatan' => $tanggal, 'file_proposal' => $berkas()])
                ->assertSessionHasErrors('tanggal_kegiatan');
        }

        $this->actingAs($this->ormawa)
            ->post(route('proposal.store'), $data + ['tanggal_kegiatan' => '2026-12-31', 'file_proposal' => $berkas()])
            ->assertSessionHasNoErrors();
    }

    public function test_setoran_sisa_dana_dicatat_sekali_tanpa_mengubah_saldo(): void
    {
        $lpj = $this->buatLpjValid(1000000, 400000);
        $saldo = $this->anggaran->fresh()->saldo_tersedia;

        $this->actingAs($this->keuangan)->get(route('lpj.index'))->assertSee('Catat Setoran')->assertSee('Rp 600.000');
        $this->actingAs($this->ormawa)->post(route('lpj.setoran', $lpj))->assertForbidden();

        $this->actingAs($this->keuangan)->post(route('lpj.setoran', $lpj))->assertSessionHas('success');

        $this->assertNotNull($lpj->fresh()->sisa_disetor_pada);
        $this->assertSame($saldo, $this->anggaran->fresh()->saldo_tersedia);
        $this->actingAs($this->keuangan)->post(route('lpj.setoran', $lpj))->assertForbidden();
    }

    public function test_lpj_tanpa_sisa_dana_tidak_bisa_dicatat_setoran(): void
    {
        $lpj = $this->buatLpjValid(500000, 500000);

        $this->actingAs($this->keuangan)->post(route('lpj.setoran', $lpj))->assertSessionHasErrors('id_lpj');
    }

    public function test_verifikator_melihat_selisih_total_nota(): void
    {
        // Meniru data lama: realisasi dulu diisi manual dan bisa berbeda dari nota.
        $this->unggahLpj(1000000, 50000)->update(['total_realisasi' => 400000]);

        $this->actingAs($this->keuangan)
            ->get(route('verifikasi.index', ['tab' => 'lpj', 'q' => 'Uji Setoran']))
            ->assertSee('Kurang Rp 350.000 dari realisasi.');
    }

    private function unggahLpj(int $cair, int $nota): Lpj
    {
        $proposal = $this->buatProposal('dicairkan', $cair, 'Uji Setoran');
        $proposal->pencairan()->create([
            'nominal_cair' => $cair,
            'tanggal_cair' => '2026-03-01',
            'metode_pencairan' => 'Transfer',
            'status_pencairan' => 'berhasil',
            'id_verifikator' => $this->keuangan->id_user,
        ]);

        return app(LpjService::class)->uploadLpj(
            $proposal,
            $this->ormawa,
            [],
            UploadedFile::fake()->create('lpj.pdf', 10, 'application/pdf'),
            [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')],
            [],
            [$nota]
        );
    }

    private function buatLpjValid(int $cair, int $realisasi): Lpj
    {
        return app(LpjService::class)->verifikasiLpj($this->unggahLpj($cair, $realisasi), $this->keuangan, 'valid');
    }

    private function buatProposal(string $status, int $nominal = 100000, string $judul = 'Uji'): Proposal
    {
        return Proposal::create([
            'id_ormawa' => $this->anggaran->id_ormawa,
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => $judul,
            'tanggal_kegiatan' => '2026-03-01',
            'nominal_pengajuan' => $nominal,
            'file_proposal' => 'x.pdf',
            'status_proposal' => $status,
            'id_pengaju' => $this->ormawa->id_user,
        ]);
    }

    private function buatAnggaran(int $idOrmawa): Anggaran
    {
        return Anggaran::create([
            'id_ormawa' => $idOrmawa,
            'id_kategori' => Anggaran::where('id_ormawa', $idOrmawa)->value('id_kategori'),
            'periode' => 'UJI',
            'pagu_anggaran' => 4000000,
            'saldo_tersedia' => 4000000,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_akhir' => '2026-12-31',
            'status_anggaran' => 'aktif',
        ]);
    }
}
