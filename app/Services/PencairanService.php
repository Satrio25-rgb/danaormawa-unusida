<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\Pencairan;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PencairanService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Eksekusi pencairan dana secara atomik dengan pessimistic row-level locking
     * untuk mencegah saldo minus maupun race condition / double disbursement.
     *
     * @param  array<string, mixed>  $data
     */
    public function prosesPencairan(Proposal $proposal, User $verifikator, array $data): Pencairan
    {
        $pencairan = DB::transaction(function () use ($proposal, $verifikator, $data): Pencairan {
            /** @var Proposal $lockedProposal */
            $lockedProposal = Proposal::where('id_proposal', $proposal->id_proposal)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProposal->status_proposal !== 'disetujui') {
                throw ValidationException::withMessages([
                    'id_proposal' => 'Hanya proposal berstatus disetujui yang dapat dicairkan (mencegah pencairan ganda).',
                ]);
            }

            /** @var Anggaran $lockedAnggaran */
            $lockedAnggaran = Anggaran::where('id_anggaran', $lockedProposal->id_anggaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAnggaran->isSelesai()) {
                throw ValidationException::withMessages([
                    'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pencairan tidak dapat diproses.',
                ]);
            }

            if ($lockedAnggaran->status_anggaran === 'dibekukan') {
                throw ValidationException::withMessages([
                    'id_anggaran' => 'Anggaran berstatus dibekukan sehingga pencairan tidak dapat diproses.',
                ]);
            }

            $nominalCair = round((float) ($data['nominal_cair'] ?? $lockedProposal->nominal_pengajuan), 2);

            if ($nominalCair <= 0) {
                throw ValidationException::withMessages([
                    'nominal_cair' => 'Nominal pencairan harus lebih dari Rp 0.',
                ]);
            }

            if ($nominalCair > (float) $lockedProposal->nominal_pengajuan) {
                throw ValidationException::withMessages([
                    'nominal_cair' => 'Nominal pencairan tidak boleh melebihi nominal pengajuan proposal.',
                ]);
            }

            if ($nominalCair > (float) $lockedAnggaran->saldo_tersedia) {
                throw ValidationException::withMessages([
                    'nominal_cair' => sprintf(
                        'Saldo tersedia tidak mencukupi untuk pencairan Rp %s (Sisa saldo: Rp %s).',
                        number_format($nominalCair, 0, ',', '.'),
                        number_format((float) $lockedAnggaran->saldo_tersedia, 0, ',', '.')
                    ),
                ]);
            }

            $saldoBaru = round((float) $lockedAnggaran->saldo_tersedia - $nominalCair, 2);

            $lockedAnggaran->update([
                'saldo_tersedia' => $saldoBaru,
            ]);

            $lockedProposal->update([
                'status_proposal' => 'dicairkan',
            ]);

            return Pencairan::create([
                'id_proposal' => $lockedProposal->id_proposal,
                'nominal_cair' => $nominalCair,
                'tanggal_cair' => $data['tanggal_cair'] ?? now()->toDateString(),
                'metode_pencairan' => $data['metode_pencairan'] ?? 'Transfer Bank Bendahara',
                'status_pencairan' => 'berhasil',
                'id_verifikator' => $verifikator->id_user,
            ]);
        });

        $this->notifikasiService->kirimKeOrmawa(
            $proposal->id_ormawa,
            'Pencairan Dana Berhasil Dicatat',
            sprintf(
                'Dana sebesar Rp %s untuk kegiatan "%s" telah dicairkan melalui %s. Harap unggah LPJ dan bukti nota setelah kegiatan selesai.',
                number_format((float) $pencairan->nominal_cair, 0, ',', '.'),
                $proposal->judul_kegiatan,
                $pencairan->metode_pencairan
            ),
            'persetujuan'
        );

        return $pencairan;
    }
}
