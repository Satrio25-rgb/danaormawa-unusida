<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Models\User;
use App\Services\PencairanService;
use App\Services\ProposalService;
use App\Services\RealokasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProposalSebelumBekuTest extends TestCase
{
    use RefreshDatabase;

    private Anggaran $anggaran;

    private Proposal $proposal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $pengaju = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $this->anggaran = Anggaran::where('id_ormawa', $pengaju->id_ormawa)
            ->where('status_anggaran', 'aktif')
            ->firstOrFail();

        Proposal::where('id_anggaran', $this->anggaran->id_anggaran)
            ->whereIn('status_proposal', ['diajukan', 'revisi', 'disetujui'])
            ->update(['status_proposal' => 'ditolak']);

        $this->proposal = Proposal::create([
            'id_ormawa' => $this->anggaran->id_ormawa,
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => 'Pelatihan sebelum beku',
            'tanggal_kegiatan' => now()->addWeek()->toDateString(),
            'nominal_pengajuan' => 1_000_000,
            'file_proposal' => 'sample_proposal.pdf',
            'status_proposal' => 'disetujui',
            'id_pengaju' => $pengaju->id_user,
        ]);

        $this->anggaran->update(['status_anggaran' => 'dibekukan']);
    }

    public function test_proposal_yang_diajukan_sebelum_beku_tetap_bisa_dicairkan(): void
    {
        $saldo = (float) $this->anggaran->saldo_tersedia;

        app(PencairanService::class)->prosesPencairan($this->proposal, $this->keuangan(), []);

        $this->assertSame('dicairkan', $this->proposal->fresh()->status_proposal);
        $this->assertSame($saldo - 1_000_000, (float) $this->anggaran->fresh()->saldo_tersedia);
        $this->assertSame('dibekukan', $this->anggaran->fresh()->status_anggaran);
    }

    public function test_revisi_setelah_beku_boleh_dikirim_tetapi_nominal_tidak_boleh_naik(): void
    {
        $this->proposal->update(['status_proposal' => 'revisi']);
        $data = ['judul_kegiatan' => 'Revisi', 'tanggal_kegiatan' => now()->addWeek()->toDateString()];
        $pengaju = User::findOrFail($this->proposal->id_pengaju);

        try {
            app(ProposalService::class)->perbaikiProposal($this->proposal, $pengaju, $data + ['nominal_pengajuan' => 1_000_001]);
            $this->fail('Nominal revisi seharusnya tidak boleh naik.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nominal_pengajuan', $e->errors());
        }

        app(ProposalService::class)->perbaikiProposal($this->proposal, $pengaju, $data + ['nominal_pengajuan' => 900_000]);

        $this->assertSame('diajukan', $this->proposal->fresh()->status_proposal);
    }

    public function test_dana_proposal_berjalan_tidak_bisa_direalokasikan(): void
    {
        $saldo = (float) $this->anggaran->saldo_tersedia;

        $this->expectException(ValidationException::class);

        $this->buatDraf($saldo - 999_999);
    }

    public function test_sisa_di_luar_proposal_tetap_bisa_direalokasikan(): void
    {
        $draf = $this->buatDraf((float) $this->anggaran->saldo_tersedia - 1_000_000);

        $this->assertSame('draf', $draf->status_realokasi);
    }

    private function buatDraf(float $nominal): Realokasi
    {
        Realokasi::query()->delete();
        $tujuan = app(RealokasiService::class)->getEligibleTargets($this->anggaran->id_anggaran)
            ->firstWhere('periode', $this->anggaran->periode);

        return app(RealokasiService::class)->buatDraf(User::where('role', 'dpm')->firstOrFail(), [
            'id_anggaran_asal' => $this->anggaran->id_anggaran,
            'id_anggaran_tujuan' => $tujuan->id_anggaran,
            'nominal_realokasi' => $nominal,
            'alasan' => 'Pemindahan sisa dana beku.',
        ]);
    }

    private function keuangan(): User
    {
        return User::where('role', 'keuangan')->firstOrFail();
    }
}
