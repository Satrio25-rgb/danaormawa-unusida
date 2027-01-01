<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeringatanBulanKelimaTest extends TestCase
{
    use RefreshDatabase;

    public function test_peringatan_bulan_ke_5_hanya_dikirim_sekali_per_periode(): void
    {
        $this->seed();

        $user = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $anggaran = Anggaran::where('id_ormawa', $user->id_ormawa)
            ->where('status_anggaran', 'aktif')
            ->firstOrFail();

        // Serapan 0% dan hanya anggaran ini yang dievaluasi.
        $anggaran->proposals()->each(fn ($proposal) => $proposal->pencairan()->delete());
        $anggaran->update([
            'saldo_tersedia' => $anggaran->pagu_efektif,
            'tanggal_mulai' => '2026-01-01',
        ]);
        Anggaran::whereKeyNot($anggaran->id_anggaran)->update(['status_anggaran' => 'selesai']);
        Notifikasi::query()->delete();

        foreach (['2026-06-01', '2026-06-02', '2026-06-15', '2026-06-30'] as $tanggal) {
            $this->travelTo($tanggal);
            $this->artisan('anggaran:evaluasi', ['--date' => $tanggal])->assertSuccessful();
        }

        $this->assertSame(1, Notifikasi::where('id_user', $user->id_user)
            ->where('judul', 'Peringatan Evaluasi Bulan ke-5 (Periode '.$anggaran->periode.')')
            ->count());
    }
}
