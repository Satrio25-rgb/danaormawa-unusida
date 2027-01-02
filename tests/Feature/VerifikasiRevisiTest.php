<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiRevisiTest extends TestCase
{
    use RefreshDatabase;

    private User $ormawa;

    private User $kemahasiswaan;

    private Anggaran $anggaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->ormawa = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $this->kemahasiswaan = User::where('role', 'kemahasiswaan')->firstOrFail();
        $this->anggaran = Anggaran::where('id_ormawa', $this->ormawa->id_ormawa)
            ->where('status_anggaran', 'aktif')
            ->firstOrFail();
    }

    public function test_proposal_berstatus_revisi_tidak_bisa_disetujui(): void
    {
        $proposal = $this->proposal('revisi');

        $this->actingAs($this->kemahasiswaan)
            ->post(route('verifikasi.proposal', $proposal), ['keputusan' => 'disetujui'])
            ->assertSessionHasErrors('status_proposal');

        $this->assertSame('revisi', $proposal->fresh()->status_proposal);
    }

    public function test_proposal_berstatus_revisi_tetap_bisa_ditolak(): void
    {
        $proposal = $this->proposal('revisi');

        $this->actingAs($this->kemahasiswaan)
            ->post(route('verifikasi.proposal', $proposal), ['keputusan' => 'ditolak', 'catatan_revisi' => 'Tidak dilanjutkan'])
            ->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $proposal->fresh()->status_proposal);
    }

    public function test_lpj_berstatus_revisi_tidak_bisa_disahkan(): void
    {
        $lpj = $this->lpj('revisi');

        $this->actingAs($this->kemahasiswaan)
            ->post(route('verifikasi.lpj', $lpj), ['keputusan' => 'valid'])
            ->assertSessionHasErrors('keputusan');

        $this->assertSame('revisi', $lpj->fresh()->status_lpj);
        $this->assertSame('dicairkan', $lpj->proposal->fresh()->status_proposal);
    }

    public function test_tombol_setujui_tidak_tampil_untuk_proposal_revisi(): void
    {
        $proposal = $this->proposal('revisi');

        $this->actingAs($this->kemahasiswaan)
            ->get(route('verifikasi.index', ['tab' => 'proposal', 'selected' => $proposal->id_proposal]))
            ->assertOk()
            ->assertSee('value="ditolak"', false)
            ->assertDontSee('value="disetujui"', false);
    }

    public function test_tombol_sahkan_tidak_tampil_untuk_lpj_revisi(): void
    {
        $lpj = $this->lpj('revisi');

        $this->actingAs($this->kemahasiswaan)
            ->get(route('verifikasi.index', ['tab' => 'lpj', 'selected' => $lpj->id_lpj]))
            ->assertOk()
            ->assertSee('value="revisi"', false)
            ->assertDontSee('value="valid"', false);
    }

    public function test_realokasi_berstatus_revisi_tidak_bisa_disetujui(): void
    {
        $realokasi = $this->realokasiRevisi();

        $this->actingAs($this->kemahasiswaan)
            ->post(route('realokasi.validasi', $realokasi), ['keputusan' => 'disetujui'])
            ->assertSessionHasErrors('status_realokasi');

        $this->assertSame('revisi', $realokasi->fresh()->status_realokasi);
    }

    public function test_realokasi_berstatus_revisi_tetap_bisa_ditolak(): void
    {
        $realokasi = $this->realokasiRevisi();

        $this->actingAs($this->kemahasiswaan)
            ->post(route('realokasi.validasi', $realokasi), ['keputusan' => 'ditolak', 'catatan_validator' => 'Tidak dilanjutkan'])
            ->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $realokasi->fresh()->status_realokasi);
    }

    public function test_tombol_setujui_tidak_tampil_untuk_realokasi_revisi(): void
    {
        Realokasi::query()->update(['status_realokasi' => 'revisi']);

        $this->actingAs($this->kemahasiswaan)
            ->get(route('realokasi.index'))
            ->assertOk()
            ->assertSee('value="ditolak"', false)
            ->assertDontSee('value="disetujui"', false);
    }

    private function realokasiRevisi(): Realokasi
    {
        $realokasi = Realokasi::where('status_realokasi', 'draf')->firstOrFail();
        $realokasi->update(['status_realokasi' => 'revisi']);

        return $realokasi;
    }

    private function proposal(string $status): Proposal
    {
        return Proposal::create([
            'id_ormawa' => $this->ormawa->id_ormawa,
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => 'Kegiatan Uji',
            'tanggal_kegiatan' => now()->toDateString(),
            'nominal_pengajuan' => 100000,
            'file_proposal' => 'proposal.pdf',
            'status_proposal' => $status,
            'id_pengaju' => $this->ormawa->id_user,
        ]);
    }

    private function lpj(string $status): Lpj
    {
        return Lpj::create([
            'id_proposal' => $this->proposal('dicairkan')->id_proposal,
            'total_realisasi' => 90000,
            'file_lpj' => 'lpj.pdf',
            'status_lpj' => $status,
            'id_pengunggah' => $this->ormawa->id_user,
            'tanggal_upload' => now(),
        ]);
    }
}
