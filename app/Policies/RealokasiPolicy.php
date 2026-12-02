<?php

namespace App\Policies;

use App\Models\Realokasi;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RealokasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('dpm', 'kemahasiswaan', 'keuangan');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('dpm');
    }

    public function update(User $user, Realokasi $realokasi): Response|bool
    {
        if ($realokasi->anggaranAsal?->isSelesai() || $realokasi->anggaranTujuan?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga revisi realokasi tidak diizinkan.');
        }

        return $user->hasRole('dpm')
            && $realokasi->status_realokasi === 'revisi';
    }

    public function validate(User $user, Realokasi $realokasi): Response|bool
    {
        if ($realokasi->anggaranAsal?->isSelesai() || $realokasi->anggaranTujuan?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga validasi realokasi tidak diizinkan.');
        }

        return $user->hasRole('kemahasiswaan')
            && in_array($realokasi->status_realokasi, ['draf', 'revisi'], true);
    }

    public function execute(User $user, Realokasi $realokasi): Response|bool
    {
        if ($realokasi->anggaranAsal?->isSelesai() || $realokasi->anggaranTujuan?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga eksekusi realokasi tidak diizinkan.');
        }

        return $user->hasRole('dpm')
            && $realokasi->status_realokasi === 'disetujui';
    }
}
