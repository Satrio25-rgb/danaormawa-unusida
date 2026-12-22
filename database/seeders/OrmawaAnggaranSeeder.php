<?php

namespace Database\Seeders;

use App\Models\Anggaran;
use App\Models\KategoriAnggaran;
use App\Models\Ormawa;
use Database\Seeders\Concerns\DitolakDiProduksi;
use Illuminate\Database\Seeder;

class OrmawaAnggaranSeeder extends Seeder
{
    use DitolakDiProduksi;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->tolakDiProduksi();

        $katHimaUkm = KategoriAnggaran::where('nama_kategori', 'HIMA & UKM')->firstOrFail();
        $katBemFak = KategoriAnggaran::where('nama_kategori', 'BEM Fakultas')->firstOrFail();
        $katDpm = KategoriAnggaran::where('nama_kategori', 'DPM')->firstOrFail();
        $katBemUniv = KategoriAnggaran::where('nama_kategori', 'BEM Universitas')->firstOrFail();

        $periodeAktif = '2026/2027';
        $periodeArsip = '2025/2026';

        $mulaiNormal = now()->subMonths(4)->toDateString();
        $akhirNormal = now()->addMonths(8)->toDateString();
        $mulaiBulan5 = now()->subMonths(5)->addDays(15)->toDateString();
        $akhirBulan5 = now()->addMonths(7)->toDateString();
        $mulaiBeku = now()->subMonths(6)->subDays(5)->toDateString();
        $akhirBeku = now()->addMonths(6)->toDateString();

        // Saldo akhir periode arsip 2025/2026 untuk Ormawa yang punya contoh kegiatan arsip
        $arsipTerpakaiMap = [
            'BEM Universitas (BEM U)' => 7200000.00,
            'BEM Fakultas Ilmu Komputer' => 3800000.00,
            'HIMA Teknik Informatika' => 3200000.00,
            'Futsal' => 3100000.00,
            'KSR-PMI' => 2900000.00,
        ];

        $items = [
            // 1. BEM Universitas (Pagu Rp 9.000.000)
            [
                'nama_ormawa' => 'BEM Universitas (BEM U)',
                'jenis_ormawa' => 'BEM Univ',
                'kategori' => $katBemUniv,
                'saldo_tersedia' => 3500000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],

            // 2. DPM (Pagu Rp 7.000.000)
            [
                'nama_ormawa' => 'DPM Universitas',
                'jenis_ormawa' => 'DPM',
                'kategori' => $katDpm,
                'saldo_tersedia' => 2800000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],

            // 3. BEM Fakultas (Pagu Rp 5.000.000 masing-masing)
            [
                'nama_ormawa' => 'BEM Fakultas Teknik',
                'jenis_ormawa' => 'BEM Fakultas',
                'kategori' => $katBemFak,
                'saldo_tersedia' => 2200000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'BEM Fakultas Ilmu Komputer',
                'jenis_ormawa' => 'BEM Fakultas',
                'kategori' => $katBemFak,
                'saldo_tersedia' => 1800000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'BEM Fakultas Ekonomi',
                'jenis_ormawa' => 'BEM Fakultas',
                'kategori' => $katBemFak,
                'saldo_tersedia' => 2400000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'BEM Fakultas Keguruan dan Ilmu Pendidikan (FKIP)',
                'jenis_ormawa' => 'BEM Fakultas',
                'kategori' => $katBemFak,
                'saldo_tersedia' => 3250000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'BEM Fakultas Agama Islam',
                'jenis_ormawa' => 'BEM Fakultas',
                'kategori' => $katBemFak,
                'saldo_tersedia' => 2500000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],

            // 4. HIMA (Pagu Rp 4.000.000 masing-masing — 12 Ormawa)
            [
                'nama_ormawa' => 'HIMA Teknik Industri',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 2000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Teknik Lingkungan',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Teknik Kimia',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Sistem Informasi',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1800000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Teknik Informatika',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 2500000.00,
                'tanggal_mulai' => $mulaiBulan5,
                'tanggal_akhir' => $akhirBulan5,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Desain Komunikasi Visual (DKV)',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1600000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Manajemen',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1900000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Akuntansi',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 2800000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA PGSD',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1700000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA Pendidikan Bahasa Inggris (PBI)',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA PGMI',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'HIMA PIAUD',
                'jenis_ormawa' => 'HIMA',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],

            // 5. UKM (Pagu Rp 4.000.000 masing-masing — 13 Ormawa)
            [
                'nama_ormawa' => 'KSR-PMI',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1500000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'Pramuka',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1800000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'Mahasiswa Unggul',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'MAPANUSIDA',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 3200000.00,
                'tanggal_mulai' => $mulaiBeku,
                'tanggal_akhir' => $akhirBeku,
                'status_anggaran' => 'dibekukan',
            ],
            [
                'nama_ormawa' => 'English Club',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'Metafora',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'E-Sport',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1900000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'Futsal',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 1400000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'Semita Tari',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 3000000.00,
                'tanggal_mulai' => $mulaiBeku,
                'tanggal_akhir' => $akhirBeku,
                'status_anggaran' => 'dibekukan',
            ],
            [
                'nama_ormawa' => 'Pagar Nusa',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'MAHISRA',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'PADUSIDA',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 2400000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
            [
                'nama_ormawa' => 'Nahdlatus Syuhban',
                'jenis_ormawa' => 'UKM',
                'kategori' => $katHimaUkm,
                'saldo_tersedia' => 4000000.00,
                'tanggal_mulai' => $mulaiNormal,
                'tanggal_akhir' => $akhirNormal,
                'status_anggaran' => 'aktif',
            ],
        ];

        foreach ($items as $item) {
            $ormawa = Ormawa::updateOrCreate(
                ['nama_ormawa' => $item['nama_ormawa']],
                [
                    'jenis_ormawa' => $item['jenis_ormawa'],
                    'status_aktif' => true,
                ]
            );

            // 1. Periode Arsip 2025/2026 (status_anggaran = selesai / Mode Arsip)
            $paguDefault = (float) $item['kategori']->default_pagu;
            $terpakaiArsip = $arsipTerpakaiMap[$item['nama_ormawa']] ?? round($paguDefault * 0.65, 2);
            $saldoArsip = max(0.0, $paguDefault - $terpakaiArsip);

            Anggaran::updateOrCreate(
                [
                    'id_ormawa' => $ormawa->id_ormawa,
                    'periode' => $periodeArsip,
                ],
                [
                    'id_kategori' => $item['kategori']->id_kategori,
                    'pagu_anggaran' => $paguDefault,
                    'saldo_tersedia' => $saldoArsip,
                    'tanggal_mulai' => '2025-07-01',
                    'tanggal_akhir' => '2026-06-30',
                    'status_anggaran' => 'selesai',
                ]
            );

            // 2. Periode Aktif 2026/2027
            Anggaran::updateOrCreate(
                [
                    'id_ormawa' => $ormawa->id_ormawa,
                    'periode' => $periodeAktif,
                ],
                [
                    'id_kategori' => $item['kategori']->id_kategori,
                    'pagu_anggaran' => $paguDefault,
                    'saldo_tersedia' => $item['saldo_tersedia'],
                    'tanggal_mulai' => $item['tanggal_mulai'],
                    'tanggal_akhir' => $item['tanggal_akhir'],
                    'status_anggaran' => $item['status_anggaran'],
                ]
            );
        }
    }
}
