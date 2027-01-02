<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterPeriodeDaftarTest extends TestCase
{
    use RefreshDatabase;

    private User $ormawa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->ormawa = User::where('email', 'himati@unusida.ac.id')->firstOrFail();
        Proposal::query()->delete(); // buang transaksi demo agar hitungannya pasti

        $this->buatProposal('2030/2031', 'selesai', 'Kegiatan Lama', 'dicairkan');
        $this->buatProposal('2031/2032', 'aktif', 'Kegiatan Baru', 'dicairkan');
    }

    public function test_daftar_default_hanya_periode_berjalan(): void
    {
        foreach (['proposal.index', 'lpj.index'] as $rute) {
            $this->actingAs($this->ormawa)->get(route($rute))
                ->assertOk()
                ->assertSee('Kegiatan Baru')
                ->assertDontSee('Kegiatan Lama')
                ->assertSee('Periode 2031/2032')
                ->assertViewHas('tertundaPeriodeLain', 1)
                ->assertSee('1 kegiatan di periode lain');
        }
    }

    public function test_daftar_bisa_difilter_ke_periode_lama_atau_semua(): void
    {
        foreach (['proposal.index', 'lpj.index'] as $rute) {
            $this->actingAs($this->ormawa)->get(route($rute, ['periode' => '2030/2031']))
                ->assertSee('Kegiatan Lama')
                ->assertDontSee('Kegiatan Baru');

            $this->actingAs($this->ormawa)->get(route($rute, ['periode' => '']))
                ->assertSee('Kegiatan Lama')
                ->assertSee('Kegiatan Baru')
                ->assertDontSee('kegiatan di periode lain');
        }
    }

    public function test_filter_status_mempertahankan_periode(): void
    {
        $this->actingAs($this->ormawa)
            ->get(route('proposal.index', ['periode' => '2030/2031', 'status' => 'dicairkan']))
            ->assertSee('Kegiatan Lama')
            ->assertDontSee('Kegiatan Baru')
            ->assertSee(e(route('proposal.index', ['periode' => '2030/2031', 'status' => 'selesai'])), false);
    }

    public function test_sisa_dana_belum_disetor_di_periode_lama_tetap_diingatkan(): void
    {
        $lama = Proposal::where('judul_kegiatan', 'Kegiatan Lama')->firstOrFail();
        $lama->update(['status_proposal' => 'selesai']);
        $lama->pencairan()->create([
            'id_verifikator' => User::where('role', 'keuangan')->value('id_user'),
            'nominal_cair' => 100000,
            'tanggal_cair' => '2030-02-01',
            'metode_pencairan' => 'transfer',
            'status_pencairan' => 'berhasil',
        ]);
        $lpj = $lama->lpj()->create([
            'total_realisasi' => 80000,
            'file_lpj' => 'lpj/uji.pdf',
            'status_lpj' => 'valid',
            'id_pengunggah' => $this->ormawa->id_user,
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($this->ormawa)->get(route('lpj.index'))->assertViewHas('tertundaPeriodeLain', 1);

        $lpj->update(['sisa_disetor_pada' => now()]);

        $this->actingAs($this->ormawa)->get(route('lpj.index'))->assertViewHas('tertundaPeriodeLain', 0);
    }

    private function buatProposal(string $periode, string $status, string $judul, string $statusProposal): Proposal
    {
        $anggaran = Anggaran::create([
            'id_ormawa' => $this->ormawa->id_ormawa,
            'id_kategori' => Anggaran::value('id_kategori'),
            'periode' => $periode,
            'pagu_anggaran' => 1000000,
            'saldo_tersedia' => 1000000,
            'tanggal_mulai' => '2030-01-01',
            'tanggal_akhir' => '2030-12-31',
            'status_anggaran' => $status,
        ]);

        return Proposal::create([
            'id_ormawa' => $this->ormawa->id_ormawa,
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => $judul,
            'tanggal_kegiatan' => '2030-02-01',
            'nominal_pengajuan' => 100000,
            'file_proposal' => 'proposal/uji.pdf',
            'status_proposal' => $statusProposal,
            'id_pengaju' => $this->ormawa->id_user,
        ]);
    }
}
