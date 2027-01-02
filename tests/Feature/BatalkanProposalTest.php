<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Proposal;
use App\Models\User;
use App\Services\PencairanService;
use App\Services\ProposalService;
use Database\Seeders\KategoriAnggaranSeeder;
use Database\Seeders\OrmawaAnggaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BatalkanProposalTest extends TestCase
{
    use RefreshDatabase;

    private Anggaran $anggaran;

    private User $pengaju;

    private User $kemahasiswaan;

    private User $keuangan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $this->anggaran = Anggaran::where('status_anggaran', 'aktif')->whereHas('ormawa.users')->firstOrFail();
        $this->pengaju = User::where('id_ormawa', $this->anggaran->id_ormawa)->firstOrFail();
        $this->kemahasiswaan = User::where('role', 'kemahasiswaan')->firstOrFail();
        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();
    }

    /** @return array<string, array{?string}> */
    public static function statusSebelumCair(): array
    {
        return ['diajukan' => [null], 'revisi' => ['revisi'], 'disetujui' => ['disetujui']];
    }

    #[DataProvider('statusSebelumCair')]
    public function test_pengaju_bisa_membatalkan_dan_saldo_kembali_bisa_diajukan(?string $keputusan): void
    {
        $saldo = (float) $this->anggaran->saldo_tersedia;
        $proposal = $this->ajukan($saldo);

        if ($keputusan) {
            $this->verifikasi($proposal, $keputusan);
        }

        $this->batal($proposal)->assertRedirect(route('proposal.index'))->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $proposal->fresh()->status_proposal);
        $this->assertSame($saldo, $this->anggaran->fresh()->saldoBisaDiajukan());
        $this->assertDatabaseHas('jejak_persetujuan', [
            'id_proposal' => $proposal->id_proposal,
            'keputusan' => 'dibatalkan',
            'catatan' => 'Kegiatan batal',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $this->kemahasiswaan->id_user,
            'judul' => 'Proposal Dibatalkan',
        ]);

        $this->actingAs($this->pengaju)->get(route('proposal.index'))->assertOk()->assertSee('Kegiatan batal');
    }

    public function test_dana_yang_sudah_cair_tidak_bisa_dibatalkan(): void
    {
        $proposal = $this->ajukan(100000);
        $this->verifikasi($proposal, 'disetujui');
        app(PencairanService::class)->prosesPencairan($proposal->fresh(), $this->keuangan, ['nominal_cair' => 100000]);

        $this->batal($proposal)->assertForbidden();
        $this->assertSame('dicairkan', $proposal->fresh()->status_proposal);

        $this->expectException(ValidationException::class);
        app(ProposalService::class)->batalkanProposal($proposal, $this->pengaju, 'Terlambat');
    }

    public function test_ormawa_lain_dan_biro_tidak_bisa_membatalkan(): void
    {
        $proposal = $this->ajukan(1000);
        $lain = User::where('role', 'ormawa')->where('id_ormawa', '!=', $this->anggaran->id_ormawa)->firstOrFail();

        $this->batal($proposal, $lain)->assertForbidden();
        $this->batal($proposal, $this->kemahasiswaan)->assertForbidden();
        $this->assertSame('diajukan', $proposal->fresh()->status_proposal);
    }

    public function test_alasan_wajib_diisi(): void
    {
        $proposal = $this->ajukan(1000);

        $this->batal($proposal, alasan: '')->assertSessionHasErrors('alasan');
        $this->assertSame('diajukan', $proposal->fresh()->status_proposal);
    }

    public function test_proposal_yang_dibatalkan_tidak_bisa_disetujui(): void
    {
        $proposal = $this->ajukan(1000);
        $this->batal($proposal);

        $this->expectException(ValidationException::class);
        $this->verifikasi($proposal, 'disetujui');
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

    private function verifikasi(Proposal $proposal, string $keputusan): void
    {
        app(ProposalService::class)->verifikasiProposal($proposal, $this->kemahasiswaan, $keputusan, 'Catatan');
    }

    private function batal(Proposal $proposal, ?User $user = null, string $alasan = 'Kegiatan batal')
    {
        return $this->actingAs($user ?? $this->pengaju)
            ->post(route('proposal.cancel', $proposal), ['alasan' => $alasan]);
    }
}
