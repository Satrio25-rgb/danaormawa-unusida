<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontrolBawaanBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_tidak_memakai_confirm_bawaan_browser(): void
    {
        foreach (glob(resource_path('views/*/*.blade.php')) as $view) {
            $this->assertStringNotContainsString('confirm(', file_get_contents($view), $view);
        }
    }

    public function test_nominal_realokasi_menerima_angka_bulat_berapa_pun(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();

        $this->actingAs($dpm)->get(route('realokasi.index'))
            ->assertOk()
            ->assertDontSee('step="1000"', false)
            ->assertSee('min="1" step="1"', false);
    }

    public function test_pesan_konfirmasi_reset_password_aman_untuk_tanda_kutip(): void
    {
        $this->seed(DatabaseSeeder::class);
        $keuangan = User::where('role', 'keuangan')->firstOrFail();
        User::where('email', 'semitatari@unusida.ac.id')->update(['email' => "o'brien@unusida.ac.id"]);

        $this->actingAs($keuangan)->get(route('users.index'))
            ->assertOk()
            ->assertSee('data-confirm="Reset password untuk akun o&#039;brien@unusida.ac.id?', false);
    }
}
