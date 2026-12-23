<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PencarianPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_bisa_dicari(): void
    {
        $this->seed();
        $admin = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();

        $this->actingAs($admin)->get(route('users.index', ['cari' => 'himainformatika']))
            ->assertOk()
            ->assertSee('himainformatika@unusida.ac.id')
            ->assertDontSee('futsal@unusida.ac.id');

        $this->actingAs($admin)->get(route('users.index', ['cari' => 'tidakadaakunini']))
            ->assertOk()
            ->assertSee('Tidak ada akun yang cocok');
    }
}
