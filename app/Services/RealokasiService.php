<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\Realokasi;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RealokasiService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Daftar anggaran aktif yang BOLEH menjadi penerima realokasi.
     * DPM dan BEM Universitas dikecualikan secara ketat (Anti Konflik Kepentingan).
     *
     * @return Collection<int, Anggaran>
     */
    public function getEligibleTargets(?int $excludeAnggaranId = null): Collection
    {
        return Anggaran::with(['ormawa', 'kategori'])
            ->withRingkasanKeuangan()
            ->where('status_anggaran', 'aktif')
            ->when($excludeAnggaranId !== null, fn ($q) => $q->where('id_anggaran', '!=', $excludeAnggaranId))
            ->whereHas('ormawa', fn ($q) => $q->where('status_aktif', true))
            ->get()
            ->filter(fn (Anggaran $anggaran): bool => $anggaran->ormawa !== null && ! $anggaran->ormawa->isDilarangRealokasi())
            ->values();
    }

    /**
     * DPM menyusun draf pemindahan dana dari anggaran berstatus 'dibekukan' ke Ormawa aktif yang eligible.
     *
     * @param  array<string, mixed>  $data
     */
    public function buatDraf(User $pembuat, array $data): Realokasi
    {
        $anggaranAsal = Anggaran::with('ormawa')->find($data['id_anggaran_asal'] ?? null);
        $anggaranTujuan = Anggaran::with('ormawa')->find($data['id_anggaran_tujuan'] ?? null);

        if (! $anggaranAsal) {
            throw ValidationException::withMessages([
                'id_anggaran_asal' => 'Anggaran sumber tidak ditemukan.',
            ]);
        }

        if ($anggaranAsal->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran_asal' => 'Periode anggaran sumber sudah ditutup (Mode Arsip) dan tidak dapat direalokasikan.',
            ]);
        }

        if ($anggaranAsal->status_anggaran !== 'dibekukan') {
            throw ValidationException::withMessages([
                'id_anggaran_asal' => 'Hanya anggaran berstatus DIBEKUKAN yang dapat direalokasikan.',
            ]);
        }

        if (! $anggaranTujuan) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Anggaran tujuan tidak ditemukan.',
            ]);
        }

        if ($anggaranTujuan->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Periode anggaran tujuan sudah ditutup (Mode Arsip) dan tidak dapat menerima realokasi.',
            ]);
        }

        if ($anggaranAsal->id_anggaran === $anggaranTujuan->id_anggaran) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Anggaran tujuan tidak boleh sama dengan anggaran sumber.',
            ]);
        }

        $this->pastikanPeriodeSama($anggaranAsal, $anggaranTujuan);

        if ($anggaranTujuan->status_anggaran !== 'aktif' || ! $anggaranTujuan->ormawa?->status_aktif) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Anggaran tujuan wajib milik Ormawa aktif dengan status anggaran aktif.',
            ]);
        }

        // LARANGAN KERAS SISTEM: DPM & BEM Universitas tidak pernah boleh dipilih
        if ($anggaranTujuan->ormawa->isDilarangRealokasi()) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'PELANGGARAN ATURAN: DPM dan BEM Universitas dikunci oleh sistem dan dilarang menjadi penerima realokasi dana.',
            ]);
        }

        $nominal = round((float) $data['nominal_realokasi'], 2);

        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal_realokasi' => 'Nominal realokasi harus lebih dari Rp 0.',
            ]);
        }

        if ($nominal > (float) $anggaranAsal->saldo_tersedia) {
            throw ValidationException::withMessages([
                'nominal_realokasi' => sprintf(
                    'Nominal realokasi (Rp %s) melebihi sisa dana dibekukan (Rp %s).',
                    number_format($nominal, 0, ',', '.'),
                    number_format((float) $anggaranAsal->saldo_tersedia, 0, ',', '.')
                ),
            ]);
        }

        $sisaBelumDiplot = $this->hitungSisaBelumDiplot($anggaranAsal);
        if ($nominal > $sisaBelumDiplot) {
            throw ValidationException::withMessages([
                'nominal_realokasi' => sprintf(
                    'Nominal realokasi (Rp %s) melebihi sisa dana beku yang belum di-plotting (Rp %s).',
                    number_format($nominal, 0, ',', '.'),
                    number_format($sisaBelumDiplot, 0, ',', '.')
                ),
            ]);
        }

        $realokasi = Realokasi::create([
            'id_anggaran_asal' => $anggaranAsal->id_anggaran,
            'id_anggaran_tujuan' => $anggaranTujuan->id_anggaran,
            'nominal_realokasi' => $nominal,
            'alasan' => $data['alasan'],
            'status_realokasi' => 'draf',
            'id_pembuat' => $pembuat->id_user,
        ]);

        $this->notifikasiService->kirimKeRole(
            'kemahasiswaan',
            'Draf Realokasi Anggaran Menunggu Validasi',
            sprintf(
                'DPM mengajukan realokasi dana beku Rp %s dari %s ke %s.',
                number_format($nominal, 0, ',', '.'),
                $anggaranAsal->ormawa->nama_ormawa,
                $anggaranTujuan->ormawa->nama_ormawa
            ),
            'realokasi'
        );

        return $realokasi;
    }

    /**
     * DPM memperbaiki draf realokasi yang dikembalikan (status 'revisi') oleh Biro Kemahasiswaan.
     *
     * @param  array<string, mixed>  $data
     */
    public function perbaikiDraf(Realokasi $realokasi, User $pembuat, array $data): Realokasi
    {
        if ($realokasi->status_realokasi !== 'revisi') {
            throw ValidationException::withMessages([
                'status_realokasi' => 'Hanya draf realokasi berstatus revisi yang dapat diperbaiki.',
            ]);
        }

        $anggaranAsal = Anggaran::with('ormawa')->find($data['id_anggaran_asal'] ?? null);
        $anggaranTujuan = Anggaran::with('ormawa')->find($data['id_anggaran_tujuan'] ?? null);

        if (! $anggaranAsal) {
            throw ValidationException::withMessages([
                'id_anggaran_asal' => 'Anggaran sumber tidak ditemukan.',
            ]);
        }

        if ($anggaranAsal->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran_asal' => 'Periode anggaran sumber sudah ditutup (Mode Arsip) dan tidak dapat direalokasikan.',
            ]);
        }

        if ($anggaranAsal->status_anggaran !== 'dibekukan') {
            throw ValidationException::withMessages([
                'id_anggaran_asal' => 'Hanya anggaran berstatus DIBEKUKAN yang dapat direalokasikan.',
            ]);
        }

        if (! $anggaranTujuan) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Anggaran tujuan tidak ditemukan.',
            ]);
        }

        if ($anggaranTujuan->isSelesai()) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Periode anggaran tujuan sudah ditutup (Mode Arsip) dan tidak dapat menerima realokasi.',
            ]);
        }

        if ($anggaranAsal->id_anggaran === $anggaranTujuan->id_anggaran) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Anggaran tujuan tidak boleh sama dengan anggaran sumber.',
            ]);
        }

        $this->pastikanPeriodeSama($anggaranAsal, $anggaranTujuan);

        if ($anggaranTujuan->status_anggaran !== 'aktif' || ! $anggaranTujuan->ormawa?->status_aktif) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'Anggaran tujuan wajib milik Ormawa aktif dengan status anggaran aktif.',
            ]);
        }

        if ($anggaranTujuan->ormawa->isDilarangRealokasi()) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => 'PELANGGARAN ATURAN: DPM dan BEM Universitas dikunci oleh sistem dan dilarang menjadi penerima realokasi dana.',
            ]);
        }

        $nominal = round((float) $data['nominal_realokasi'], 2);

        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal_realokasi' => 'Nominal realokasi harus lebih dari Rp 0.',
            ]);
        }

        $sisaBelumDiplot = $this->hitungSisaBelumDiplot($anggaranAsal, $realokasi->id_realokasi);
        if ($nominal > $sisaBelumDiplot) {
            throw ValidationException::withMessages([
                'nominal_realokasi' => sprintf(
                    'Nominal realokasi (Rp %s) melebihi sisa dana beku yang tersedia untuk di-plotting (Rp %s).',
                    number_format($nominal, 0, ',', '.'),
                    number_format($sisaBelumDiplot, 0, ',', '.')
                ),
            ]);
        }

        $realokasi->update([
            'id_anggaran_asal' => $anggaranAsal->id_anggaran,
            'id_anggaran_tujuan' => $anggaranTujuan->id_anggaran,
            'nominal_realokasi' => $nominal,
            'alasan' => $data['alasan'],
            'status_realokasi' => 'draf',
        ]);

        $this->notifikasiService->kirimKeRole(
            'kemahasiswaan',
            'Revisi Draf Realokasi Dikirim Ulang',
            sprintf(
                'DPM (%s) mengirim ulang perbaikan draf realokasi Rp %s dari %s ke %s untuk divalidasi.',
                $pembuat->nama,
                number_format($nominal, 0, ',', '.'),
                $anggaranAsal->ormawa->nama_ormawa,
                $anggaranTujuan->ormawa->nama_ormawa
            ),
            'realokasi'
        );

        return $realokasi->fresh(['anggaranAsal.ormawa', 'anggaranTujuan.ormawa']);
    }

    /**
     * Biro Kemahasiswaan memvalidasi draf realokasi DPM (disetujui / revisi / ditolak).
     */
    public function validasiDraf(Realokasi $realokasi, User $validator, string $keputusan, ?string $catatan = null): Realokasi
    {
        $realokasi = DB::transaction(function () use ($realokasi, $validator, $keputusan, $catatan): Realokasi {
            if (! in_array($keputusan, ['disetujui', 'revisi', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Keputusan validasi realokasi tidak valid.',
                ]);
            }

            // Baca ulang dengan kunci baris: status di objek lama bisa sudah basi.
            $realokasi = Realokasi::lockForUpdate()->findOrFail($realokasi->id_realokasi);

            if (! in_array($realokasi->status_realokasi, ['draf', 'revisi'], true)) {
                throw ValidationException::withMessages([
                    'status_realokasi' => 'Draf realokasi ini sudah diproses dan tidak dapat divalidasi ulang.',
                ]);
            }

            // Yang masih direvisi belum dikirim ulang, jadi belum ada yang bisa disetujui.
            if ($keputusan === 'disetujui' && $realokasi->status_realokasi === 'revisi') {
                throw ValidationException::withMessages([
                    'status_realokasi' => 'Draf realokasi masih menunggu perbaikan dari DPM dan baru dapat disetujui setelah dikirim ulang.',
                ]);
            }

            if (in_array($keputusan, ['revisi', 'ditolak'], true) && blank($catatan)) {
                throw ValidationException::withMessages([
                    'catatan_validator' => 'Catatan wajib diisi apabila draf dikembalikan untuk revisi atau ditolak.',
                ]);
            }

            $realokasi->loadMissing(['anggaranAsal.ormawa', 'anggaranTujuan.ormawa']);

            if ($realokasi->anggaranAsal?->isSelesai() || $realokasi->anggaranTujuan?->isSelesai()) {
                throw ValidationException::withMessages([
                    'status_realokasi' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga validasi realokasi tidak diizinkan.',
                ]);
            }

            if ($keputusan === 'disetujui') {
                $this->pastikanPeriodeSama($realokasi->anggaranAsal, $realokasi->anggaranTujuan);

                // Penerima bisa saja dibekukan atau dinonaktifkan setelah draf dibuat.
                if (! $this->penerimaMasihAktif($realokasi->anggaranTujuan)) {
                    throw ValidationException::withMessages([
                        'id_anggaran_tujuan' => 'Anggaran penerima sudah tidak aktif. Kembalikan draf ini untuk revisi atau tolak.',
                    ]);
                }

                // Sisa dana beku bisa berubah sejak draf dikirim, jadi diperiksa ulang saat akan disetujui.
                $asal = Anggaran::lockForUpdate()->findOrFail($realokasi->id_anggaran_asal);

                if ((float) $realokasi->nominal_realokasi > $this->hitungSisaBelumDiplot($asal, $realokasi->id_realokasi)) {
                    throw ValidationException::withMessages([
                        'nominal_realokasi' => 'Nominal draf melebihi sisa dana beku yang belum di-plotting. Kembalikan atau tolak draf ini.',
                    ]);
                }
            }

            if ($realokasi->anggaranTujuan->ormawa->isDilarangRealokasi()) {
                throw ValidationException::withMessages([
                    'id_anggaran_tujuan' => 'DPM dan BEM Universitas tidak diperbolehkan menerima realokasi dana.',
                ]);
            }

            $realokasi->update([
                'status_realokasi' => $keputusan,
                'id_validator' => $validator->id_user,
                'catatan_validator' => $catatan,
            ]);

            return $realokasi;
        });

        $judulNotif = match ($keputusan) {
            'disetujui' => 'Draf Realokasi Disetujui Kemahasiswaan',
            'ditolak' => 'Draf Realokasi Ditolak Kemahasiswaan',
            default => 'Draf Realokasi Perlu Revisi',
        };

        $keteranganKeputusan = match ($keputusan) {
            'disetujui' => 'telah DISETUJUI dan siap dieksekusi',
            'ditolak' => 'DITOLAK',
            default => 'dikembalikan untuk REVISI',
        };

        $this->notifikasiService->kirimKeRole(
            'dpm',
            $judulNotif,
            sprintf(
                'Draf realokasi Rp %s (%s -> %s) %s oleh %s.%s',
                number_format((float) $realokasi->nominal_realokasi, 0, ',', '.'),
                $realokasi->anggaranAsal->ormawa->nama_ormawa,
                $realokasi->anggaranTujuan->ormawa->nama_ormawa,
                $keteranganKeputusan,
                $validator->nama,
                $catatan ? ' Catatan: '.$catatan : ''
            ),
            'realokasi'
        );

        return $realokasi->fresh();
    }

    /**
     * Eksekusi pemindahan saldo realokasi dalam satu transaksi database atomik (ACID)
     * dengan row-level locking agar aman dari double-submit & selisih perhitungan.
     */
    public function eksekusiRealokasi(Realokasi $realokasi, User $eksekutor): Realokasi
    {
        $executed = DB::transaction(function () use ($realokasi): Realokasi {
            /** @var Realokasi $lockedRealokasi */
            $lockedRealokasi = Realokasi::where('id_realokasi', $realokasi->id_realokasi)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRealokasi->status_realokasi !== 'disetujui') {
                throw ValidationException::withMessages([
                    'status_realokasi' => 'Realokasi hanya dapat dieksekusi sekali setelah berstatus DISETUJUI oleh Biro Kemahasiswaan.',
                ]);
            }

            // Kunci kedua baris anggaran dalam urutan PK menaik untuk mencegah deadlock
            $ids = [
                $lockedRealokasi->id_anggaran_asal,
                $lockedRealokasi->id_anggaran_tujuan,
            ];
            sort($ids);

            $lockedAnggarans = Anggaran::with('ormawa')
                ->whereIn('id_anggaran', $ids)
                ->orderBy('id_anggaran')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_anggaran');

            /** @var Anggaran $anggaranAsal */
            $anggaranAsal = $lockedAnggarans->get($lockedRealokasi->id_anggaran_asal);
            /** @var Anggaran $anggaranTujuan */
            $anggaranTujuan = $lockedAnggarans->get($lockedRealokasi->id_anggaran_tujuan);

            if (! $anggaranAsal || ! $anggaranTujuan) {
                throw ValidationException::withMessages([
                    'id_realokasi' => 'Anggaran sumber atau tujuan tidak ditemukan.',
                ]);
            }

            if ($anggaranAsal->isSelesai() || $anggaranTujuan->isSelesai()) {
                throw ValidationException::withMessages([
                    'status_realokasi' => 'Periode anggaran ini sudah ditutup (Mode Arsip) sehingga eksekusi realokasi tidak diizinkan.',
                ]);
            }

            $this->pastikanPeriodeSama($anggaranAsal, $anggaranTujuan);

            if ($anggaranAsal->status_anggaran !== 'dibekukan') {
                throw ValidationException::withMessages([
                    'id_anggaran_asal' => 'Anggaran sumber wajib berstatus dibekukan saat eksekusi.',
                ]);
            }

            if ($anggaranTujuan->ormawa->isDilarangRealokasi()) {
                throw ValidationException::withMessages([
                    'id_anggaran_tujuan' => 'DPM dan BEM Universitas dilarang keras menerima dana realokasi.',
                ]);
            }

            // Draf yang sudah disetujui tidak bisa diubah lagi, jadi dibatalkan
            // supaya dana bekunya bisa di-plotting ke penerima lain.
            if (! $this->penerimaMasihAktif($anggaranTujuan)) {
                $lockedRealokasi->update([
                    'status_realokasi' => 'ditolak',
                    'catatan_validator' => trim($lockedRealokasi->catatan_validator.' [Dibatalkan sistem: anggaran penerima sudah tidak aktif saat eksekusi.]'),
                ]);

                return $lockedRealokasi->fresh(['anggaranAsal.ormawa', 'anggaranTujuan.ormawa']);
            }

            $nominal = round((float) $lockedRealokasi->nominal_realokasi, 2);

            if ($nominal <= 0) {
                throw ValidationException::withMessages([
                    'nominal_realokasi' => 'Nominal realokasi tidak valid.',
                ]);
            }

            $bisaDipindah = round(max(0.0, (float) $anggaranAsal->saldo_tersedia - $anggaranAsal->danaTertahanProposal()), 2);

            if ($bisaDipindah < $nominal) {
                throw ValidationException::withMessages([
                    'nominal_realokasi' => sprintf(
                        'Saldo anggaran sumber tidak mencukupi (Bisa dipindahkan: Rp %s).',
                        number_format($bisaDipindah, 0, ',', '.')
                    ),
                ]);
            }

            $anggaranAsal->update([
                'saldo_tersedia' => round((float) $anggaranAsal->saldo_tersedia - $nominal, 2),
            ]);

            $anggaranTujuan->update([
                'saldo_tersedia' => round((float) $anggaranTujuan->saldo_tersedia + $nominal, 2),
            ]);

            $lockedRealokasi->update([
                'status_realokasi' => 'dieksekusi',
                'tanggal_eksekusi' => now(),
            ]);

            return $lockedRealokasi->fresh(['anggaranAsal.ormawa', 'anggaranTujuan.ormawa']);
        });

        // Dilempar di luar transaksi agar pembatalan di atas tidak ikut di-rollback.
        if ($executed->status_realokasi === 'ditolak') {
            $pesanBatal = sprintf(
                'Realokasi Rp %s ke %s dibatalkan karena anggaran penerima sudah tidak aktif. Dana beku dapat di-plotting ulang.',
                number_format((float) $executed->nominal_realokasi, 0, ',', '.'),
                $executed->anggaranTujuan->ormawa->nama_ormawa
            );

            $this->notifikasiService->kirimKeRole('dpm', 'Realokasi Dibatalkan Sistem', $pesanBatal, 'realokasi');
            $this->notifikasiService->kirimKeRole('kemahasiswaan', 'Realokasi Dibatalkan Sistem', $pesanBatal, 'realokasi');

            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => $pesanBatal,
            ]);
        }

        $nominalFormatted = number_format((float) $executed->nominal_realokasi, 0, ',', '.');
        $asalNama = $executed->anggaranAsal->ormawa->nama_ormawa;
        $tujuanNama = $executed->anggaranTujuan->ormawa->nama_ormawa;

        // Tembusan ke Biro Keuangan & Kemahasiswaan
        $pesanTembusan = sprintf(
            'Eksekusi realokasi dana sebesar Rp %s dari %s ke %s telah selesai dilakukan oleh %s pada %s.',
            $nominalFormatted,
            $asalNama,
            $tujuanNama,
            $eksekutor->nama,
            $executed->tanggal_eksekusi->format('d M Y H:i')
        );

        $this->notifikasiService->kirimKeRole('keuangan', 'Tembusan Audit: Realokasi Dana Dieksekusi', $pesanTembusan, 'realokasi');
        $this->notifikasiService->kirimKeRole('kemahasiswaan', 'Realokasi Dana Telah Dieksekusi', $pesanTembusan, 'realokasi');

        $this->notifikasiService->kirimKeOrmawa(
            $executed->anggaranAsal->id_ormawa,
            'Dana Beku Direalokasikan',
            sprintf('Sebesar Rp %s dari sisa anggaran dibekukan telah dialihkan ke %s berdasarkan ketetapan DPM & Kemahasiswaan.', $nominalFormatted, $tujuanNama),
            'realokasi'
        );

        $this->notifikasiService->kirimKeOrmawa(
            $executed->anggaranTujuan->id_ormawa,
            'Tambahan Saldo Realokasi Diterima',
            sprintf('Ormawa Anda menerima tambahan saldo anggaran sebesar Rp %s dari realokasi dana beku %s.', $nominalFormatted, $asalNama),
            'realokasi'
        );

        return $executed;
    }

    private function penerimaMasihAktif(Anggaran $tujuan): bool
    {
        return $tujuan->status_anggaran === 'aktif' && (bool) $tujuan->ormawa?->status_aktif;
    }

    /**
     * Dana tidak boleh berpindah tahun anggaran, walaupun kedua periode masih terbuka.
     */
    private function pastikanPeriodeSama(Anggaran $asal, Anggaran $tujuan): void
    {
        if ($asal->periode !== $tujuan->periode) {
            throw ValidationException::withMessages([
                'id_anggaran_tujuan' => sprintf(
                    'Periode anggaran sumber (%s) dan tujuan (%s) berbeda. Realokasi hanya boleh dalam periode yang sama.',
                    $asal->periode,
                    $tujuan->periode
                ),
            ]);
        }
    }

    private function hitungSisaBelumDiplot(Anggaran $anggaranAsal, ?int $excludeRealokasiId = null): float
    {
        $totalPending = (float) Realokasi::where('id_anggaran_asal', $anggaranAsal->id_anggaran)
            ->whereIn('status_realokasi', ['draf', 'disetujui'])
            ->when($excludeRealokasiId !== null, fn ($q) => $q->where('id_realokasi', '!=', $excludeRealokasiId))
            ->sum('nominal_realokasi');

        return round(max(0.0, (float) $anggaranAsal->saldo_tersedia - $anggaranAsal->danaTertahanProposal() - $totalPending), 2);
    }
}
