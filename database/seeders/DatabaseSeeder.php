<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\DitolakDiProduksi;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use DitolakDiProduksi;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->tolakDiProduksi();

        $this->call([
            KategoriAnggaranSeeder::class,
            OrmawaAnggaranSeeder::class,
            UserSeeder::class,
            DemoTransaksiSeeder::class,
        ]);
    }
}
