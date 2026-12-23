<?php

namespace App\Services;

use App\Models\BuktiNota;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LpjService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Upload LPJ lengkap & bukti nota ke private disk per periode & slug Ormawa.
     * Ringkasan LPJ baru disalin ke public disk ({periode}/ringkasan-lpj/) setelah berstatus VALID.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $buktiNotaFiles
     * @param  array<int, string|null>  $keteranganNotas
     * @param  array<int, numeric-string|int|float|null>  $nominalNotas
     * @param  array<int, numeric-string|int>  $hapusNotaIds  Nota lama yang dibuang saat revisi.
     */
    public function uploadLpj(
        Proposal $proposal,
        User $user,
        array $data,
        UploadedFile $fileLpj,
        array $buktiNotaFiles = [],
        array $keteranganNotas = [],
        array $nominalNotas = [],
        array $hapusNotaIds = []
    ): Lpj {
        $proposal->loadMissing(['anggaran', 'ormawa', 'lpj']);

        if ($proposal->anggaran?->isSelesai()) {
            throw ValidationException::withMessages([
                'id_proposal' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga pengunggahan LPJ tidak diizinkan.',
            ]);
        }

        if ($proposal->id_ormawa !== $user->id_ormawa) {
            throw ValidationException::withMessages([
                'id_proposal' => 'Anda tidak berwenang mengunggah LPJ untuk proposal Ormawa lain.',
            ]);
        }

        if ($proposal->status_proposal !== 'dicairkan') {
            throw ValidationException::withMessages([
                'id_proposal' => 'LPJ hanya dapat diunggah untuk kegiatan yang dananya sudah dicairkan.',
            ]);
        }

        $existingLpj = $proposal->lpj;
        if ($existingLpj && $existingLpj->status_lpj === 'valid') {
            throw ValidationException::withMessages([
                'id_proposal' => 'LPJ untuk kegiatan ini sudah terverifikasi valid.',
            ]);
        }

        $totalRealisasi = round((float) $data['total_realisasi'], 2);
        if ($totalRealisasi <= 0) {
            throw ValidationException::withMessages([
                'total_realisasi' => 'Total realisasi harus lebih dari Rp 0.',
            ]);
        }

        $periodeSlug = $proposal->anggaran->periodeSlug();
        $ormawaSlug = Str::slug($proposal->ormawa->nama_ormawa);
        $privateLpjNotaFolder = "{$periodeSlug}/{$ormawaSlug}/lpj-nota";

        // Validasi bukti nota SEBELUM menyimpan berkas apa pun, agar penolakan tidak meninggalkan file yatim.
        $adaNotaBaru = collect($buktiNotaFiles)->contains(fn ($notaFile) => $notaFile instanceof UploadedFile);
        if ($existingLpj === null && ! $adaNotaBaru) {
            throw ValidationException::withMessages([
                'bukti_nota' => 'Minimal 1 file bukti nota/kwitansi wajib dilampirkan.',
            ]);
        }

        $hapusNotaIds = array_values(array_unique(array_map('intval', $hapusNotaIds)));
        $notaDihapus = collect();

        if ($hapusNotaIds !== []) {
            if ($existingLpj?->status_lpj !== 'revisi') {
                throw ValidationException::withMessages([
                    'hapus_nota' => 'Bukti nota hanya dapat dihapus saat LPJ dikembalikan untuk revisi.',
                ]);
            }

            $notaDihapus = $existingLpj->buktiNotas()->whereKey($hapusNotaIds)->get();
            if ($notaDihapus->count() !== count($hapusNotaIds)) {
                throw ValidationException::withMessages([
                    'hapus_nota' => 'Bukti nota yang dipilih tidak ditemukan pada LPJ ini.',
                ]);
            }

            if (! $adaNotaBaru && $existingLpj->buktiNotas()->count() === $notaDihapus->count()) {
                throw ValidationException::withMessages([
                    'bukti_nota' => 'Minimal 1 bukti nota harus tersisa. Unggah pengganti bila semua nota lama dihapus.',
                ]);
            }
        }

        // Berkas yang dibuat pada permintaan ini; dihapus kembali bila penyimpanan data gagal.
        $berkasBaru = [];

        try {
            // LPJ lengkap disimpan terlebih dahulu pada private disk per periode & slug Ormawa
            $privateLpjPath = $fileLpj->store($privateLpjNotaFolder, 'local');
            $berkasBaru[] = $privateLpjPath;

            // Multiple bukti nota disimpan pada private disk di folder lpj-nota yang sama
            $storedNotas = [];
            foreach ($buktiNotaFiles as $index => $notaFile) {
                if (! $notaFile instanceof UploadedFile) {
                    continue;
                }

                $notaPath = $notaFile->store($privateLpjNotaFolder, 'local');
                $berkasBaru[] = $notaPath;

                $storedNotas[] = [
                    'nama_file' => $notaFile->getClientOriginalName(),
                    'file_path' => $notaPath,
                    'keterangan' => $keteranganNotas[$index] ?? null,
                    'nominal_nota' => isset($nominalNotas[$index]) && $nominalNotas[$index] !== ''
                        ? round((float) $nominalNotas[$index], 2)
                        : null,
                ];
            }

            $lpj = DB::transaction(function () use ($proposal, $user, $existingLpj, $totalRealisasi, $privateLpjPath, $storedNotas, $notaDihapus): Lpj {
                if ($existingLpj) {
                    // Baca ulang dengan kunci baris: LPJ bisa sudah diverifikasi sejak halaman dibuka.
                    $existingLpj = Lpj::lockForUpdate()->findOrFail($existingLpj->id_lpj);

                    if ($existingLpj->status_lpj === 'valid'
                        || ($notaDihapus->isNotEmpty() && $existingLpj->status_lpj !== 'revisi')) {
                        throw ValidationException::withMessages([
                            'id_proposal' => 'Status LPJ sudah berubah. Muat ulang halaman lalu periksa kembali.',
                        ]);
                    }
                }

                $firstNotaPath = $storedNotas[0]['file_path'] ?? $existingLpj?->file_nota;

                if ($existingLpj) {
                    $existingLpj->update([
                        'total_realisasi' => $totalRealisasi,
                        'file_lpj' => $privateLpjPath,
                        'file_lpj_publik' => null,
                        'file_nota' => $firstNotaPath,
                        'status_lpj' => 'diajukan',
                        'id_pengunggah' => $user->id_user,
                        'tanggal_upload' => now(),
                    ]);
                    $lpj = $existingLpj;
                } else {
                    $lpj = Lpj::create([
                        'id_proposal' => $proposal->id_proposal,
                        'total_realisasi' => $totalRealisasi,
                        'file_lpj' => $privateLpjPath,
                        'file_lpj_publik' => null,
                        'file_nota' => $firstNotaPath,
                        'status_lpj' => 'diajukan',
                        'id_pengunggah' => $user->id_user,
                        'tanggal_upload' => now(),
                    ]);
                }

                foreach ($storedNotas as $nota) {
                    BuktiNota::create([
                        'id_lpj' => $lpj->id_lpj,
                        'nama_file' => $nota['nama_file'],
                        'file_path' => $nota['file_path'],
                        'keterangan' => $nota['keterangan'],
                        'nominal_nota' => $nota['nominal_nota'],
                    ]);
                }

                if ($notaDihapus->isNotEmpty()) {
                    BuktiNota::whereKey($notaDihapus->modelKeys())->delete();

                    if ($storedNotas === []) {
                        $lpj->update([
                            'file_nota' => $lpj->buktiNotas()->oldest('id_bukti_nota')->value('file_path'),
                        ]);
                    }
                }

                return $lpj->fresh(['buktiNotas', 'proposal']);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_values(array_filter($berkasBaru)));

            throw $e;
        }

        // Berkas lama baru dibuang setelah data tersimpan, dan hanya bila tidak dirujuk baris lain.
        if ($notaDihapus->isNotEmpty()) {
            $berkasTakTerpakai = $notaDihapus->pluck('file_path')->unique()->reject(
                fn (string $path): bool => BuktiNota::where('file_path', $path)->exists()
                    || Lpj::where('file_nota', $path)->orWhere('file_lpj', $path)->exists()
            );
            Storage::disk('local')->delete($berkasTakTerpakai->values()->all());

            Log::info('Bukti nota dihapus saat revisi LPJ.', [
                'id_lpj' => $lpj->id_lpj,
                'id_bukti_nota' => $notaDihapus->modelKeys(),
                'id_user' => $user->id_user,
            ]);
        }

        $pesan = sprintf(
            '%s mengunggah LPJ untuk "%s" dengan realisasi Rp %s.',
            $proposal->ormawa->nama_ormawa,
            $proposal->judul_kegiatan,
            number_format($totalRealisasi, 0, ',', '.')
        );

        $this->notifikasiService->kirimKeRole('kemahasiswaan', 'LPJ Baru Menunggu Verifikasi', $pesan, 'persetujuan');
        $this->notifikasiService->kirimKeRole('keuangan', 'Verifikasi Nota LPJ Masuk', $pesan, 'persetujuan');

        return $lpj;
    }

    public function verifikasiLpj(Lpj $lpj, User $verifikator, string $keputusan, ?string $catatan = null): Lpj
    {
        $lpj->loadMissing(['proposal.anggaran', 'proposal.ormawa']);
        $proposal = $lpj->proposal;

        if ($proposal?->anggaran?->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga verifikasi LPJ tidak diizinkan.',
            ]);
        }

        if (! in_array($keputusan, ['valid', 'revisi'], true)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Keputusan verifikasi LPJ tidak valid.',
            ]);
        }

        if ($keputusan === 'revisi' && blank($catatan)) {
            throw ValidationException::withMessages([
                'catatan_verifikasi' => 'Catatan verifikasi wajib diisi jika LPJ dikembalikan untuk revisi.',
            ]);
        }

        DB::transaction(function () use (&$lpj, &$proposal, $keputusan, $catatan): void {
            // Baca ulang dengan kunci baris: status di objek lama bisa sudah basi.
            $lpj = Lpj::with(['proposal.anggaran', 'proposal.ormawa'])
                ->lockForUpdate()
                ->findOrFail($lpj->id_lpj);
            $proposal = $lpj->proposal;

            if (! in_array($lpj->status_lpj, ['diajukan', 'revisi'], true)) {
                throw ValidationException::withMessages([
                    'keputusan' => 'LPJ ini sudah selesai diverifikasi dan tidak dapat diubah lagi.',
                ]);
            }

            $publicPath = $lpj->file_lpj_publik;

            if ($keputusan === 'valid' && $proposal !== null) {
                $periodeSlug = $proposal->anggaran->periodeSlug();
                $ormawaSlug = Str::slug($proposal->ormawa->nama_ormawa);
                $publicPath = "{$periodeSlug}/ringkasan-lpj/{$ormawaSlug}-lpj-{$lpj->id_lpj}.pdf";

                if ($lpj->file_lpj && Storage::disk('local')->exists($lpj->file_lpj)) {
                    Storage::disk('public')->put($publicPath, Storage::disk('local')->get($lpj->file_lpj));
                }
            }

            $lpj->update([
                'status_lpj' => $keputusan,
                'catatan_verifikasi' => $catatan,
                'file_lpj_publik' => $keputusan === 'valid' ? $publicPath : null,
            ]);

            if ($keputusan === 'valid') {
                $lpj->proposal()->update([
                    'status_proposal' => 'selesai',
                ]);
            }
        });

        if ($keputusan === 'valid') {
            $this->notifikasiService->kirimKeOrmawa(
                $proposal->id_ormawa,
                'LPJ Terverifikasi Valid & Dipublikasikan',
                sprintf(
                    'LPJ kegiatan "%s" telah divalidasi oleh %s. Ringkasan kegiatan kini tampil pada Portal Transparansi Publik.',
                    $proposal->judul_kegiatan,
                    $verifikator->nama
                ),
                'persetujuan'
            );
        } else {
            $this->notifikasiService->kirimKeOrmawa(
                $proposal->id_ormawa,
                'Revisi LPJ Diperlukan',
                sprintf(
                    'LPJ kegiatan "%s" dikembalikan oleh %s untuk perbaikan. Catatan: %s',
                    $proposal->judul_kegiatan,
                    $verifikator->nama,
                    $catatan
                ),
                'revisi'
            );
        }

        return $lpj->fresh(['proposal', 'buktiNotas']);
    }
}
