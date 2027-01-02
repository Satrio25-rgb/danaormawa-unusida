<?php

namespace App\Services;

use App\Models\BuktiNota;
use App\Models\JejakPersetujuan;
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
     * Upload LPJ & bukti nota ke private disk per periode & slug Ormawa.
     * Berkas LPJ tidak pernah disalin ke public disk.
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
        array $hapusNotaIds = [],
        array $nominalLama = []
    ): Lpj {
        $proposal->loadMissing(['anggaran', 'ormawa', 'lpj']);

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

        if ($existingLpj && $existingLpj->status_lpj !== 'revisi') {
            throw ValidationException::withMessages([
                'id_proposal' => 'LPJ sedang menunggu verifikasi dan hanya dapat diubah bila dikembalikan untuk revisi.',
            ]);
        }

        if (! $proposal->lpjSudahBisaDiunggah()) {
            throw ValidationException::withMessages([
                'id_proposal' => 'LPJ baru dapat diunggah mulai tanggal kegiatan ('.$proposal->tanggal_kegiatan->format('d M Y').').',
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

        $nominalBaru = $this->nominalNotaBaru($buktiNotaFiles, $nominalNotas);
        $nominalDiubah = $this->nominalNotaLama($existingLpj, $hapusNotaIds, $nominalLama);

        $berkasLpjLama = $existingLpj?->file_lpj;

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
                    'nominal_nota' => $nominalBaru[$index],
                ];
            }

            $lpj = DB::transaction(function () use ($proposal, $user, $existingLpj, $privateLpjPath, $storedNotas, $notaDihapus, $nominalDiubah): Lpj {
                if ($existingLpj) {
                    // Baca ulang dengan kunci baris: LPJ bisa sudah diverifikasi sejak halaman dibuka.
                    $existingLpj = Lpj::lockForUpdate()->findOrFail($existingLpj->id_lpj);

                    if ($existingLpj->status_lpj !== 'revisi') {
                        throw ValidationException::withMessages([
                            'id_proposal' => 'Status LPJ sudah berubah. Muat ulang halaman lalu periksa kembali.',
                        ]);
                    }
                } elseif (Proposal::lockForUpdate()->findOrFail($proposal->id_proposal)->status_proposal !== 'dicairkan'
                    || Lpj::where('id_proposal', $proposal->id_proposal)->exists()) {
                    // Pencairan bisa dibatalkan, atau LPJ sudah terkirim, sejak halaman dibuka.
                    // Kunci baris menahan permintaan yang berbarengan sampai LPJ tersimpan.
                    throw ValidationException::withMessages([
                        'id_proposal' => 'Status proposal sudah berubah. Muat ulang halaman lalu periksa kembali.',
                    ]);
                }

                $firstNotaPath = $storedNotas[0]['file_path'] ?? $existingLpj?->file_nota;

                if ($existingLpj) {
                    $existingLpj->update([
                        'file_lpj' => $privateLpjPath,
                        'file_nota' => $firstNotaPath,
                        'status_lpj' => 'diajukan',
                        'id_pengunggah' => $user->id_user,
                        'tanggal_upload' => now(),
                    ]);
                    $lpj = $existingLpj;
                } else {
                    $lpj = Lpj::create([
                        'id_proposal' => $proposal->id_proposal,
                        // Diisi dari jumlah nota setelah nota tersimpan.
                        'total_realisasi' => 0,
                        'file_lpj' => $privateLpjPath,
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

                foreach ($nominalDiubah as $idNota => $nominal) {
                    $lpj->buktiNotas()->whereKey($idNota)->update(['nominal_nota' => $nominal]);
                }

                $lpj->update(['total_realisasi' => $this->hitungRealisasi($lpj)]);

                return $lpj->fresh(['buktiNotas', 'proposal']);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_values(array_filter($berkasBaru)));

            throw $e;
        }

        // Berkas lama baru dibuang setelah data tersimpan, dan hanya bila tidak dirujuk baris lain.
        $berkasTakTerpakai = $notaDihapus->pluck('file_path')->push($berkasLpjLama)->filter()->unique()->reject(
            fn (string $path): bool => BuktiNota::where('file_path', $path)->exists()
                || Lpj::where('file_nota', $path)->orWhere('file_lpj', $path)->exists()
        );
        Storage::disk('local')->delete($berkasTakTerpakai->values()->all());

        if ($notaDihapus->isNotEmpty()) {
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
            number_format((float) $lpj->total_realisasi, 0, ',', '.')
        );

        $this->notifikasiService->kirimKeRole('kemahasiswaan', 'LPJ Baru Menunggu Verifikasi', $pesan, 'persetujuan');
        $this->notifikasiService->kirimKeRole('keuangan', 'Verifikasi Nota LPJ Masuk', $pesan, 'persetujuan');

        return $lpj;
    }

    public function verifikasiLpj(Lpj $lpj, User $verifikator, string $keputusan, ?string $catatan = null): Lpj
    {
        $lpj->loadMissing(['proposal.anggaran', 'proposal.ormawa']);
        $proposal = $lpj->proposal;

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

        DB::transaction(function () use (&$lpj, &$proposal, $verifikator, $keputusan, $catatan): void {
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

            // Yang masih direvisi belum dikirim ulang, jadi belum ada yang bisa disahkan.
            if ($keputusan === 'valid' && $lpj->status_lpj === 'revisi') {
                throw ValidationException::withMessages([
                    'keputusan' => 'LPJ masih menunggu perbaikan dari Ormawa dan baru dapat disahkan setelah dikirim ulang.',
                ]);
            }

            // LPJ lama yang terlanjur melebihi dana cair hanya boleh dikembalikan untuk revisi.
            if ($keputusan === 'valid') {
                $this->pastikanRealisasiWajar($proposal, (float) $lpj->total_realisasi);
            }

            $lpj->update([
                'status_lpj' => $keputusan,
                'catatan_verifikasi' => $catatan,
            ]);

            JejakPersetujuan::catat($lpj->id_proposal, 'lpj', $keputusan, $catatan, $verifikator);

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

    public function catatSetoranSisa(Lpj $lpj, User $penerima): Lpj
    {
        $lpj = DB::transaction(function () use ($lpj, $penerima): Lpj {
            $terkunci = Lpj::with(['proposal.pencairan'])->lockForUpdate()->findOrFail($lpj->id_lpj);

            if ($terkunci->status_lpj !== 'valid' || $terkunci->sisa_disetor_pada !== null || $terkunci->sisaDana() <= 0) {
                throw ValidationException::withMessages([
                    'id_lpj' => 'Tidak ada sisa dana yang perlu dicatat untuk LPJ ini.',
                ]);
            }

            $terkunci->update([
                'sisa_disetor_pada' => now(),
                'id_penerima_sisa' => $penerima->id_user,
                'nama_penerima_sisa' => $penerima->nama,
            ]);

            return $terkunci;
        });

        $this->notifikasiService->kirimKeOrmawa(
            $lpj->proposal->id_ormawa,
            'Setoran Sisa Dana Diterima',
            sprintf(
                'Sisa dana Rp %s dari kegiatan "%s" telah dicatat diterima oleh %s.',
                number_format($lpj->sisaDana(), 0, ',', '.'),
                $lpj->proposal->judul_kegiatan,
                $penerima->nama
            ),
            'persetujuan'
        );

        return $lpj;
    }

    /**
     * Nominal nota baru menurut indeks berkasnya. Setiap berkas wajib bernominal,
     * dan nominal tanpa berkas ditolak agar tidak hilang diam-diam dari total.
     *
     * @param  array<int, mixed>  $berkas
     * @param  array<int, mixed>  $nominal
     * @return array<int, float>
     */
    private function nominalNotaBaru(array $berkas, array $nominal): array
    {
        $hasil = [];

        foreach ($berkas as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $nilai = round((float) ($nominal[$index] ?? 0), 2);

            if ($nilai <= 0) {
                throw ValidationException::withMessages([
                    'nominal_nota' => 'Nominal setiap nota wajib diisi.',
                ]);
            }

            $hasil[$index] = $nilai;
        }

        foreach ($nominal as $index => $nilai) {
            if (filled($nilai) && ! isset($hasil[$index])) {
                throw ValidationException::withMessages([
                    'bukti_nota' => 'Ada nominal yang diisi tanpa berkas notanya.',
                ]);
            }
        }

        return $hasil;
    }

    /**
     * Nominal nota lama yang dipertahankan: yang diisi ulang saat revisi dikembalikan,
     * dan semua nota yang tersisa harus sudah bernominal.
     *
     * @param  array<int, int>  $hapusNotaIds
     * @param  array<int|string, mixed>  $nominalLama
     * @return array<int, float>
     */
    private function nominalNotaLama(?Lpj $lpj, array $hapusNotaIds, array $nominalLama): array
    {
        $tersisa = $lpj?->buktiNotas()->get()->whereNotIn('id_bukti_nota', $hapusNotaIds)->keyBy('id_bukti_nota')
            ?? collect();
        $nominalLama = array_diff_key(array_filter($nominalLama, 'filled'), array_flip($hapusNotaIds));

        if ($nominalLama !== [] && $lpj?->status_lpj !== 'revisi') {
            throw ValidationException::withMessages([
                'nominal_lama' => 'Nominal nota hanya dapat diubah saat LPJ dikembalikan untuk revisi.',
            ]);
        }

        $diubah = [];

        foreach ($nominalLama as $id => $nilai) {
            if (! $tersisa->has((int) $id)) {
                throw ValidationException::withMessages([
                    'nominal_lama' => 'Bukti nota yang diubah tidak ditemukan pada LPJ ini.',
                ]);
            }

            $diubah[(int) $id] = round((float) $nilai, 2);
        }

        foreach ($tersisa as $id => $nota) {
            if (($diubah[$id] ?? (float) $nota->nominal_nota) <= 0) {
                throw ValidationException::withMessages([
                    'nominal_lama' => 'Lengkapi nominal pada nota yang sudah terunggah.',
                ]);
            }
        }

        return $diubah;
    }

    /** Jumlah nota, dibatasi dana cair; kelebihannya ditanggung Ormawa. */
    private function hitungRealisasi(Lpj $lpj): float
    {
        $totalNota = round((float) $lpj->buktiNotas()->sum('nominal_nota'), 2);
        $proposal = $lpj->proposal()->firstOrFail();
        $danaCair = (float) ($proposal->pencairan()->value('nominal_cair') ?? $proposal->nominal_pengajuan);

        return min($totalNota, $danaCair);
    }

    private function pastikanRealisasiWajar(Proposal $proposal, float $totalRealisasi): void
    {
        $danaCair = (float) ($proposal->pencairan()->value('nominal_cair') ?? $proposal->nominal_pengajuan);

        if ($totalRealisasi > $danaCair) {
            throw ValidationException::withMessages([
                'total_realisasi' => sprintf(
                    'Total realisasi (Rp %s) tidak boleh melebihi dana yang dicairkan (Rp %s).',
                    number_format($totalRealisasi, 0, ',', '.'),
                    number_format($danaCair, 0, ',', '.')
                ),
            ]);
        }
    }
}
