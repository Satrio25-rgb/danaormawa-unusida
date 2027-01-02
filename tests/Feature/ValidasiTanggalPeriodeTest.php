<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\KategoriAnggaranSeeder;
use Database\Seeders\OrmawaAnggaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ValidasiTanggalPeriodeTest extends TestCase
{
    use RefreshDatabase;

    private User $keuangan;

    private User $ormawa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-02 09:00');
        Storage::fake('local');
        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();
        $this->ormawa = User::where('role', 'ormawa')->whereNotNull('id_ormawa')->firstOrFail();
    }

    public function test_nama_periode_harus_dua_tahun_berurutan(): void
    {
        foreach (['abc', '2040/2042', '2040-2041'] as $nama) {
            $this->buka($nama, '2040-09-01', '2041-08-31')->assertSessionHasErrors('periode');
            $this->assertFalse(Anggaran::where('periode', $nama)->exists());
        }
    }

    public function test_periode_baru_tidak_boleh_menimpa_periode_berjalan(): void
    {
        $berjalan = Anggaran::where('status_anggaran', '!=', 'selesai')->orderByDesc('tanggal_akhir')->firstOrFail();

        $this->buka('2040/2041', $berjalan->tanggal_akhir->toDateString(), '2041-08-31')
            ->assertSessionHasErrors('tanggal_mulai');

        $this->buka('2040/2041', $berjalan->tanggal_akhir->copy()->addDay()->toDateString(), '2041-08-31')
            ->assertSessionHasNoErrors();
        $this->assertTrue(Anggaran::where('periode', '2040/2041')->exists());
    }

    public function test_periode_yang_sudah_ditutup_boleh_ditimpa(): void
    {
        $lama = Anggaran::firstOrFail();
        Anggaran::query()->update(['status_anggaran' => 'selesai']);

        $this->buka('2040/2041', $lama->tanggal_mulai->toDateString(), $lama->tanggal_akhir->toDateString())
            ->assertSessionHasNoErrors();
    }

    public function test_tanggal_cair_di_masa_depan_atau_sebelum_disetujui_ditolak(): void
    {
        $proposal = $this->proposal('2027-01-02', 'disetujui');

        foreach (['2027-01-03', '2027-01-01'] as $tanggal) {
            $this->cairkan($proposal, $tanggal)->assertSessionHasErrors('tanggal_cair');
            $this->assertSame('disetujui', $proposal->fresh()->status_proposal);
        }

        $this->cairkan($proposal, '2027-01-02')->assertSessionHasNoErrors();
        $this->assertSame('dicairkan', $proposal->fresh()->status_proposal);
    }

    public function test_lpj_baru_bisa_dikirim_mulai_tanggal_kegiatan(): void
    {
        $proposal = $this->proposal('2027-01-10', 'dicairkan');

        $this->kirimLpj($proposal)->assertSessionHasErrors('id_proposal');
        $this->assertNull($proposal->fresh()->lpj);
        $this->actingAs($this->ormawa)->get(route('lpj.index', ['periode' => '']))
            ->assertSee('LPJ dibuka')
            ->assertDontSee(route('lpj.create', $proposal));

        $this->travelTo('2027-01-10 08:00');
        $this->kirimLpj($proposal)->assertSessionHasNoErrors();
        $this->assertNotNull($proposal->fresh()->lpj);
    }

    private function buka(string $periode, string $mulai, string $akhir)
    {
        return $this->actingAs($this->keuangan)->post(route('anggaran.generate'), [
            'periode' => $periode,
            'tanggal_mulai' => $mulai,
            'tanggal_akhir' => $akhir,
        ]);
    }

    private function proposal(string $tanggalKegiatan, string $status): Proposal
    {
        $anggaran = Anggaran::where('id_ormawa', $this->ormawa->id_ormawa)
            ->where('status_anggaran', 'aktif')
            ->firstOrFail();

        return Proposal::create([
            'id_ormawa' => $this->ormawa->id_ormawa,
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => 'Seminar',
            'tanggal_kegiatan' => $tanggalKegiatan,
            'nominal_pengajuan' => 1000,
            'file_proposal' => 'proposal.pdf',
            'status_proposal' => $status,
            'id_pengaju' => $this->ormawa->id_user,
        ]);
    }

    private function cairkan(Proposal $proposal, string $tanggal)
    {
        return $this->actingAs($this->keuangan)->post(route('verifikasi.pencairan', $proposal), [
            'nominal_cair' => 1000,
            'tanggal_cair' => $tanggal,
            'metode_pencairan' => 'Tunai',
        ]);
    }

    private function kirimLpj(Proposal $proposal)
    {
        return $this->actingAs($this->ormawa)->post(route('lpj.store', $proposal), [
            'file_lpj' => UploadedFile::fake()->create('lpj.pdf', 10, 'application/pdf'),
            'bukti_nota' => [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')],
            'nominal_nota' => [500],
        ]);
    }
}
