<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\PembatalanPencairan;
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
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PembatalanPencairanTest extends TestCase
{
    use RefreshDatabase;

    private Anggaran $anggaran;

    private User $pengaju;

    private User $keuangan;

    private Proposal $proposal;

    private float $saldoAwal;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $this->anggaran = Anggaran::where('status_anggaran', 'aktif')->whereHas('ormawa.users')->firstOrFail();
        $this->pengaju = User::where('id_ormawa', $this->anggaran->id_ormawa)->firstOrFail();
        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();
        $this->saldoAwal = (float) $this->anggaran->saldo_tersedia;

        $service = app(ProposalService::class);
        $this->proposal = $service->ajukanProposal($this->pengaju, [
            'id_anggaran' => $this->anggaran->id_anggaran,
            'judul_kegiatan' => 'Seminar',
            'tanggal_kegiatan' => '2026-12-30',
            'nominal_pengajuan' => 100000,
        ], UploadedFile::fake()->create('proposal.pdf', 1));
        $service->verifikasiProposal($this->proposal, User::where('role', 'kemahasiswaan')->firstOrFail(), 'disetujui');
        app(PencairanService::class)->prosesPencairan($this->proposal->fresh(), $this->keuangan, ['nominal_cair' => 90000]);
    }

    public function test_pembatalan_mengembalikan_saldo_dan_menyimpan_riwayat(): void
    {
        $this->batalkan($this->keuangan)->assertRedirect();

        $this->assertSame($this->saldoAwal, (float) $this->anggaran->fresh()->saldo_tersedia);
        $this->assertSame('disetujui', $this->proposal->fresh()->status_proposal);
        $this->assertDatabaseCount('pencairan', 0);

        $riwayat = PembatalanPencairan::sole();
        $this->assertSame('90000.00', $riwayat->nominal_cair);
        $this->assertSame('Salah nominal', $riwayat->alasan);
        $this->assertSame($this->keuangan->nama, $riwayat->nama_pembatal);
        $this->assertDatabaseHas('notifikasi', ['id_user' => $this->pengaju->id_user, 'judul' => 'Pencairan Dana Dibatalkan']);
    }

    public function test_setelah_dibatalkan_bisa_dicairkan_ulang_dengan_nominal_benar(): void
    {
        $this->batalkan($this->keuangan);

        app(PencairanService::class)->prosesPencairan($this->proposal->fresh(), $this->keuangan, ['nominal_cair' => 100000]);

        $this->assertSame($this->saldoAwal - 100000, (float) $this->anggaran->fresh()->saldo_tersedia);
        $this->assertSame(100000.0, $this->anggaran->fresh()->dana_terpakai);
    }

    public function test_formulir_lama_tidak_membatalkan_pencairan_yang_baru(): void
    {
        $idLama = $this->proposal->pencairan()->value('id_pencairan');
        $this->batalkan($this->keuangan);
        app(PencairanService::class)->prosesPencairan($this->proposal->fresh(), $this->keuangan, ['nominal_cair' => 100000]);

        $this->batalkan($this->keuangan, $idLama)->assertSessionHasErrors('id_pencairan');

        $this->assertDatabaseCount('pencairan', 1);
        $this->assertDatabaseCount('pembatalan_pencairan', 1);
    }

    public function test_hanya_keuangan_yang_boleh_membatalkan(): void
    {
        foreach (['kemahasiswaan', 'dpm', 'ormawa'] as $role) {
            $this->batalkan(User::where('role', $role)->firstOrFail())->assertForbidden();
        }

        $this->assertDatabaseCount('pencairan', 1);
    }

    public function test_alasan_wajib_diisi(): void
    {
        $this->batalkan($this->keuangan, null, '')->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('pencairan', 1);
    }

    public function test_tidak_bisa_dibatalkan_setelah_lpj_diunggah(): void
    {
        Lpj::create([
            'id_proposal' => $this->proposal->id_proposal,
            'total_realisasi' => 90000,
            'file_lpj' => 'lpj.pdf',
            'status_lpj' => 'diajukan',
            'id_pengunggah' => $this->pengaju->id_user,
        ]);

        $this->batalkan($this->keuangan)->assertForbidden();
        $this->assertDatabaseCount('pencairan', 1);
    }

    public function test_tidak_bisa_dibatalkan_setelah_periode_ditutup(): void
    {
        $this->anggaran->update(['status_anggaran' => 'selesai']);

        $this->batalkan($this->keuangan)->assertForbidden();
        $this->assertDatabaseCount('pencairan', 1);
    }

    public function test_unggah_lpj_dengan_data_basi_ditolak_setelah_dibatalkan(): void
    {
        $basi = Proposal::with(['anggaran', 'ormawa', 'lpj'])->findOrFail($this->proposal->id_proposal);
        $this->batalkan($this->keuangan);
        $berkasSebelum = Storage::disk('local')->allFiles();

        try {
            app(LpjService::class)->uploadLpj(
                $basi,
                $this->pengaju,
                [],
                UploadedFile::fake()->create('lpj.pdf', 1),
                [UploadedFile::fake()->create('nota.pdf', 1)],
                [],
                [90000]
            );
            $this->fail('LPJ untuk proposal yang pencairannya dibatalkan seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_proposal', $e->errors());
        }

        $this->assertDatabaseCount('lpj', 0);
        $this->assertSame($berkasSebelum, Storage::disk('local')->allFiles());
    }

    public function test_tombol_batal_hanya_tampil_untuk_keuangan_dan_riwayat_tetap_terlihat(): void
    {
        $url = route('verifikasi.index', ['tab' => 'arsip', 'selected' => $this->proposal->id_proposal]);

        $this->actingAs($this->keuangan)->get($url)->assertOk()->assertSee('Batalkan Pencairan');
        $this->actingAs(User::where('role', 'kemahasiswaan')->firstOrFail())->get($url)
            ->assertOk()->assertDontSee('Batalkan Pencairan');

        $this->batalkan($this->keuangan);

        $this->actingAs($this->keuangan)
            ->get(route('verifikasi.index', ['tab' => 'pencairan', 'selected' => $this->proposal->id_proposal]))
            ->assertOk()
            ->assertSee('Riwayat Pembatalan Pencairan')
            ->assertSee('Salah nominal');
    }

    private function batalkan(User $user, ?int $idPencairan = null, string $alasan = 'Salah nominal'): TestResponse
    {
        return $this->actingAs($user)->post(route('verifikasi.pencairan.batal', $this->proposal), [
            'id_pencairan' => $idPencairan ?? $this->proposal->pencairan()->value('id_pencairan') ?? 0,
            'alasan' => $alasan,
        ]);
    }
}
