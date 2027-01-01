<?php

namespace Tests\Feature;

use App\Models\Ormawa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class EksporRekapAnggaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tamu_tidak_bisa_mengekspor(): void
    {
        $this->get(route('anggaran.ekspor.excel'))->assertRedirect(route('login'));
        $this->get(route('anggaran.ekspor.cetak'))->assertRedirect(route('login'));
    }

    public function test_keuangan_mengunduh_excel_berisi_semua_ormawa(): void
    {
        $sheet = $this->isiSheet(User::where('role', 'keuangan')->firstOrFail());

        foreach (Ormawa::has('anggarans')->pluck('nama_ormawa') as $nama) {
            $this->assertStringContainsString(e($nama), $sheet);
        }
        $this->assertNotFalse(simplexml_load_string($sheet));
    }

    public function test_akun_ormawa_hanya_mendapat_data_sendiri(): void
    {
        $user = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $lain = Ormawa::has('anggarans')->where('id_ormawa', '!=', $user->id_ormawa)->firstOrFail();

        $sheet = $this->isiSheet($user);
        $this->assertStringContainsString(e($user->ormawa->nama_ormawa), $sheet);
        $this->assertStringNotContainsString('>'.e($lain->nama_ormawa).'<', $sheet);

        $this->actingAs($user)->get(route('anggaran.ekspor.cetak'))
            ->assertOk()
            ->assertSee($user->ormawa->nama_ormawa)
            ->assertDontSee('<td>'.e($lain->nama_ormawa).'</td>', false);
    }

    public function test_periode_tanpa_data_tetap_bisa_dibuka(): void
    {
        $this->actingAs(User::where('role', 'keuangan')->firstOrFail())
            ->get(route('anggaran.ekspor.cetak', ['periode' => '1999/2000']))
            ->assertOk()
            ->assertSee('Belum ada data anggaran');
    }

    private function isiSheet(User $user): string
    {
        $response = $this->actingAs($user)->get(route('anggaran.ekspor.excel'))->assertOk();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        return $sheet;
    }
}
