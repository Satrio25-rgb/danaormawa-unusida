<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifikasi_dibagi_per_halaman(): void
    {
        $this->seed();
        $user = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        Notifikasi::where('id_user', $user->id_user)->delete();
        foreach (range(1, 16) as $i) {
            Notifikasi::create(['id_user' => $user->id_user, 'judul' => "Uji $i", 'pesan' => 'Isi', 'jenis' => 'peringatan']);
        }

        $this->actingAs($user)->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Halaman 1 dari 2');
        $this->actingAs($user)->get(route('notifikasi.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Halaman 2 dari 2');
    }

    public function test_arsip_verifikasi_dibagi_per_halaman(): void
    {
        $this->seed();
        $biro = User::where('role', 'kemahasiswaan')->firstOrFail();
        $contoh = Proposal::firstOrFail();
        foreach (range(1, 12) as $i) {
            Proposal::create([...$contoh->only(['id_ormawa', 'id_anggaran', 'id_pengaju', 'file_proposal']),
                'judul_kegiatan' => "Arsip Uji $i", 'tanggal_kegiatan' => now(),
                'nominal_pengajuan' => 1000, 'status_proposal' => 'ditolak']);
        }
        $total = Proposal::whereIn('status_proposal', ['dicairkan', 'selesai', 'ditolak'])->count();

        $this->actingAs($biro)->get(route('verifikasi.index', ['tab' => 'arsip']))
            ->assertOk()
            ->assertViewHas('proposals', fn ($p) => $p->count() === 10 && $p->total() === $total)
            ->assertSee('tab=arsip&amp;page=2', false);

        // Item di halaman 2 tetap bisa dibuka lewat "selected".
        $kedua = $this->actingAs($biro)->get(route('verifikasi.index', ['tab' => 'arsip', 'page' => 2]))->assertOk();
        $id = $kedua->viewData('proposals')->first()->id_proposal;
        $this->actingAs($biro)->get(route('verifikasi.index', ['tab' => 'arsip', 'selected' => $id]))
            ->assertViewHas('selectedProposal', fn ($p) => $p->id_proposal === $id);
    }

    public function test_pencarian_verifikasi_tidak_menembus_filter_tab(): void
    {
        $this->seed();
        $biro = User::where('role', 'kemahasiswaan')->firstOrFail();
        $arsip = Proposal::with('ormawa')->whereIn('status_proposal', ['dicairkan', 'selesai'])->firstOrFail();

        $this->actingAs($biro)
            ->get(route('verifikasi.index', ['tab' => 'proposal', 'q' => $arsip->ormawa->nama_ormawa]))
            ->assertOk()
            ->assertViewHas('proposals', fn ($p) => $p->getCollection()->every(
                fn (Proposal $item) => in_array($item->status_proposal, ['diajukan', 'revisi'], true)
            ));
    }
}
