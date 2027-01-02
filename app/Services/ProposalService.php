<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\JejakPersetujuan;
use App\Models\Proposal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProposalService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function ajukanProposal(User $user, array $data, UploadedFile $fileProposal): Proposal
    {
        $anggaran = Anggaran::with('ormawa')->find($data['id_anggaran'] ?? null);

        if (! $anggaran) {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Data anggaran yang dipilih tidak ditemukan.',
            ]);
        }

        if ($user->id_ormawa !== $anggaran->id_ormawa) {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Anda hanya dapat mengajukan proposal menggunakan anggaran Ormawa Anda sendiri.',
            ]);
        }

        if ($anggaran->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pengajuan proposal baru tidak diizinkan.',
            ]);
        }

        if ($anggaran->status_anggaran === 'dibekukan') {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Anggaran Ormawa saat ini berstatus DIBEKUKAN sehingga tidak dapat mengajukan proposal baru.',
            ]);
        }

        if ($anggaran->status_anggaran !== 'aktif') {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Anggaran Ormawa tidak dalam status aktif.',
            ]);
        }

        $nominal = round((float) $data['nominal_pengajuan'], 2);

        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal_pengajuan' => 'Nominal pengajuan harus lebih dari Rp 0.',
            ]);
        }

        $this->pastikanTanggalDalamPeriode($anggaran, $data['tanggal_kegiatan']);

        $folderPath = $this->buildProposalFolder($anggaran);
        $storedPath = $fileProposal->store($folderPath, 'local');

        try {
            $proposal = DB::transaction(function () use ($user, $anggaran, $data, $nominal, $storedPath): Proposal {
                $terkunci = Anggaran::lockForUpdate()->findOrFail($anggaran->id_anggaran);

                // Periode bisa ditutup sejak pemeriksaan di atas.
                if ($terkunci->isSelesai()) {
                    throw ValidationException::withMessages([
                        'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pengajuan proposal baru tidak diizinkan.',
                    ]);
                }

                $this->pastikanSaldoCukup($terkunci, $nominal);

                return Proposal::create([
                    'id_ormawa' => $anggaran->id_ormawa,
                    'id_anggaran' => $anggaran->id_anggaran,
                    'judul_kegiatan' => $data['judul_kegiatan'],
                    'tanggal_kegiatan' => $data['tanggal_kegiatan'],
                    'nominal_pengajuan' => $nominal,
                    'deskripsi' => $data['deskripsi'] ?? null,
                    'file_proposal' => $storedPath,
                    'status_proposal' => 'diajukan',
                    'id_pengaju' => $user->id_user,
                ]);
            });
        } catch (Throwable $e) {
            // Penyimpanan data gagal: jangan tinggalkan berkas yatim di private disk.
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }

        $this->notifikasiService->kirimKeRole(
            'kemahasiswaan',
            'Proposal Baru Menunggu Verifikasi',
            sprintf(
                '%s mengajukan proposal "%s" senilai Rp %s.',
                $anggaran->ormawa->nama_ormawa,
                $proposal->judul_kegiatan,
                number_format($nominal, 0, ',', '.')
            ),
            'persetujuan'
        );

        return $proposal;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbaikiProposal(Proposal $proposal, User $user, array $data, ?UploadedFile $fileProposal = null): Proposal
    {
        if ($proposal->status_proposal !== 'revisi') {
            throw ValidationException::withMessages([
                'status_proposal' => 'Hanya proposal berstatus revisi yang dapat diperbaiki.',
            ]);
        }

        $anggaran = $proposal->anggaran()->with('ormawa')->firstOrFail();

        if ($anggaran->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga revisi proposal tidak diizinkan.',
            ]);
        }

        $nominal = round((float) $data['nominal_pengajuan'], 2);

        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal_pengajuan' => 'Nominal pengajuan harus lebih dari Rp 0.',
            ]);
        }

        // Yang dilindungi dari pembekuan hanya nilai yang sudah diajukan sebelumnya.
        if ($anggaran->isDibekukan() && $nominal > (float) $proposal->nominal_pengajuan) {
            throw ValidationException::withMessages([
                'nominal_pengajuan' => sprintf(
                    'Anggaran sudah dibekukan sehingga nominal revisi tidak boleh melebihi pengajuan sebelumnya (Rp %s).',
                    number_format((float) $proposal->nominal_pengajuan, 0, ',', '.')
                ),
            ]);
        }

        $this->pastikanTanggalDalamPeriode($anggaran, $data['tanggal_kegiatan']);

        $filePath = $proposal->file_proposal;
        $oldPath = null;
        $newPath = null;
        if ($fileProposal !== null) {
            $oldPath = $proposal->file_proposal;
            $newPath = $fileProposal->store($this->buildProposalFolder($anggaran), 'local');
            $filePath = $newPath;
        }

        try {
            DB::transaction(function () use ($proposal, $data, $nominal, $filePath): void {
                // Urutan kunci sama dengan pencairan: proposal dulu, lalu anggaran.
                $terkunci = Proposal::lockForUpdate()->findOrFail($proposal->id_proposal);

                if ($terkunci->status_proposal !== 'revisi') {
                    throw ValidationException::withMessages([
                        'status_proposal' => 'Status proposal sudah berubah. Muat ulang halaman lalu periksa kembali.',
                    ]);
                }

                $anggaranTerkunci = Anggaran::lockForUpdate()->findOrFail($terkunci->id_anggaran);
                $this->pastikanSaldoCukup($anggaranTerkunci, $nominal, $terkunci);

                $proposal->update([
                    'judul_kegiatan' => $data['judul_kegiatan'],
                    'tanggal_kegiatan' => $data['tanggal_kegiatan'],
                    'nominal_pengajuan' => $nominal,
                    'deskripsi' => $data['deskripsi'] ?? $proposal->deskripsi,
                    'file_proposal' => $filePath,
                    'status_proposal' => 'diajukan',
                ]);
            });
        } catch (Throwable $e) {
            // Gagal menyimpan: buang berkas baru, berkas lama tetap utuh karena data masih menunjuk ke sana.
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $e;
        }

        // Berkas lama baru dihapus SETELAH data berhasil tersimpan (perilaku penggantian tetap sama).
        if ($oldPath && $newPath && ! str_ends_with($oldPath, 'sample_proposal.pdf') && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->notifikasiService->kirimKeRole(
            'kemahasiswaan',
            'Revisi Proposal Dikirim Ulang',
            sprintf(
                '%s telah mengirim ulang revisi proposal "%s" (Rp %s) oleh %s.',
                $anggaran->ormawa->nama_ormawa,
                $proposal->judul_kegiatan,
                number_format($nominal, 0, ',', '.'),
                $user->nama
            ),
            'revisi'
        );

        return $proposal->fresh();
    }

    public function verifikasiProposal(Proposal $proposal, User $verifikator, string $keputusan, ?string $catatan = null): Proposal
    {
        $proposal = DB::transaction(function () use ($proposal, $verifikator, $keputusan, $catatan): Proposal {
            // Baca ulang dengan kunci baris: status di objek lama bisa sudah basi.
            $proposal = Proposal::with(['anggaran', 'ormawa'])
                ->lockForUpdate()
                ->findOrFail($proposal->id_proposal);

            if ($proposal->anggaran?->isSelesai()) {
                throw ValidationException::withMessages([
                    'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga verifikasi proposal tidak diizinkan.',
                ]);
            }

            if (! in_array($keputusan, ['disetujui', 'revisi', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Keputusan verifikasi tidak valid.',
                ]);
            }

            if (! in_array($proposal->status_proposal, ['diajukan', 'revisi'], true)) {
                throw ValidationException::withMessages([
                    'status_proposal' => 'Proposal ini sudah selesai diverifikasi dan tidak dapat diubah lagi.',
                ]);
            }

            // Yang masih direvisi belum dikirim ulang, jadi belum ada yang bisa disetujui.
            if ($keputusan === 'disetujui' && $proposal->status_proposal === 'revisi') {
                throw ValidationException::withMessages([
                    'status_proposal' => 'Proposal masih menunggu perbaikan dari pengaju dan baru dapat disetujui setelah dikirim ulang.',
                ]);
            }

            if (in_array($keputusan, ['revisi', 'ditolak'], true) && blank($catatan)) {
                throw ValidationException::withMessages([
                    'catatan_revisi' => 'Catatan wajib diisi ketika meminta revisi atau menolak proposal.',
                ]);
            }

            $proposal->update([
                'status_proposal' => $keputusan,
                'catatan_revisi' => $catatan,
            ]);

            JejakPersetujuan::catat($proposal->id_proposal, 'proposal', $keputusan, $catatan, $verifikator);

            return $proposal;
        });

        $label = match ($keputusan) {
            'disetujui' => 'Disetujui Kemahasiswaan',
            'revisi' => 'Perlu Revisi',
            'ditolak' => 'Ditolak',
        };

        $jenis = $keputusan === 'disetujui' ? 'persetujuan' : 'revisi';

        $this->notifikasiService->kirimKeOrmawa(
            $proposal->id_ormawa,
            'Status Proposal: '.$label,
            sprintf(
                'Proposal "%s" telah diperiksa oleh %s dengan keputusan %s.%s',
                $proposal->judul_kegiatan,
                $verifikator->nama,
                strtoupper($label),
                $catatan ? ' Catatan: '.$catatan : ''
            ),
            $jenis
        );

        if ($keputusan === 'disetujui') {
            $this->notifikasiService->kirimKeRole(
                'keuangan',
                'Proposal Siap Pencairan Dana',
                sprintf(
                    'Proposal "%s" dari %s (Rp %s) telah disetujui Kemahasiswaan dan menunggu proses pencairan.',
                    $proposal->judul_kegiatan,
                    $proposal->ormawa->nama_ormawa,
                    number_format((float) $proposal->nominal_pengajuan, 0, ',', '.')
                ),
                'persetujuan'
            );
        }

        return $proposal->fresh();
    }

    public function batalkanProposal(Proposal $proposal, User $user, string $alasan): void
    {
        $statusAwal = DB::transaction(function () use ($proposal, $user, $alasan): string {
            $terkunci = Proposal::lockForUpdate()->findOrFail($proposal->id_proposal);
            $statusAwal = $terkunci->status_proposal;

            if (! in_array($statusAwal, Proposal::BISA_DIBATALKAN, true)) {
                throw ValidationException::withMessages([
                    'status_proposal' => 'Proposal ini tidak dapat dibatalkan karena statusnya sudah berubah.',
                ]);
            }

            $terkunci->update(['status_proposal' => 'dibatalkan']);
            JejakPersetujuan::catat($terkunci->id_proposal, 'proposal', 'dibatalkan', $alasan, $user);

            return $statusAwal;
        });

        $pesan = sprintf(
            'Proposal "%s" dari %s dibatalkan oleh pengaju. Alasan: %s',
            $proposal->judul_kegiatan,
            $proposal->ormawa->nama_ormawa,
            $alasan
        );

        $this->notifikasiService->kirimKeRole('kemahasiswaan', 'Proposal Dibatalkan', $pesan, 'revisi');

        if ($statusAwal === 'disetujui') {
            $this->notifikasiService->kirimKeRole('keuangan', 'Pencairan Tidak Perlu Diproses', $pesan, 'revisi');
        }
    }

    private function pastikanTanggalDalamPeriode(Anggaran $anggaran, string $tanggal): void
    {
        if (! Carbon::parse($tanggal)->startOfDay()->betweenIncluded($anggaran->tanggal_mulai, $anggaran->tanggal_akhir)) {
            throw ValidationException::withMessages([
                'tanggal_kegiatan' => sprintf(
                    'Tanggal kegiatan harus berada dalam masa anggaran (%s s.d. %s).',
                    $anggaran->tanggal_mulai->format('d M Y'),
                    $anggaran->tanggal_akhir->format('d M Y')
                ),
            ]);
        }
    }

    private function pastikanSaldoCukup(Anggaran $anggaran, float $nominal, ?Proposal $kecuali = null): void
    {
        $bisaDiajukan = $anggaran->saldoBisaDiajukan($kecuali);

        if ($nominal > $bisaDiajukan) {
            throw ValidationException::withMessages([
                'nominal_pengajuan' => sprintf(
                    'Nominal pengajuan (Rp %s) melebihi saldo tersedia (Rp %s) setelah dikurangi proposal lain yang masih diproses. Pengajuan ditolak otomatis oleh sistem.',
                    number_format($nominal, 0, ',', '.'),
                    number_format($bisaDiajukan, 0, ',', '.')
                ),
            ]);
        }
    }

    private function buildProposalFolder(Anggaran $anggaran): string
    {
        $periodeSlug = $anggaran->periodeSlug();
        $ormawaSlug = Str::slug($anggaran->ormawa->nama_ormawa);

        return "{$periodeSlug}/{$ormawaSlug}/proposal";
    }
}
