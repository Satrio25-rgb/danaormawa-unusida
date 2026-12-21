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
use Tests\TestCase;

class VerifikasiStatusBasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_verifikasi_dengan_status_basi_ditolak_setelah_dana_cair(): void
    {
        Storage::fake('local');
        $this->seed([KategoriAnggaranSeeder::class, OrmawaAnggaranSeeder::class, UserSeeder::class]);

        $anggaran = Anggaran::where('status_anggaran', 'aktif')->whereHas('ormawa.users')->firstOrFail();
        $pengaju = User::where('id_ormawa', $anggaran->id_ormawa)->firstOrFail();
        $kemahasiswaan = User::where('role', 'kemahasiswaan')->firstOrFail();
        $keuangan = User::where('role', 'keuangan')->firstOrFail();
        $service = app(ProposalService::class);

        $proposal = $service->ajukanProposal($pengaju, [
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => 'Seminar',
            'tanggal_kegiatan' => '2026-12-30',
            'nominal_pengajuan' => 100000,
        ], UploadedFile::fake()->create('proposal.pdf', 1));

        // Mewakili permintaan kedua yang memuat proposal sebelum diproses.
        $basi = Proposal::findOrFail($proposal->id_proposal);

        $service->verifikasiProposal($proposal, $kemahasiswaan, 'disetujui');
        app(PencairanService::class)->prosesPencairan($proposal->fresh(), $keuangan, []);

        try {
            $service->verifikasiProposal($basi, $kemahasiswaan, 'disetujui');
            $this->fail('Verifikasi dengan status basi seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status_proposal', $e->errors());
        }

        $this->assertSame('dicairkan', $proposal->fresh()->status_proposal);
    }
}
