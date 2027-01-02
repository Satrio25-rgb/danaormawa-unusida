<?php

namespace Database\Seeders;

use App\Models\KategoriAnggaran;
use Illuminate\Database\Seeder;

class KategoriAnggaranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kategoris = [
            [
                'nama_kategori' => 'HIMA & UKM',
                'default_pagu' => 4091205.00,
                'deskripsi' => 'Standar pagu anggaran tahunan untuk Himpunan Mahasiswa (HIMA) dan Unit Kegiatan Mahasiswa (UKM).',
            ],
            [
                'nama_kategori' => 'BEM Fakultas',
                'default_pagu' => 5971200.00,
                'deskripsi' => 'Standar pagu anggaran tahunan untuk Badan Eksekutif Mahasiswa tingkat Fakultas.',
            ],
            [
                'nama_kategori' => 'DPM',
                'default_pagu' => 9614565.00,
                'deskripsi' => 'Standar pagu anggaran tahunan untuk Dewan Perwakilan Mahasiswa (Legislatif).',
            ],
            [
                'nama_kategori' => 'BEM Universitas',
                'default_pagu' => 13749310.00,
                'deskripsi' => 'Standar pagu anggaran tahunan untuk Badan Eksekutif Mahasiswa tingkat Universitas.',
            ],
        ];

        foreach ($kategoris as $kategori) {
            KategoriAnggaran::updateOrCreate(
                ['nama_kategori' => $kategori['nama_kategori']],
                $kategori
            );
        }
    }
}
