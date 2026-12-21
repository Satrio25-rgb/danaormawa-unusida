<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\BuktiNota;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use App\Services\LpjService;
use App\Services\ProposalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class UploadCleanupTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Anggaran $anggaran;

    /** @var list<string> Berkas demo hasil seeder; dikecualikan dari semua penghitungan. */
    private array $berkasAwal = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->user = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $this->anggaran = Anggaran::where('id_ormawa', $this->user->id_ormawa)
            ->where('periode', '2026/2027')
            ->firstOrFail();

        $this->berkasAwal = Storage::disk('local')->allFiles();
    }

    private function makeProposal(string $status, string $file = 'proposal-lama.pdf'): Proposal
    {
        return Proposal::create([
            'id_ormawa' => $this->anggaran->id_ormawa,
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => 'Kegiatan Uji',
            'tanggal_kegiatan' => now()->addDays(10)->toDateString(),
            'nominal_pengajuan' => 100000,
            'file_proposal' => $file,
            'status_proposal' => $status,
            'id_pengaju' => $this->user->id_user,
        ]);
    }

    /**
     * Berkas yang muncul di disk SETELAH setUp (mengabaikan berkas demo dari seeder).
     *
     * @return list<string>
     */
    private function berkasDiDisk(): array
    {
        return array_values(array_diff(Storage::disk('local')->allFiles(), $this->berkasAwal));
    }

    private function pdf(string $nama): UploadedFile
    {
        return UploadedFile::fake()->create($nama, 50, 'application/pdf');
    }

    // ---------------------------------------------------------------- LPJ

    public function test_lpj_tanpa_bukti_nota_ditolak_tanpa_meninggalkan_berkas(): void
    {
        $proposal = $this->makeProposal('dicairkan');
        $jumlahLpjAwal = Lpj::count();

        try {
            app(LpjService::class)->uploadLpj($proposal, $this->user, ['total_realisasi' => 90000], $this->pdf('lpj.pdf'));
            $this->fail('Seharusnya ditolak karena tidak ada bukti nota.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bukti_nota', $e->errors());
        }

        $this->assertSame([], $this->berkasDiDisk(), 'File LPJ tidak boleh tersimpan bila validasi nota gagal.');
        $this->assertSame($jumlahLpjAwal, Lpj::count());
    }

    public function test_kegagalan_simpan_lpj_menghapus_semua_berkas_baru(): void
    {
        $proposal = $this->makeProposal('dicairkan');
        $jumlahNotaAwal = BuktiNota::count();
        Lpj::creating(fn () => throw new RuntimeException('simulasi gagal simpan'));

        try {
            app(LpjService::class)->uploadLpj(
                $proposal,
                $this->user,
                ['total_realisasi' => 90000],
                $this->pdf('lpj.pdf'),
                [$this->pdf('nota1.pdf'), $this->pdf('nota2.pdf')],
                ['A', 'B'],
                [40000, 50000]
            );
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('simulasi gagal simpan', $e->getMessage());
        }

        $this->assertSame([], $this->berkasDiDisk(), 'File LPJ dan nota tidak boleh tersisa setelah gagal.');
        $this->assertSame($jumlahNotaAwal, BuktiNota::count());
    }

    public function test_lpj_sukses_tetap_menyimpan_berkas_dan_data(): void
    {
        $proposal = $this->makeProposal('dicairkan');

        $lpj = app(LpjService::class)->uploadLpj(
            $proposal,
            $this->user,
            ['total_realisasi' => 90000],
            $this->pdf('lpj.pdf'),
            [$this->pdf('nota1.pdf'), $this->pdf('nota2.pdf')],
            ['A', 'B'],
            [40000, 50000]
        );

        $this->assertCount(3, $this->berkasDiDisk());
        $this->assertCount(2, $lpj->buktiNotas);
        Storage::disk('local')->assertExists($lpj->file_lpj);
    }

    public function test_revisi_lpj_tanpa_nota_baru_tetap_diizinkan(): void
    {
        $proposal = $this->makeProposal('dicairkan');
        $lpjLama = Lpj::create([
            'id_proposal' => $proposal->id_proposal,
            'total_realisasi' => 90000,
            'file_lpj' => 'lpj-lama.pdf',
            'file_lpj_publik' => null,
            'file_nota' => 'nota-lama.pdf',
            'status_lpj' => 'revisi',
            'id_pengunggah' => $this->user->id_user,
            'tanggal_upload' => now(),
        ]);

        $lpj = app(LpjService::class)->uploadLpj(
            $proposal->fresh(),
            $this->user,
            ['total_realisasi' => 95000],
            $this->pdf('lpj-revisi.pdf')
        );

        $this->assertSame($lpjLama->id_lpj, $lpj->id_lpj);
        $this->assertSame('diajukan', $lpj->status_lpj);
        $this->assertSame('nota-lama.pdf', $lpj->file_nota);
        Storage::disk('local')->assertExists($lpj->file_lpj);
    }

    // ----------------------------------------------------------- Proposal

    public function test_kegagalan_simpan_pengajuan_proposal_tidak_meninggalkan_berkas(): void
    {
        Proposal::creating(fn () => throw new RuntimeException('simulasi gagal simpan'));

        $this->expectException(RuntimeException::class);

        try {
            app(ProposalService::class)->ajukanProposal($this->user, [
                'id_anggaran' => $this->anggaran->id_anggaran,
                'judul_kegiatan' => 'Gagal Simpan',
                'tanggal_kegiatan' => now()->addDays(10)->toDateString(),
                'nominal_pengajuan' => 100000,
            ], $this->pdf('proposal.pdf'));
        } finally {
            $this->assertSame([], $this->berkasDiDisk());
        }
    }

    public function test_gagal_update_revisi_proposal_mempertahankan_berkas_lama_dan_membuang_berkas_baru(): void
    {
        Storage::disk('local')->put('2026-2027/hima/proposal-lama.pdf', 'isi lama');
        $proposal = $this->makeProposal('revisi', '2026-2027/hima/proposal-lama.pdf');

        Proposal::updating(fn () => throw new RuntimeException('simulasi gagal update'));

        try {
            app(ProposalService::class)->perbaikiProposal($proposal, $this->user, [
                'judul_kegiatan' => 'Revisi',
                'tanggal_kegiatan' => now()->addDays(10)->toDateString(),
                'nominal_pengajuan' => 100000,
            ], $this->pdf('proposal-baru.pdf'));
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // diharapkan
        }

        Storage::disk('local')->assertExists('2026-2027/hima/proposal-lama.pdf');
        $this->assertSame(['2026-2027/hima/proposal-lama.pdf'], $this->berkasDiDisk());
        $this->assertSame('2026-2027/hima/proposal-lama.pdf', $proposal->fresh()->file_proposal);
    }

    public function test_revisi_proposal_sukses_mengganti_berkas_lama_dengan_yang_baru(): void
    {
        Storage::disk('local')->put('2026-2027/hima/proposal-lama.pdf', 'isi lama');
        $proposal = $this->makeProposal('revisi', '2026-2027/hima/proposal-lama.pdf');

        $hasil = app(ProposalService::class)->perbaikiProposal($proposal, $this->user, [
            'judul_kegiatan' => 'Revisi',
            'tanggal_kegiatan' => now()->addDays(10)->toDateString(),
            'nominal_pengajuan' => 100000,
        ], $this->pdf('proposal-baru.pdf'));

        Storage::disk('local')->assertMissing('2026-2027/hima/proposal-lama.pdf');
        Storage::disk('local')->assertExists($hasil->file_proposal);
        $this->assertNotSame('2026-2027/hima/proposal-lama.pdf', $hasil->file_proposal);
        $this->assertSame('diajukan', $hasil->status_proposal);
        $this->assertCount(1, $this->berkasDiDisk());
    }

    public function test_revisi_proposal_tanpa_berkas_baru_tidak_menghapus_berkas_lama(): void
    {
        Storage::disk('local')->put('2026-2027/hima/proposal-lama.pdf', 'isi lama');
        $proposal = $this->makeProposal('revisi', '2026-2027/hima/proposal-lama.pdf');

        $hasil = app(ProposalService::class)->perbaikiProposal($proposal, $this->user, [
            'judul_kegiatan' => 'Revisi tanpa berkas',
            'tanggal_kegiatan' => now()->addDays(10)->toDateString(),
            'nominal_pengajuan' => 100000,
        ]);

        Storage::disk('local')->assertExists('2026-2027/hima/proposal-lama.pdf');
        $this->assertSame('2026-2027/hima/proposal-lama.pdf', $hasil->file_proposal);
    }
}
