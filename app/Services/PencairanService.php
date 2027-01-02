<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\PembatalanPencairan;
use App\Models\Pencairan;
use App\Models\Proposal;
use App\Models\User;
use Carbon\Carbon;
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

            $tanggalCair = Carbon::parse($data['tanggal_cair'] ?? now())->startOfDay();

            if ($tanggalCair->isAfter(now())) {
                throw ValidationException::withMessages([
                    'tanggal_cair' => 'Tanggal pencairan tidak boleh di masa depan.',
                ]);
            }

            $tanggalSetuju = $lockedProposal->tanggalDisetujui();

            if ($tanggalCair->isBefore($tanggalSetuju)) {
                throw ValidationException::withMessages([
                    'tanggal_cair' => 'Tanggal pencairan tidak boleh sebelum proposal disetujui ('.$tanggalSetuju->format('d M Y').').',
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
                'tanggal_cair' => $tanggalCair->toDateString(),
                'metode_pencairan' => $data['metode_pencairan'] ?? 'Transfer Bank Bendahara',
                'status_pencairan' => 'berhasil',
                'id_verifikator' => $verifikator->id_user,
            ]);
        });

        $this->notifikasiService->kirimKeOrmawa(
            $proposal->id_ormawa,
            'Pencairan Dana Berhasil Dicatat',
            sprintf(
                'Dana sebesar Rp %s untuk kegiatan "%s" telah dicairkan melalui %s. Unggah LPJ dan bukti nota paling lambat %s.',
                number_format((float) $pencairan->nominal_cair, 0, ',', '.'),
                $proposal->judul_kegiatan,
                $pencairan->metode_pencairan,
                $proposal->fresh()->tenggatLpj()->translatedFormat('d M Y')
            ),
            'persetujuan'
        );

        return $pencairan;
    }

    /**
     * Koreksi pencairan yang salah input: saldo dikembalikan, proposal kembali 'disetujui',
     * dan data pencairan dipindah ke riwayat pembatalan. Hanya selama LPJ belum diunggah.
     *
     * @param  int  $idPencairan  Pencairan yang dilihat pengguna saat menekan tombol batal.
     */
    public function batalkanPencairan(Proposal $proposal, User $pembatal, int $idPencairan, string $alasan): PembatalanPencairan
    {
        $pembatalan = DB::transaction(function () use ($proposal, $pembatal, $idPencairan, $alasan): PembatalanPencairan {
            /** @var Proposal $lockedProposal */
            $lockedProposal = Proposal::where('id_proposal', $proposal->id_proposal)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProposal->status_proposal !== 'dicairkan' || $lockedProposal->lpj()->exists()) {
                throw ValidationException::withMessages([
                    'id_proposal' => 'Pencairan hanya dapat dibatalkan selama LPJ belum diunggah.',
                ]);
            }

            /** @var Anggaran $lockedAnggaran */
            $lockedAnggaran = Anggaran::where('id_anggaran', $lockedProposal->id_anggaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAnggaran->isSelesai()) {
                throw ValidationException::withMessages([
                    'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pencairan tidak dapat dibatalkan.',
                ]);
            }

            $pencairan = $lockedProposal->pencairan()->with('verifikator')->first();

            if ($pencairan === null || $pencairan->id_pencairan !== $idPencairan || $pencairan->status_pencairan !== 'berhasil') {
                throw ValidationException::withMessages([
                    'id_pencairan' => 'Data pencairan sudah berubah. Muat ulang halaman lalu periksa kembali.',
                ]);
            }

            $pembatalan = PembatalanPencairan::create([
                'id_proposal' => $lockedProposal->id_proposal,
                'nominal_cair' => $pencairan->nominal_cair,
                'tanggal_cair' => $pencairan->tanggal_cair,
                'metode_pencairan' => $pencairan->metode_pencairan,
                'id_verifikator' => $pencairan->id_verifikator,
                'nama_verifikator' => $pencairan->verifikator->nama,
                'dicairkan_pada' => $pencairan->created_at,
                'alasan' => $alasan,
                'id_pembatal' => $pembatal->id_user,
                'nama_pembatal' => $pembatal->nama,
            ]);

            $lockedAnggaran->update([
                'saldo_tersedia' => round((float) $lockedAnggaran->saldo_tersedia + (float) $pencairan->nominal_cair, 2),
            ]);
            $lockedProposal->forceFill([
                'status_proposal' => 'disetujui',
                // Pencairan ulang memulai tenggat dan pengingat LPJ dari awal.
                'pengingat_lpj_pada' => null,
                'terlambat_lpj_pada' => null,
            ])->save();
            $pencairan->delete();

            return $pembatalan;
        });

        $this->notifikasiService->kirimKeOrmawa(
            $proposal->id_ormawa,
            'Pencairan Dana Dibatalkan',
            sprintf(
                'Catatan pencairan Rp %s untuk kegiatan "%s" dibatalkan oleh %s. Alasan: %s. Proposal kembali menunggu pencairan.',
                number_format((float) $pembatalan->nominal_cair, 0, ',', '.'),
                $proposal->judul_kegiatan,
                $pembatal->nama,
                $alasan
            ),
            'peringatan'
        );

        return $pembatalan;
    }
}
