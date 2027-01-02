<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\Realokasi;
use App\Models\User;
use App\Services\RealokasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TemuanPengujianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_nominal_proposal_menerima_kelipatan_satu_rupiah(): void
    {
        $user = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();

        $this->actingAs($user)->get(route('proposal.create'))
            ->assertOk()
            ->assertSee('min="1" step="1"', false);
    }

    public function test_draf_tidak_bisa_disetujui_bila_dananya_sudah_terpakai_draf_lain(): void
    {
        $validator = User::where('role', 'kemahasiswaan')->firstOrFail();
        $lama = Realokasi::where('status_realokasi', 'draf')->firstOrFail();
        $asal = Anggaran::findOrFail($lama->id_anggaran_asal);
        $lama->update(['nominal_realokasi' => $asal->saldo_tersedia]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('melebihi sisa dana beku');

        app(RealokasiService::class)->validasiDraf($lama, $validator, 'disetujui');
    }
}
