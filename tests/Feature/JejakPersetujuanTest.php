<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\JejakPersetujuan;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use App\Services\LpjService;
use App\Services\ProposalService;
use Database\Seeders\KategoriAnggaranSeeder;
use Database\Seeders\OrmawaAnggaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class JejakPersetujuanTest extends TestCase
{
    use RefreshDatabase;

    private User $pengaju;

    private User $kemahasiswaan;

    private User $keuangan;

    private Proposal $proposal;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $anggaran = Anggaran::where('status_anggaran', 'aktif')->whereHas('ormawa.users')->firstOrFail();
        $this->pengaju = User::where('id_ormawa', $anggaran->id_ormawa)->firstOrFail();
        $this->kemahasiswaan = User::where('role', 'kemahasiswaan')->firstOrFail();
        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();

        $this->proposal = app(ProposalService::class)->ajukanProposal($this->pengaju, [
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => 'Seminar',
            'tanggal_kegiatan' => '2026-12-30',
            'nominal_pengajuan' => 100000,
        ], UploadedFile::fake()->create('proposal.pdf', 1));
    }

    public function test_setiap_keputusan_proposal_tersimpan_berurutan(): void
    {
        $this->actingAs($this->kemahasiswaan)
            ->post(route('verifikasi.proposal', $this->proposal), ['keputusan' => 'revisi', 'catatan_revisi' => 'Lengkapi RAB'])
            ->assertRedirect();
        // Pengaju mengirim ulang sebelum bisa disetujui.
        $this->proposal->refresh()->update(['status_proposal' => 'diajukan']);
        $this->actingAs($this->kemahasiswaan)
            ->post(route('verifikasi.proposal', $this->proposal), ['keputusan' => 'disetujui'])
            ->assertRedirect();

        $jejak = $this->proposal->jejakPersetujuan()->get();

        $this->assertSame(['revisi', 'disetujui'], $jejak->pluck('keputusan')->all());
        $this->assertSame('Lengkapi RAB', $jejak[0]->catatan);
        $this->assertSame($this->kemahasiswaan->id_user, $jejak[1]->id_verifikator);
        $this->assertSame('kemahasiswaan', $jejak[1]->peran_verifikator);
        $this->assertNotNull($jejak[1]->created_at);
    }

    public function test_keputusan_lpj_oleh_keuangan_tersimpan(): void
    {
        $lpj = $this->buatLpj();

        app(LpjService::class)->verifikasiLpj($lpj, $this->keuangan, 'valid');

        $jejak = JejakPersetujuan::where('jenis', 'lpj')->sole();
        $this->assertSame('valid', $jejak->keputusan);
        $this->assertSame($this->keuangan->id_user, $jejak->id_verifikator);
        $this->assertSame($this->proposal->id_proposal, $jejak->id_proposal);
    }

    public function test_keputusan_yang_ditolak_sistem_tidak_meninggalkan_jejak(): void
    {
        try {
            app(ProposalService::class)->verifikasiProposal($this->proposal, $this->kemahasiswaan, 'ditolak');
            $this->fail('Penolakan tanpa catatan seharusnya gagal.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('jejak_persetujuan', 0);
        }
    }

    public function test_nama_verifikator_tidak_berubah_ketika_akun_diganti_nama(): void
    {
        $namaLama = $this->kemahasiswaan->nama;
        app(ProposalService::class)->verifikasiProposal($this->proposal, $this->kemahasiswaan, 'disetujui');

        $this->kemahasiswaan->update(['nama' => 'Pejabat Baru']);

        $this->assertSame($namaLama, JejakPersetujuan::sole()->nama_verifikator);
    }

    public function test_panel_verifikasi_menampilkan_jejak_dan_meng_escape_catatan(): void
    {
        app(ProposalService::class)->verifikasiProposal($this->proposal, $this->kemahasiswaan, 'revisi', '<script>x</script>');

        $this->actingAs($this->kemahasiswaan)
            ->get(route('verifikasi.index', ['tab' => 'proposal', 'selected' => $this->proposal->id_proposal]))
            ->assertOk()
            ->assertSee('Jejak Persetujuan')
            ->assertSee($this->kemahasiswaan->nama)
            ->assertSee('&lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('<script>x</script>', false);
    }

    public function test_panel_lpj_menampilkan_jejak_proposalnya(): void
    {
        app(ProposalService::class)->verifikasiProposal($this->proposal, $this->kemahasiswaan, 'disetujui');
        $lpj = $this->buatLpj();

        $this->actingAs($this->keuangan)
            ->get(route('verifikasi.index', ['tab' => 'lpj', 'selected' => $lpj->id_lpj]))
            ->assertOk()
            ->assertSee('Jejak Persetujuan')
            ->assertSee('Proposal:');
    }

    private function buatLpj(): Lpj
    {
        return Lpj::create([
            'id_proposal' => $this->proposal->id_proposal,
            'total_realisasi' => 100000,
            'file_lpj' => 'lpj.pdf',
            'status_lpj' => 'diajukan',
            'id_pengunggah' => $this->pengaju->id_user,
        ]);
    }
}
