<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ZonaWaktuTest extends TestCase
{
    use RefreshDatabase;

    public function test_hari_berganti_mengikuti_wib(): void
    {
        // 1 Januari 18.00 UTC sama dengan 2 Januari 01.00 WIB.
        $this->travelTo(Carbon::parse('2027-01-01 18:00:00', 'UTC'));

        $this->assertSame('2027-01-02 01:00', now()->format('Y-m-d H:i'));
    }

    public function test_evaluasi_anggaran_dijadwalkan_pukul_00_05_wib(): void
    {
        $this->artisan('schedule:list');

        $evaluasi = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'anggaran:evaluasi'));

        $this->travelTo(Carbon::parse('2027-01-02 00:05:00', 'Asia/Jakarta'));
        $this->assertTrue($evaluasi->isDue($this->app));

        $this->travelTo(Carbon::parse('2027-01-02 07:05:00', 'Asia/Jakarta'));
        $this->assertFalse($evaluasi->isDue($this->app));
    }

    public function test_migrasi_menggeser_waktu_lama_ke_wib_dan_bisa_dibatalkan(): void
    {
        DB::table('ormawa')->insert([
            'nama_ormawa' => 'Uji',
            'jenis_ormawa' => 'UKM',
            'created_at' => '2027-01-01 18:30:00',
            'updated_at' => null,
        ]);
        $migrasi = require database_path('migrations/2027_01_02_000004_geser_waktu_utc_ke_wib.php');

        $migrasi->up();
        $baris = DB::table('ormawa')->where('nama_ormawa', 'Uji')->first();
        $this->assertSame('2027-01-02 01:30:00', $baris->created_at);
        $this->assertNull($baris->updated_at);

        $migrasi->down();
        $this->assertSame('2027-01-01 18:30:00', DB::table('ormawa')->where('nama_ormawa', 'Uji')->value('created_at'));
    }
}
