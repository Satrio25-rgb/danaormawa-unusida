<?php

namespace Tests\Feature;

use App\Models\Lpj;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RingkasanLpjPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    // Tamu melihat halaman ringkasan, bukan berkas LPJ.
    public function test_tamu_hanya_mendapat_ringkasan_dari_data(): void
    {
        $lpj = Lpj::where('status_lpj', 'valid')->firstOrFail();

        $this->get(route('public.lpj.file', $lpj))
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=utf-8')
            ->assertSee($lpj->proposal->judul_kegiatan)
            ->assertDontSee($lpj->file_lpj);

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get(route('files.lpj', $lpj))->assertRedirect(route('login'));
    }

    // Migration menghapus salinan lama tanpa kehilangan berkas satu-satunya.
    public function test_migration_membersihkan_salinan_publik_lama(): void
    {
        [$biasa, $tanpaPrivat] = Lpj::where('status_lpj', 'valid')->take(2)->get()->all();
        Storage::disk('public')->put('2026-2027/ringkasan-lpj/a.pdf', 'salinan');
        Storage::disk('public')->put('2026-2027/ringkasan-lpj/b.pdf', 'satu-satunya');
        Storage::disk('public')->put('2026-2027/ringkasan-lpj/yatim.pdf', 'yatim');
        Storage::disk('local')->delete($tanpaPrivat->file_lpj);
        $biasa->update(['file_lpj_publik' => '2026-2027/ringkasan-lpj/a.pdf']);
        $tanpaPrivat->update(['file_lpj_publik' => '2026-2027/ringkasan-lpj/b.pdf']);

        (require database_path('migrations/2027_01_02_000000_hapus_berkas_lpj_dari_public_disk.php'))->up();

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull($biasa->fresh()->file_lpj_publik);
        $this->assertSame($biasa->file_lpj, $biasa->fresh()->file_lpj);
        $this->assertSame('satu-satunya', Storage::disk('local')->get($tanpaPrivat->fresh()->file_lpj));
    }
}
