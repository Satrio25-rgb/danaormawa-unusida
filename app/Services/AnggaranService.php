<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\JejakPersetujuan;
use App\Models\KategoriAnggaran;
use App\Models\Ormawa;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnggaranService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Generate pagu awal otomatis untuk seluruh Ormawa aktif sesuai aturan kategori baku.
     * Untuk periode yang masih berjalan, hanya Ormawa yang belum punya pagu yang dibuatkan (susulan).
     *
     * @return Collection<int, Anggaran>
     */
    public function generatePaguAwal(string $periode, Carbon $tanggalMulai, Carbon $tanggalAkhir): Collection
    {
        $kategoris = KategoriAnggaran::all()->keyBy('nama_kategori');
        $ormawas = Ormawa::where('status_aktif', true)->get();
        $berjalan = Anggaran::where('periode', $periode)->orderBy('tanggal_mulai')->get();

        if ($berjalan->isNotEmpty()) {
            if ($berjalan->every(fn (Anggaran $a): bool => $a->isSelesai())) {
                throw ValidationException::withMessages([
                    'periode' => 'Periode '.$periode.' sudah ditutup (Mode Arsip). Gunakan nama periode baru.',
                ]);
            }

            if ($ormawas->pluck('id_ormawa')->diff($berjalan->pluck('id_ormawa'))->isEmpty()) {
                throw ValidationException::withMessages([
                    'periode' => 'Periode anggaran tersebut sudah terdaftar dan semua Ormawa aktif sudah punya pagu.',
                ]);
            }

            // Timer evaluasi Ormawa susulan mulai dari tanggal yang diisi, akhirnya ikut periode.
            // Rentang periode diambil dari yang paling awal sampai yang paling akhir.
            $awalPeriode = $berjalan->first()->tanggal_mulai;
            $tanggalAkhir = $berjalan->sortByDesc('tanggal_akhir')->first()->tanggal_akhir;

            if (! $tanggalMulai->betweenIncluded($awalPeriode, $tanggalAkhir)) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => sprintf(
                        'Tanggal mulai harus berada dalam periode %s (%s s.d. %s).',
                        $periode,
                        $awalPeriode->format('d M Y'),
                        $tanggalAkhir->format('d M Y')
                    ),
                ]);
            }
        }

        if ($berjalan->isEmpty()) {
            $this->pastikanPeriodeBaruSah($periode, $tanggalMulai, $tanggalAkhir);
        }

        return DB::transaction(function () use ($ormawas, $kategoris, $periode, $tanggalMulai, $tanggalAkhir): Collection {
            $created = collect();

            foreach ($ormawas as $ormawa) {
                $kategori = $this->resolveKategoriForOrmawa($ormawa, $kategoris);

                if (! $kategori) {
                    continue;
                }

                $anggaran = Anggaran::firstOrCreate(
                    [
                        'id_ormawa' => $ormawa->id_ormawa,
                        'periode' => $periode,
                    ],
                    [
                        'id_kategori' => $kategori->id_kategori,
                        'pagu_anggaran' => $kategori->default_pagu,
                        'saldo_tersedia' => $kategori->default_pagu,
                        'tanggal_mulai' => $tanggalMulai->toDateString(),
                        'tanggal_akhir' => $tanggalAkhir->toDateString(),
                        'status_anggaran' => 'aktif',
                    ]
                );

                if ($anggaran->wasRecentlyCreated) {
                    $created->push($anggaran);

                    $this->notifikasiService->kirimKeOrmawa(
                        $ormawa->id_ormawa,
                        'Pagu Anggaran Periode '.$periode.' Disahkan',
                        sprintf(
                            'Pagu anggaran awal sebesar Rp %s untuk periode %s telah aktif. Timer evaluasi 6 bulan dimulai per %s.',
                            number_format((float) $anggaran->pagu_anggaran, 0, ',', '.'),
                            $periode,
                            $tanggalMulai->format('d M Y')
                        ),
                        'persetujuan'
                    );
                }
            }

            return $created;
        });
    }

    /**
     * Nama periode baru harus berupa tahun berurutan dan masanya tidak boleh menimpa periode
     * yang masih berjalan. Periode yang sudah ditutup diabaikan agar salah input bisa diulang.
     */
    private function pastikanPeriodeBaruSah(string $periode, Carbon $tanggalMulai, Carbon $tanggalAkhir): void
    {
        if (! preg_match('/^(\d{4})\/(\d{4})$/D', $periode, $tahun) || (int) $tahun[2] !== (int) $tahun[1] + 1) {
            throw ValidationException::withMessages([
                'periode' => 'Nama periode harus berupa dua tahun berurutan, misalnya 2027/2028.',
            ]);
        }

        $bentrok = Anggaran::where('status_anggaran', '!=', 'selesai')
            ->whereDate('tanggal_mulai', '<=', $tanggalAkhir->toDateString())
            ->whereDate('tanggal_akhir', '>=', $tanggalMulai->toDateString())
            ->value('periode');

        if ($bentrok !== null) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Rentang tanggal bertumpang tindih dengan periode '.$bentrok.' yang masih berjalan.',
            ]);
        }
    }

    /**
     * Tutup periode anggaran: mengunci seluruh baris anggaran pada periode terpilih menjadi status 'selesai' (Mode Arsip).
     */
    public function tutupPeriode(string $periode, User $penutup): int
    {
        return DB::transaction(function () use ($periode, $penutup): int {
            // Dijalankan sebelum anggaran dikunci, selagi baris yang terdampak masih bisa dikenali.
            $this->batalkanYangBelumSelesai($periode, $penutup);

            return Anggaran::where('periode', $periode)
                ->where('status_anggaran', '!=', 'selesai')
                ->update([
                    'status_anggaran' => 'selesai',
                ]);
        });
    }

    /**
     * Proposal yang belum cair dan realokasi yang belum dieksekusi tidak bisa diproses lagi
     * setelah periode ditutup, jadi diakhiri di sini agar tidak menggantung di antrean.
     */
    private function batalkanYangBelumSelesai(string $periode, User $penutup): void
    {
        $terbuka = Anggaran::where('periode', $periode)
            ->where('status_anggaran', '!=', 'selesai')
            ->pluck('id_anggaran');

        $proposals = Proposal::whereIn('id_anggaran', $terbuka)
            ->whereIn('status_proposal', Proposal::BISA_DIBATALKAN)
            ->lockForUpdate()
            ->get();

        $alasan = 'Dibatalkan otomatis: periode '.$periode.' ditutup sebelum dana dicairkan.';

        foreach ($proposals as $proposal) {
            $proposal->update(['status_proposal' => 'dibatalkan']);
            JejakPersetujuan::catat($proposal->id_proposal, 'proposal', 'dibatalkan', $alasan, $penutup);

            $this->notifikasiService->kirimKeOrmawa(
                $proposal->id_ormawa,
                'Proposal Dibatalkan (Periode Ditutup)',
                sprintf('Proposal "%s": %s', $proposal->judul_kegiatan, $alasan),
                'peringatan'
            );
        }

        Realokasi::where(fn ($q) => $q->whereIn('id_anggaran_asal', $terbuka)->orWhereIn('id_anggaran_tujuan', $terbuka))
            ->whereIn('status_realokasi', ['draf', 'revisi', 'disetujui'])
            ->update([
                'status_realokasi' => 'ditolak',
                'catatan_validator' => 'Ditolak otomatis: periode '.$periode.' ditutup sebelum dieksekusi.',
            ]);
    }

    public function hitungRealokasiNeto(Anggaran $anggaran): float
    {
        return $anggaran->realokasi_neto;
    }

    public function hitungPaguEfektif(Anggaran $anggaran): float
    {
        return $anggaran->pagu_efektif;
    }

    public function hitungDanaTerpakai(Anggaran $anggaran): float
    {
        return $anggaran->dana_terpakai;
    }

    public function hitungPersentaseSerapan(Anggaran $anggaran): float
    {
        $pagu = (float) $anggaran->pagu_anggaran;

        if ($pagu <= 0) {
            return 0.0;
        }

        $terpakai = $this->hitungDanaTerpakai($anggaran);

        return round(($terpakai / $pagu) * 100, 2);
    }

    public function getBatasEvaluasi(Anggaran $anggaran): Carbon
    {
        return Carbon::parse($anggaran->tanggal_mulai)->addMonths(6);
    }

    public function hitungSisaHariEvaluasi(Anggaran $anggaran, ?Carbon $referenceDate = null): int
    {
        $now = ($referenceDate ?? now())->copy()->startOfDay();
        $batas = $this->getBatasEvaluasi($anggaran)->startOfDay();

        return (int) $now->diffInDays($batas, false);
    }

    /**
     * @param  Collection<string, KategoriAnggaran>  $kategoris
     */
    private function resolveKategoriForOrmawa(Ormawa $ormawa, Collection $kategoris): ?KategoriAnggaran
    {
        $jenis = strtolower(trim($ormawa->jenis_ormawa));

        return match (true) {
            in_array($jenis, ['bem univ', 'bem universitas'], true) => $kategoris->get('BEM Universitas'),
            $jenis === 'dpm' => $kategoris->get('DPM'),
            $jenis === 'bem fakultas' => $kategoris->get('BEM Fakultas'),
            default => $kategoris->get('HIMA & UKM'),
        };
    }
}
