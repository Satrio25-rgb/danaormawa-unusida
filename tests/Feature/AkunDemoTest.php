<?php

namespace Tests\Feature;

use App\Models\KategoriAnggaran;
use App\Models\Ormawa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoTransaksiSeeder;
use Database\Seeders\KategoriAnggaranSeeder;
use Database\Seeders\OrmawaAnggaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AkunDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombol_akun_demo_tampil_di_local(): void
    {
        $this->app['env'] = 'local';

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Demo')
            ->assertSee('fillDemo', false);
    }

    public function test_tombol_akun_demo_tersembunyi_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Akun Demo')
            ->assertDontSee('fillDemo', false)
            ->assertDontSee('birokeuangan@unusida.ac.id');
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function seederDemo(): array
    {
        return [
            'semua' => [DatabaseSeeder::class],
            'akun' => [UserSeeder::class],
            'ormawa dan saldo' => [OrmawaAnggaranSeeder::class],
            'transaksi' => [DemoTransaksiSeeder::class],
        ];
    }

    #[DataProvider('seederDemo')]
    public function test_seeder_demo_ditolak_di_production(string $seeder): void
    {
        $this->app['env'] = 'production';

        try {
            $this->app->make($seeder)->setContainer($this->app)->__invoke();
            $this->fail($seeder.' seharusnya ditolak di production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('ditolak di production', $e->getMessage());
        }

        $this->assertSame(0, User::count());
        $this->assertSame(0, Ormawa::count());
        $this->assertSame(0, KategoriAnggaran::count());
    }

    public function test_seeder_kategori_tetap_boleh_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->app->make(KategoriAnggaranSeeder::class)->setContainer($this->app)->__invoke();

        $this->assertSame(4, KategoriAnggaran::count());
    }
}
