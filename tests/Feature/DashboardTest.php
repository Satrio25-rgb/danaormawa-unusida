<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function peran(): array
    {
        return [
            'ormawa' => ['himainformatika@unusida.ac.id'],
            'dpm' => ['dpm@unusida.ac.id'],
        ];
    }

    #[DataProvider('peran')]
    public function test_dashboard_tampil_tanpa_data_grafik_yang_tidak_dipakai(string $email): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', $email)->firstOrFail();

        // Periode tanpa anggaran ikut diuji karena memakai jalur cadangan.
        foreach ([[], ['periode' => '1999/2000']] as $parameter) {
            $response = $this->actingAs($user)->get(route('dashboard', $parameter))->assertOk();

            foreach (['chartBulanan', 'chartKategori', 'sparklineData', 'totalRealisasiKampus', 'ormawaAktif'] as $kunci) {
                $response->assertViewMissing($kunci);
            }
        }
    }
}
