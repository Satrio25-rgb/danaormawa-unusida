<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait DitolakDiProduksi
{
    /**
     * Seeder demo membuat akun berpassword bawaan dan data keuangan contoh,
     * sehingga tidak boleh pernah berjalan di server asli (juga lewat --class / --force).
     */
    private function tolakDiProduksi(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(
                static::class.' adalah seeder demo dan ditolak di production. Lihat README bagian "Deploy ke Production".'
            );
        }
    }
}
