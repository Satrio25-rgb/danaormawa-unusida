<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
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
}
