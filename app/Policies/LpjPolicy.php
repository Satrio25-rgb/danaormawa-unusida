<?php

namespace App\Policies;

use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LpjPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('ormawa', 'dpm', 'kemahasiswaan', 'keuangan');
    }

    public function view(User $user, Lpj $lpj): bool
    {
        if ($user->hasRole('dpm', 'kemahasiswaan', 'keuangan')) {
            return true;
        }

        return $user->id_ormawa !== null && $user->id_ormawa === $lpj->proposal?->id_ormawa;
    }

    public function createForProposal(User $user, Proposal $proposal): Response|bool
    {
        if ($proposal->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga unggah LPJ tidak diizinkan.');
        }

        return $user->hasRole('ormawa', 'dpm')
            && $user->id_ormawa === $proposal->id_ormawa
            && in_array($proposal->status_proposal, ['dicairkan'], true);
    }

    public function verify(User $user, Lpj $lpj): Response|bool
    {
        if ($lpj->proposal?->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga verifikasi LPJ tidak diizinkan.');
        }

        return $user->hasRole('kemahasiswaan', 'keuangan')
            && in_array($lpj->status_lpj, ['diajukan', 'revisi'], true);
    }
}
