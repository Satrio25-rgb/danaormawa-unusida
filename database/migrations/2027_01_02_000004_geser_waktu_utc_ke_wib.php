<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aplikasi dulu menyimpan waktu dalam UTC. Data lama digeser ke WIB (UTC+7, tanpa DST)
 * agar sejalan dengan zona waktu Asia/Jakarta. Kolom bertipe tanggal saja tidak diubah.
 */
return new class extends Migration
{
    private const KOLOM = [
        'users' => ['created_at', 'updated_at'],
        'ormawa' => ['created_at', 'updated_at'],
        'kategori_anggaran' => ['created_at', 'updated_at'],
        'anggaran' => ['created_at', 'updated_at'],
        'proposal' => ['created_at', 'updated_at'],
        'pencairan' => ['created_at', 'updated_at'],
        'lpj' => ['tanggal_upload', 'created_at', 'updated_at'],
        'bukti_nota' => ['created_at', 'updated_at'],
        'realokasi' => ['tanggal_eksekusi', 'created_at', 'updated_at'],
        'notifikasi' => ['created_at', 'updated_at'],
        'jejak_persetujuan' => ['created_at'],
        'pembatalan_pencairan' => ['dicairkan_pada', 'created_at'],
    ];

    public function up(): void
    {
        $this->geser(7);
    }

    public function down(): void
    {
        $this->geser(-7);
    }

    private function geser(int $jam): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        foreach (self::KOLOM as $tabel => $kolom) {
            // Semua kolom diisi dalam satu UPDATE agar MySQL tidak mengisi ulang TIMESTAMP secara otomatis.
            DB::table($tabel)->update(array_combine($kolom, array_map(
                fn (string $k) => DB::raw($sqlite
                    ? sprintf("datetime(%s, '%+d hours')", $k, $jam)
                    : sprintf('DATE_ADD(%s, INTERVAL %d HOUR)', $k, $jam)),
                $kolom
            )));
        }
    }
};
