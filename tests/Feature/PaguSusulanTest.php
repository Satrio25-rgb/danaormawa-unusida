<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Ormawa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaguSusulanTest extends TestCase
{
    use RefreshDatabase;

    private User $keuangan;

    private Anggaran $acuan;

    private Ormawa $baru;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->keuangan = User::where('role', 'keuangan')->firstOrFail();
        $this->acuan = Anggaran::where('status_anggaran', 'aktif')->orderBy('tanggal_mulai')->firstOrFail();
        $this->baru = Ormawa::create(['nama_ormawa' => 'UKM Robotika', 'jenis_ormawa' => 'UKM', 'status_aktif' => true]);
    }

    public function test_ormawa_baru_mendapat_pagu_di_periode_berjalan_tanpa_mengubah_yang_lama(): void
    {
        $lama = Anggaran::orderBy('id_anggaran')->get(['id_anggaran', 'saldo_tersedia', 'tanggal_mulai'])->toArray();
        $mulai = $this->acuan->tanggal_mulai->copy()->addMonths(3)->toDateString();

        $this->generate($mulai)->assertSessionHas('success');

        $susulan = Anggaran::where('id_ormawa', $this->baru->id_ormawa)->sole();
        $this->assertSame($this->acuan->periode, $susulan->periode);
        $this->assertSame($mulai, $susulan->tanggal_mulai->toDateString());
        $this->assertSame($this->akhirPeriode(), $susulan->tanggal_akhir->toDateString());
        $this->assertSame($lama, Anggaran::whereKeyNot($susulan->id_anggaran)->orderBy('id_anggaran')
            ->get(['id_anggaran', 'saldo_tersedia', 'tanggal_mulai'])->toArray());
    }

    public function test_tanggal_mulai_susulan_harus_di_dalam_periode(): void
    {
        $this->generate(Carbon::parse($this->akhirPeriode())->addDay()->toDateString())
            ->assertSessionHasErrors('tanggal_mulai');

        $this->assertFalse(Anggaran::where('id_ormawa', $this->baru->id_ormawa)->exists());
    }

    public function test_periode_yang_sudah_ditutup_tidak_menerima_susulan(): void
    {
        Anggaran::where('periode', $this->acuan->periode)->update(['status_anggaran' => 'selesai']);

        $this->generate($this->acuan->tanggal_mulai->toDateString())->assertSessionHasErrors('periode');

        $this->assertFalse(Anggaran::where('id_ormawa', $this->baru->id_ormawa)->exists());
    }

    private function akhirPeriode(): string
    {
        return Carbon::parse(Anggaran::where('periode', $this->acuan->periode)->max('tanggal_akhir'))->toDateString();
    }

    private function generate(string $mulai)
    {
        return $this->actingAs($this->keuangan)->post(route('anggaran.generate'), [
            'periode' => $this->acuan->periode,
            'tanggal_mulai' => $mulai,
            'tanggal_akhir' => $this->acuan->tanggal_akhir->copy()->addYear()->toDateString(),
        ]);
    }
}
