<?php

namespace App\Policies;

use App\Models\Anggaran;
use App\Models\User;

class AnggaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('ormawa', 'dpm', 'kemahasiswaan', 'keuangan');
    }

    public function view(User $user, Anggaran $anggaran): bool
    {
        if ($user->hasRole('dpm', 'kemahasiswaan', 'keuangan')) {
            return true;
        }

        return $user->hasRole('ormawa') && $user->id_ormawa === $anggaran->id_ormawa;
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('keuangan');
    }
}
