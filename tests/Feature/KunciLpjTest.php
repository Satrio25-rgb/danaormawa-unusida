<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use App\Services\LpjService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KunciLpjTest extends TestCase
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

    public function test_lpj_yang_menunggu_verifikasi_tidak_bisa_ditimpa(): void
    {
        $this->kirim(10000)->assertSessionHasNoErrors();
        $semula = $this->lpj();
        $berkas = Storage::disk('local')->allFiles();

        $this->kirim(90000)->assertForbidden();
        $this->actingAs($this->ormawa)->get(route('lpj.create', $this->proposal))->assertForbidden();

        $this->assertSame($semula->file_lpj, $this->lpj()->file_lpj);
        $this->assertSame('10000.00', $this->lpj()->total_realisasi);
        $this->assertSame($berkas, Storage::disk('local')->allFiles());
    }

    public function test_layanan_juga_menolak_lpj_yang_menunggu_verifikasi(): void
    {
        $this->kirim(10000)->assertSessionHasNoErrors();

        $this->expectException(ValidationException::class);

        app(LpjService::class)->uploadLpj(
            $this->proposal->fresh(),
            $this->ormawa,
            [],
            UploadedFile::fake()->create('lpj.pdf', 10, 'application/pdf'),
        );
    }

    public function test_revisi_mengganti_berkas_lpj_dan_membuang_yang_lama(): void
    {
        $this->kirim(10000)->assertSessionHasNoErrors();
        $lama = $this->lpj()->file_lpj;
        $this->lpj()->update(['status_lpj' => 'revisi']);

        $this->kirim(5000)->assertSessionHasNoErrors();

        $this->assertSame('diajukan', $this->lpj()->status_lpj);
        $this->assertSame('15000.00', $this->lpj()->total_realisasi);
        Storage::disk('local')->assertMissing($lama);
        Storage::disk('local')->assertExists($this->lpj()->file_lpj);
    }

    private function kirim(int $nominal): TestResponse
    {
        return $this->actingAs($this->ormawa)->post(route('lpj.store', $this->proposal), [
            'file_lpj' => UploadedFile::fake()->create('lpj.pdf', 10, 'application/pdf'),
            'bukti_nota' => [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')],
            'nominal_nota' => [$nominal],
        ]);
    }

    private function lpj(): Lpj
    {
        return Lpj::where('id_proposal', $this->proposal->id_proposal)->firstOrFail();
    }
}
