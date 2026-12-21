<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Ormawa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Tests\TestCase;

class RealokasiViewEscapingTest extends TestCase
{
    use RefreshDatabase;

    public function test_nama_ormawa_pada_tombol_pilih_sumber_di_escape_aman_untuk_js_dan_html(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        // UKM Semita Tari memiliki anggaran dibekukan pada data seeder (lihat tes alur utama).
        $ukm = User::where('email', 'semitatari@unusida.ac.id')->firstOrFail();
        $anggaranBeku = Anggaran::where('id_ormawa', $ukm->id_ormawa)->where('periode', '2026/2027')->firstOrFail();
        $this->assertSame('dibekukan', $anggaranBeku->status_anggaran);

        $nama = 'Semita "Tari" O\'Brien </script><b>x</b>';
        Ormawa::whereKey($ukm->id_ormawa)->update(['nama_ormawa' => $nama]);

        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $response = $this->actingAs($dpm)->get(route('realokasi.index'));

        $response->assertOk();

        // Argumen kedua pilihSumber(...) harus berupa literal JS yang aman di dalam atribut HTML.
        $literal = Js::from($nama)->toHtml();
        $response->assertSee('pilihSumber('.$anggaranBeku->id_anggaran.', '.$literal.', ', false);

        // Tanda kutip dan tag dari nama tidak boleh muncul mentah di dalam atribut onclick.
        $html = $response->getContent();
        preg_match('/onclick="(pilihSumber\([^"]*\))"/', $html, $cocok);
        $this->assertNotEmpty($cocok, 'Atribut onclick pilihSumber tidak ditemukan / terpotong oleh tanda kutip.');
        $this->assertStringNotContainsString('</script>', $cocok[1]);
        $this->assertStringNotContainsString('<b>', $cocok[1]);

        // Nama mentah berisi tag HTML tidak boleh lolos di bagian mana pun halaman.
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }
}
