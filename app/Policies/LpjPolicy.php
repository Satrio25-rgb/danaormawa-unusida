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
        // LPJ yang sedang menunggu verifikasi atau sudah valid tidak boleh ditimpa.
        return $user->hasRole('ormawa', 'dpm')
            && $user->id_ormawa === $proposal->id_ormawa
            && in_array($proposal->status_proposal, ['dicairkan'], true)
            && ($proposal->lpj === null || $proposal->lpj->status_lpj === 'revisi');
    }

    public function recordRefund(User $user, Lpj $lpj): bool
    {
        return $user->hasRole('keuangan')
            && $lpj->status_lpj === 'valid'
            && $lpj->sisa_disetor_pada === null;
    }

    public function verify(User $user, Lpj $lpj): Response|bool
    {
        return $user->hasRole('kemahasiswaan', 'keuangan')
            && in_array($lpj->status_lpj, ['diajukan', 'revisi'], true);
    }
}
