<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Notifikasi;
use App\Models\Proposal;
use App\Models\User;
use App\Services\PencairanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenggatLpjTest extends TestCase
{
    use RefreshDatabase;

    private User $ormawa;

    private User $keuangan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['anggaran.tenggat_lpj_hari' => 14, 'anggaran.pengingat_lpj_hari' => 3]);
        $this->travelTo('2027-03-01 09:00');
        $this->seed();

        $this->ormawa = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();

        // Hanya proposal buatan tes ini yang menunggu LPJ.
        Proposal::where('status_proposal', 'dicairkan')->update(['status_proposal' => 'selesai']);
        Notifikasi::query()->delete();
    }

    public function test_tenggat_dihitung_dari_tanggal_yang_paling_akhir(): void
    {
        $cairBelakangan = $this->proposalCair('2027-03-01', '2027-03-10');
        $kegiatanBelakangan = $this->proposalCair('2027-03-20', '2027-03-10');

        $this->assertSame('2027-03-24', $cairBelakangan->tenggatLpj()->toDateString());
        $this->assertSame('2027-04-03', $kegiatanBelakangan->tenggatLpj()->toDateString());
    }

    public function test_belum_terlambat_pada_hari_tenggat(): void
    {
        $proposal = $this->proposalCair('2027-03-01', '2027-03-01');

        $this->travelTo('2027-03-15 23:00');
        $this->assertSame(0, $proposal->sisaHariLpj());
        $this->assertFalse(Proposal::lpjTerlambat()->whereKey($proposal->id_proposal)->exists());

        $this->travelTo('2027-03-16 00:01');
        $this->assertSame(-1, $proposal->sisaHariLpj());
        $this->assertTrue(Proposal::lpjTerlambat()->whereKey($proposal->id_proposal)->exists());
    }

    public function test_pengingat_dan_keterlambatan_masing_masing_dikirim_sekali(): void
    {
        $this->proposalCair('2027-03-01', '2027-03-01');

        $this->ingatkan('2027-03-11');
        $this->assertSame(0, $this->jumlahNotifikasi('Tenggat LPJ Sudah Dekat'));

        $this->ingatkan('2027-03-12');
        $this->ingatkan('2027-03-13');
        $this->assertSame(1, $this->jumlahNotifikasi('Tenggat LPJ Sudah Dekat'));

        $this->ingatkan('2027-03-16');
        $this->ingatkan('2027-03-17');
        $this->assertSame(1, $this->jumlahNotifikasi('LPJ Terlambat'));
    }

    public function test_lpj_yang_sudah_diserahkan_tidak_diingatkan(): void
    {
        $proposal = $this->proposalCair('2027-03-01', '2027-03-01');
        Lpj::create([
            'id_proposal' => $proposal->id_proposal,
            'total_realisasi' => 1000,
            'file_lpj' => 'lpj.pdf',
            'status_lpj' => 'diajukan',
            'id_pengunggah' => $this->ormawa->id_user,
        ]);

        $this->ingatkan('2027-04-01');

        $this->assertSame(0, Notifikasi::count());
        $this->assertNull($proposal->fresh()->sisaHariLpj());
    }

    public function test_pembatalan_pencairan_mengulang_pengingat(): void
    {
        $proposal = $this->proposalCair('2027-03-01', '2027-03-01');
        $this->ingatkan('2027-03-16');

        app(PencairanService::class)->batalkanPencairan(
            $proposal,
            $this->keuangan,
            $proposal->pencairan->id_pencairan,
            'Salah input'
        );

        $this->assertNull($proposal->fresh()->terlambat_lpj_pada);
        $this->assertNull($proposal->fresh()->pengingat_lpj_pada);
    }

    public function test_halaman_lpj_menampilkan_dan_menyaring_yang_terlambat(): void
    {
        $this->proposalCair('2027-03-01', '2027-03-01', 'Kegiatan Telat');
        $this->proposalCair('2027-03-18', '2027-03-18', 'Kegiatan Baru');
        $this->travelTo('2027-03-20');

        $this->actingAs($this->keuangan)->get(route('lpj.index', ['periode' => '', 'terlambat' => 1]))
            ->assertOk()
            ->assertSee('Terlambat 5 hari')
            ->assertSee('Kegiatan Telat')
            ->assertDontSee('Kegiatan Baru');

        $this->actingAs($this->ormawa)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Terlambat 5 hari');
    }

    public function test_ormawa_lain_tidak_melihat_keterlambatan_milik_orang(): void
    {
        $this->proposalCair('2027-03-01', '2027-03-01', 'Kegiatan Telat');
        $this->travelTo('2027-03-20');
        $lain = User::where('role', 'ormawa')->where('id_ormawa', '!=', $this->ormawa->id_ormawa)->firstOrFail();

        $this->actingAs($lain)->get(route('lpj.index', ['periode' => '', 'terlambat' => 1]))
            ->assertOk()
            ->assertDontSee('Kegiatan Telat')
            ->assertSee('Tidak ada LPJ yang terlambat.');
    }

    private function proposalCair(string $tanggalKegiatan, string $tanggalCair, string $judul = 'Seminar'): Proposal
    {
        $anggaran = Anggaran::where('id_ormawa', $this->ormawa->id_ormawa)
            ->where('status_anggaran', 'aktif')
            ->firstOrFail();

        $proposal = Proposal::create([
            'id_ormawa' => $this->ormawa->id_ormawa,
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => $judul,
            'tanggal_kegiatan' => $tanggalKegiatan,
            'nominal_pengajuan' => 1000,
            'file_proposal' => 'proposal.pdf',
            'status_proposal' => 'disetujui',
            'id_pengaju' => $this->ormawa->id_user,
        ]);

        // Pencairan dicatat pada harinya, karena tanggal di masa depan ditolak.
        $sekarang = now();
        $this->travelTo($sekarang->max($tanggalCair));
        app(PencairanService::class)->prosesPencairan($proposal, $this->keuangan, ['tanggal_cair' => $tanggalCair]);
        $this->travelTo($sekarang);
        Notifikasi::query()->delete();

        return $proposal->fresh();
    }

    private function ingatkan(string $tanggal): void
    {
        $this->artisan('lpj:ingatkan', ['--date' => $tanggal])->assertSuccessful();
    }

    private function jumlahNotifikasi(string $judul): int
    {
        return Notifikasi::where('id_user', $this->ormawa->id_user)->where('judul', $judul)->count();
    }
}
