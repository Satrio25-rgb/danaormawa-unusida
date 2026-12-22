<?php

namespace Database\Seeders;

use App\Models\Ormawa;
use App\Models\User;
use Database\Seeders\Concerns\DitolakDiProduksi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    use DitolakDiProduksi;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->tolakDiProduksi();

        $ormawasByName = Ormawa::all()->keyBy('nama_ormawa');

        // Akun resmi unit/organisasi UNUSIDA (tanpa nama pribadi sebagai identitas utama)
        $users = [
            // Biro Internal UNUSIDA
            [
                'nama' => 'Biro Keuangan UNUSIDA',
                'email' => 'birokeuangan@unusida.ac.id',
                'role' => 'keuangan',
                'ormawa' => null,
            ],
            [
                'nama' => 'Biro Kemahasiswaan UNUSIDA',
                'email' => 'birokemahasiswaan@unusida.ac.id',
                'role' => 'kemahasiswaan',
                'ormawa' => null,
            ],

            // DPM & BEM Universitas
            [
                'nama' => 'DPM Universitas',
                'email' => 'dpm@unusida.ac.id',
                'role' => 'dpm',
                'ormawa' => 'DPM Universitas',
            ],
            [
                'nama' => 'BEM Universitas (BEM U)',
                'email' => 'bemu@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'BEM Universitas (BEM U)',
            ],

            // BEM Fakultas (5 Fakultas)
            [
                'nama' => 'BEM Fakultas Teknik',
                'email' => 'bemft@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'BEM Fakultas Teknik',
            ],
            [
                'nama' => 'BEM Fakultas Ilmu Komputer',
                'email' => 'bemfik@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'BEM Fakultas Ilmu Komputer',
            ],
            [
                'nama' => 'BEM Fakultas Ekonomi',
                'email' => 'bemfe@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'BEM Fakultas Ekonomi',
            ],
            [
                'nama' => 'BEM Fakultas Keguruan dan Ilmu Pendidikan (FKIP)',
                'email' => 'bemfkip@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'BEM Fakultas Keguruan dan Ilmu Pendidikan (FKIP)',
            ],
            [
                'nama' => 'BEM Fakultas Agama Islam',
                'email' => 'bemfai@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'BEM Fakultas Agama Islam',
            ],

            // HIMA (12 Himpunan Mahasiswa)
            [
                'nama' => 'HIMA Teknik Industri',
                'email' => 'himati@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Teknik Industri',
            ],
            [
                'nama' => 'HIMA Teknik Lingkungan',
                'email' => 'himatl@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Teknik Lingkungan',
            ],
            [
                'nama' => 'HIMA Teknik Kimia',
                'email' => 'himatk@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Teknik Kimia',
            ],
            [
                'nama' => 'HIMA Sistem Informasi',
                'email' => 'himasi@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Sistem Informasi',
            ],
            [
                'nama' => 'HIMA Teknik Informatika',
                'email' => 'himainformatika@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Teknik Informatika',
            ],
            [
                'nama' => 'HIMA Desain Komunikasi Visual (DKV)',
                'email' => 'himadkv@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Desain Komunikasi Visual (DKV)',
            ],
            [
                'nama' => 'HIMA Manajemen',
                'email' => 'himamanajemen@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Manajemen',
            ],
            [
                'nama' => 'HIMA Akuntansi',
                'email' => 'himaakuntansi@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Akuntansi',
            ],
            [
                'nama' => 'HIMA PGSD',
                'email' => 'himapgsd@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA PGSD',
            ],
            [
                'nama' => 'HIMA Pendidikan Bahasa Inggris (PBI)',
                'email' => 'himapbi@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA Pendidikan Bahasa Inggris (PBI)',
            ],
            [
                'nama' => 'HIMA PGMI',
                'email' => 'himapgmi@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA PGMI',
            ],
            [
                'nama' => 'HIMA PIAUD',
                'email' => 'himapiaud@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'HIMA PIAUD',
            ],

            // UKM (13 Unit Kegiatan Mahasiswa)
            [
                'nama' => 'UKM KSR-PMI',
                'email' => 'ksrpmi@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'KSR-PMI',
            ],
            [
                'nama' => 'UKM Pramuka',
                'email' => 'pramuka@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Pramuka',
            ],
            [
                'nama' => 'UKM Mahasiswa Unggul',
                'email' => 'mahasiswaunggul@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Mahasiswa Unggul',
            ],
            [
                'nama' => 'UKM MAPANUSIDA',
                'email' => 'mapanusida@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'MAPANUSIDA',
            ],
            [
                'nama' => 'UKM English Club',
                'email' => 'englishclub@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'English Club',
            ],
            [
                'nama' => 'UKM Metafora',
                'email' => 'metafora@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Metafora',
            ],
            [
                'nama' => 'UKM E-Sport',
                'email' => 'esport@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'E-Sport',
            ],
            [
                'nama' => 'UKM Futsal',
                'email' => 'futsal@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Futsal',
            ],
            [
                'nama' => 'UKM Semita Tari',
                'email' => 'semitatari@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Semita Tari',
            ],
            [
                'nama' => 'UKM Pagar Nusa',
                'email' => 'pagarnusa@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Pagar Nusa',
            ],
            [
                'nama' => 'UKM MAHISRA',
                'email' => 'mahisra@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'MAHISRA',
            ],
            [
                'nama' => 'UKM PADUSIDA',
                'email' => 'padusida@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'PADUSIDA',
            ],
            [
                'nama' => 'UKM Nahdlatus Syuhban',
                'email' => 'nahdlatussyuhban@unusida.ac.id',
                'role' => 'ormawa',
                'ormawa' => 'Nahdlatus Syuhban',
            ],
        ];

        $defaultPassword = Hash::make('password');

        foreach ($users as $data) {
            $ormawaModel = $data['ormawa'] ? $ormawasByName->get($data['ormawa']) : null;
            $email = strtolower($data['email']);

            User::updateOrCreate(
                ['email' => $email],
                [
                    'nama' => $data['nama'],
                    'username' => Str::before($email, '@'),
                    'password' => $defaultPassword,
                    'role' => $data['role'],
                    'id_ormawa' => $ormawaModel?->id_ormawa,
                ]
            );
        }
    }
}
