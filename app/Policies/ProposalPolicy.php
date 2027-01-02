<?php

namespace App\Policies;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('ormawa', 'dpm', 'kemahasiswaan', 'keuangan');
    }

    public function view(User $user, Proposal $proposal): bool
    {
        if ($user->hasRole('dpm', 'kemahasiswaan', 'keuangan')) {
            return true;
        }

        return $user->id_ormawa !== null && $user->id_ormawa === $proposal->id_ormawa;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('ormawa', 'dpm') && $user->id_ormawa !== null;
    }

    public function update(User $user, Proposal $proposal): Response|bool
    {
        if ($proposal->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) dan tidak dapat diubah.');
        }

        return $user->hasRole('ormawa', 'dpm')
            && $user->id_ormawa === $proposal->id_ormawa
            && $proposal->status_proposal === 'revisi';
    }

    public function cancel(User $user, Proposal $proposal): Response|bool
    {
        if ($proposal->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) dan tidak dapat diubah.');
        }

        return $user->hasRole('ormawa', 'dpm')
            && $user->id_ormawa === $proposal->id_ormawa
            && in_array($proposal->status_proposal, Proposal::BISA_DIBATALKAN, true);
    }

    public function verify(User $user, Proposal $proposal): Response|bool
    {
        if ($proposal->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga verifikasi tidak diizinkan.');
        }

        return $user->hasRole('kemahasiswaan')
            && in_array($proposal->status_proposal, ['diajukan', 'revisi'], true);
    }

    public function cancelDisbursement(User $user, Proposal $proposal): Response|bool
    {
        if ($proposal->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pencairan tidak dapat dibatalkan.');
        }

        return $user->hasRole('keuangan')
            && $proposal->status_proposal === 'dicairkan'
            && ! $proposal->lpj()->exists();
    }

    public function disburse(User $user, Proposal $proposal): Response|bool
    {
        if ($proposal->anggaran?->isSelesai()) {
            return Response::deny('Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pencairan tidak diizinkan.');
        }

        return $user->hasRole('keuangan')
            && $proposal->status_proposal === 'disetujui';
    }
}
