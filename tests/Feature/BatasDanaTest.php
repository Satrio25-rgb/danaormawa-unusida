<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Proposal;
use App\Models\User;
use App\Services\LpjService;
use App\Services\PencairanService;
use App\Services\ProposalService;
use Database\Seeders\KategoriAnggaranSeeder;
use Database\Seeders\OrmawaAnggaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BatasDanaTest extends TestCase
{
    use RefreshDatabase;

    private Anggaran $anggaran;

    private User $pengaju;

    private User $kemahasiswaan;

    private float $saldo;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $this->anggaran = Anggaran::where('status_anggaran', 'aktif')->whereHas('ormawa.users')->firstOrFail();
        $this->pengaju = User::where('id_ormawa', $this->anggaran->id_ormawa)->firstOrFail();
        $this->kemahasiswaan = User::where('role', 'kemahasiswaan')->firstOrFail();
        $this->saldo = (float) $this->anggaran->saldo_tersedia;
    }

    public function test_proposal_kedua_tidak_boleh_memakai_saldo_yang_sudah_diajukan(): void
    {
        $this->ajukan($this->saldo - 1000);
        $this->ajukan(1000);

        $this->expectException(ValidationException::class);
        $this->ajukan(1);
    }

    public function test_proposal_ditolak_melepaskan_saldo(): void
    {
        $proposal = $this->ajukan($this->saldo);
        $this->verifikasi($proposal, 'ditolak');

        $this->ajukan($this->saldo);
        $this->assertDatabaseCount('proposal', 2);
    }

    public function test_revisi_tidak_menghitung_nominalnya_sendiri_dua_kali(): void
    {
        $proposal = $this->ajukan($this->saldo - 1000);
        $this->verifikasi($proposal, 'revisi');

        $this->revisi($proposal, $this->saldo);

        $this->assertSame($this->saldo, (float) $proposal->fresh()->nominal_pengajuan);
    }

    public function test_revisi_tidak_boleh_memakai_saldo_proposal_lain(): void
    {
        $proposal = $this->ajukan(1000);
        $this->ajukan($this->saldo - 1000);
        $this->verifikasi($proposal, 'revisi');

        $this->expectException(ValidationException::class);
        $this->revisi($proposal, 1001);
    }

    public function test_realisasi_melebihi_dana_cair_ditolak(): void
    {
        $proposal = $this->cairkan(90000);

        try {
            $this->unggahLpj($proposal, 90001);
            $this->fail('Realisasi melebihi dana cair seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total_realisasi', $e->errors());
        }

        $this->assertDatabaseCount('lpj', 0);
        $this->assertSame('90000.00', $this->unggahLpj($proposal, 90000)->total_realisasi);
    }

    public function test_lpj_lama_yang_melebihi_dana_cair_tidak_bisa_divalidasi(): void
    {
        $lpj = $this->unggahLpj($this->cairkan(90000), 90000);
        $lpj->update(['total_realisasi' => 500000]);

        $this->expectException(ValidationException::class);
        app(LpjService::class)->verifikasiLpj($lpj, $this->kemahasiswaan, 'valid');
    }

    private function ajukan(float $nominal): Proposal
    {
        return app(ProposalService::class)->ajukanProposal($this->pengaju, [
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => 'Seminar',
            'tanggal_kegiatan' => '2027-01-10',
            'nominal_pengajuan' => $nominal,
        ], UploadedFile::fake()->create('proposal.pdf', 1));
    }

    private function revisi(Proposal $proposal, float $nominal): void
    {
        app(ProposalService::class)->perbaikiProposal($proposal->fresh(), $this->pengaju, [
            'judul_kegiatan' => 'Seminar',
            'tanggal_kegiatan' => '2027-01-10',
            'nominal_pengajuan' => $nominal,
        ]);
    }

    private function verifikasi(Proposal $proposal, string $keputusan): void
    {
        app(ProposalService::class)->verifikasiProposal($proposal, $this->kemahasiswaan, $keputusan, 'Catatan');
    }

    private function cairkan(float $nominal): Proposal
    {
        $proposal = $this->ajukan(100000);
        $this->verifikasi($proposal, 'disetujui');
        app(PencairanService::class)->prosesPencairan(
            $proposal->fresh(),
            User::where('role', 'keuangan')->firstOrFail(),
            ['nominal_cair' => $nominal]
        );

        return $proposal->fresh();
    }

    private function unggahLpj(Proposal $proposal, float $realisasi)
    {
        return app(LpjService::class)->uploadLpj(
            $proposal->fresh(),
            $this->pengaju,
            ['total_realisasi' => $realisasi],
            UploadedFile::fake()->create('lpj.pdf', 1),
            [UploadedFile::fake()->create('nota.pdf', 1)]
        );
    }
}
