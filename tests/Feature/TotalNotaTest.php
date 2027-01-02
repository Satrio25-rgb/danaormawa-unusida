<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\BuktiNota;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TotalNotaTest extends TestCase
{
    use RefreshDatabase;

    private User $ormawa;

    private Proposal $proposal;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed();

        $this->ormawa = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $anggaran = Anggaran::where('id_ormawa', $this->ormawa->id_ormawa)
            ->where('status_anggaran', 'aktif')
            ->firstOrFail();

        $this->proposal = Proposal::create([
            'id_ormawa' => $this->ormawa->id_ormawa,
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => 'Kegiatan Uji',
            'tanggal_kegiatan' => now()->toDateString(),
            'nominal_pengajuan' => 100000,
            'file_proposal' => 'proposal.pdf',
            'status_proposal' => 'dicairkan',
            'id_pengaju' => $this->ormawa->id_user,
        ]);
    }

    public function test_realisasi_dihitung_dari_jumlah_nota_bukan_dari_isian(): void
    {
        $this->kirim(['total_realisasi' => 99999, 'nominal_nota' => [25000, 15500.50], 'bukti_nota' => $this->berkas(2)])
            ->assertSessionHasNoErrors();

        $this->assertSame('40500.50', $this->lpj()->total_realisasi);
    }

    public function test_nota_tanpa_nominal_ditolak(): void
    {
        $berkasSemula = Storage::disk('local')->allFiles();

        $this->kirim(['nominal_nota' => [25000, ''], 'bukti_nota' => $this->berkas(2)])
            ->assertSessionHasErrors('nominal_nota');

        $this->assertNull($this->proposal->lpj()->first());
        $this->assertSame($berkasSemula, Storage::disk('local')->allFiles());
    }

    public function test_nominal_tanpa_berkas_ditolak(): void
    {
        $this->kirim(['nominal_nota' => [25000, 5000], 'bukti_nota' => $this->berkas(1)])
            ->assertSessionHasErrors('bukti_nota');

        $this->assertNull($this->proposal->lpj()->first());
    }

    public function test_revisi_bisa_memperbaiki_nominal_nota_lama(): void
    {
        $nota = $this->notaLama(null);

        $this->kirim([])->assertSessionHasErrors('nominal_lama');

        $this->kirim(['nominal_lama' => [$nota->id_bukti_nota => 70000]])->assertSessionHasNoErrors();

        $this->assertSame('70000.00', $nota->fresh()->nominal_nota);
        $this->assertSame('70000.00', $this->lpj()->total_realisasi);
    }

    public function test_nota_yang_dihapus_tidak_ikut_dihitung(): void
    {
        $salah = $this->notaLama(80000);

        $this->kirim([
            'hapus_nota' => [$salah->id_bukti_nota],
            'nominal_lama' => [$salah->id_bukti_nota => 80000],
            'bukti_nota' => $this->berkas(1),
            'nominal_nota' => [30000],
        ])->assertSessionHasNoErrors();

        $this->assertSame('30000.00', $this->lpj()->total_realisasi);
    }

    public function test_nominal_tidak_bisa_diubah_saat_lpj_sedang_diperiksa(): void
    {
        $nota = $this->notaLama(40000, 'diajukan');

        $this->kirim(['nominal_lama' => [$nota->id_bukti_nota => 1]])->assertSessionHasErrors('nominal_lama');

        $this->assertSame('40000.00', $nota->fresh()->nominal_nota);
    }

    public function test_tidak_bisa_mengubah_nominal_nota_milik_lpj_lain(): void
    {
        $this->notaLama(40000);
        $lain = BuktiNota::where('id_lpj', '!=', $this->lpj()->id_lpj)->firstOrFail();
        $semula = $lain->nominal_nota;

        $this->kirim(['nominal_lama' => [$lain->id_bukti_nota => 1]])->assertSessionHasErrors('nominal_lama');

        $this->assertSame($semula, $lain->fresh()->nominal_nota);
    }

    private function lpj(): Lpj
    {
        return Lpj::where('id_proposal', $this->proposal->id_proposal)->firstOrFail();
    }

    private function notaLama(?int $nominal, string $status = 'revisi'): BuktiNota
    {
        $lpj = Lpj::create([
            'id_proposal' => $this->proposal->id_proposal,
            'total_realisasi' => 90000,
            'file_lpj' => 'lpj-lama.pdf',
            'status_lpj' => $status,
            'id_pengunggah' => $this->ormawa->id_user,
        ]);

        return BuktiNota::create([
            'id_lpj' => $lpj->id_lpj,
            'nama_file' => 'lama.pdf',
            'file_path' => 'lama.pdf',
            'nominal_nota' => $nominal,
        ]);
    }

    /** @return list<UploadedFile> */
    private function berkas(int $jumlah): array
    {
        return array_map(
            fn (int $i) => UploadedFile::fake()->create("nota{$i}.pdf", 10, 'application/pdf'),
            range(1, $jumlah)
        );
    }

    /** @param array<string, mixed> $data */
    private function kirim(array $data): TestResponse
    {
        return $this->actingAs($this->ormawa)->post(route('lpj.store', $this->proposal), [
            'file_lpj' => UploadedFile::fake()->create('lpj.pdf', 50, 'application/pdf'),
            ...$data,
        ]);
    }
}
