<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    public function kirimKeUser(int $idUser, string $judul, string $pesan, string $jenis = 'informasi'): Notifikasi
    {
        return Notifikasi::create([
            'id_user' => $idUser,
            'judul' => $judul,
            'pesan' => $pesan,
            'jenis' => $jenis,
            'status_baca' => false,
        ]);
    }

    public function kirimKeRole(string $role, string $judul, string $pesan, string $jenis = 'informasi'): void
    {
        $users = User::where('role', $role)->where('status_aktif', true)->get(['id_user']);

        foreach ($users as $user) {
            $this->kirimKeUser($user->id_user, $judul, $pesan, $jenis);
        }
    }

    public function kirimKeOrmawa(int $idOrmawa, string $judul, string $pesan, string $jenis = 'informasi'): void
    {
        $users = User::where('id_ormawa', $idOrmawa)->where('status_aktif', true)->get(['id_user']);

        foreach ($users as $user) {
            $this->kirimKeUser($user->id_user, $judul, $pesan, $jenis);
        }
    }
}
