<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\BuktiNota;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HapusBuktiNotaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Proposal $proposal;

    private Lpj $lpj;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->user = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $anggaran = Anggaran::where('id_ormawa', $this->user->id_ormawa)
            ->where('periode', '2026/2027')
            ->firstOrFail();

        $this->proposal = Proposal::create([
            'id_ormawa' => $anggaran->id_ormawa,
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => 'Kegiatan Uji',
            'tanggal_kegiatan' => now()->toDateString(),
            'nominal_pengajuan' => 100000,
            'file_proposal' => 'proposal.pdf',
            'status_proposal' => 'dicairkan',
            'id_pengaju' => $this->user->id_user,
        ]);

        $this->lpj = Lpj::create([
            'id_proposal' => $this->proposal->id_proposal,
            'total_realisasi' => 90000,
            'file_lpj' => 'lpj-lama.pdf',
            'file_nota' => 'nota-salah.jpg',
            'status_lpj' => 'revisi',
            'id_pengunggah' => $this->user->id_user,
            'tanggal_upload' => now(),
        ]);
    }

    private function nota(string $path, ?Lpj $lpj = null): BuktiNota
    {
        Storage::disk('local')->put($path, 'isi');

        return BuktiNota::create([
            'id_lpj' => ($lpj ?? $this->lpj)->id_lpj,
            'nama_file' => $path,
            'file_path' => $path,
            'nominal_nota' => 45000,
        ]);
    }

    /** @param array<string, mixed> $tambahan */
    private function kirimRevisi(array $tambahan)
    {
        return $this->actingAs($this->user)->post(route('lpj.store', $this->proposal), [
            'file_lpj' => UploadedFile::fake()->create('lpj.pdf', 50, 'application/pdf'),
            ...$tambahan,
        ]);
    }

    public function test_nota_yang_dicentang_terhapus_beserta_berkasnya(): void
    {
        $salah = $this->nota('nota-salah.jpg');
        $benar = $this->nota('nota-benar.jpg');

        $this->kirimRevisi(['hapus_nota' => [$salah->id_bukti_nota]])->assertSessionHasNoErrors();

        $this->assertModelMissing($salah);
        $this->assertModelExists($benar);
        Storage::disk('local')->assertMissing('nota-salah.jpg');
        Storage::disk('local')->assertExists('nota-benar.jpg');
        $this->assertSame('nota-benar.jpg', $this->lpj->fresh()->file_nota);
    }

    public function test_semua_nota_lama_boleh_diganti(): void
    {
        $salah = $this->nota('nota-salah.jpg');

        $this->kirimRevisi([
            'hapus_nota' => [$salah->id_bukti_nota],
            'bukti_nota' => [UploadedFile::fake()->create('baru.pdf', 20, 'application/pdf')],
            'nominal_nota' => [60000],
        ])->assertSessionHasNoErrors();

        $lpj = $this->lpj->fresh('buktiNotas');
        $this->assertSame(['baru.pdf'], $lpj->buktiNotas->pluck('nama_file')->all());
        $this->assertSame($lpj->buktiNotas->first()->file_path, $lpj->file_nota);
    }

    public function test_tidak_boleh_menghapus_semua_nota_tanpa_pengganti(): void
    {
        $salah = $this->nota('nota-salah.jpg');

        $this->kirimRevisi(['hapus_nota' => [$salah->id_bukti_nota]])->assertSessionHasErrors('bukti_nota');

        $this->assertModelExists($salah);
        Storage::disk('local')->assertExists('nota-salah.jpg');
    }

    public function test_tidak_bisa_menghapus_nota_milik_lpj_lain(): void
    {
        $this->nota('nota-salah.jpg');
        $lain = BuktiNota::where('id_lpj', '!=', $this->lpj->id_lpj)->firstOrFail();

        $this->kirimRevisi(['hapus_nota' => [$lain->id_bukti_nota]])->assertSessionHasErrors('hapus_nota');

        $this->assertModelExists($lain);
    }

    public function test_nota_tidak_bisa_dihapus_saat_lpj_sedang_diperiksa(): void
    {
        $this->lpj->update(['status_lpj' => 'diajukan']);
        $satu = $this->nota('nota-salah.jpg');
        $this->nota('nota-benar.jpg');

        $this->kirimRevisi(['hapus_nota' => [$satu->id_bukti_nota]])->assertSessionHasErrors('hapus_nota');

        $this->assertModelExists($satu);
    }

    public function test_berkas_yang_dipakai_bersama_tidak_ikut_terhapus(): void
    {
        $salah = $this->nota('nota-salah.jpg');
        $this->nota('nota-benar.jpg');
        $this->nota('nota-salah.jpg', Lpj::where('id_lpj', '!=', $this->lpj->id_lpj)->firstOrFail());

        $this->kirimRevisi(['hapus_nota' => [$salah->id_bukti_nota]])->assertSessionHasNoErrors();

        $this->assertModelMissing($salah);
        Storage::disk('local')->assertExists('nota-salah.jpg');
    }

    public function test_form_revisi_menampilkan_pilihan_hapus(): void
    {
        $nota = $this->nota('nota-salah.jpg');

        $this->actingAs($this->user)->get(route('lpj.create', $this->proposal))
            ->assertOk()
            ->assertSee('name="hapus_nota[]" value="'.$nota->id_bukti_nota.'"', false);
    }
}
