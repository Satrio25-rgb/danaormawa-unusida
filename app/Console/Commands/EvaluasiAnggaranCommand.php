<?php

namespace App\Console\Commands;

use App\Models\Anggaran;
use App\Models\Notifikasi;
use App\Services\AnggaranService;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class EvaluasiAnggaranCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'anggaran:evaluasi {--date= : Tanggal referensi evaluasi (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluasi otomatis serapan anggaran Ormawa (< 50% pada bulan ke-5 kirim peringatan, bulan ke-6 bekukan anggaran & beri notifikasi ke DPM).';

    public function __construct(
        private readonly AnggaranService $anggaranService,
        private readonly NotifikasiService $notifikasiService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $evalDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))->startOfDay()
            : now()->startOfDay();

        $anggarans = Anggaran::with(['ormawa', 'kategori'])
            ->where('status_anggaran', 'aktif')
            ->get();

        $totalPeringatan = 0;
        $totalDibekukan = 0;

        foreach ($anggarans as $anggaran) {
            $tanggalMulai = Carbon::parse($anggaran->tanggal_mulai)->startOfDay();
            $bulanBerjalan = (int) $tanggalMulai->diffInMonths($evalDate, false);
            $serapan = $this->anggaranService->hitungPersentaseSerapan($anggaran);

            if ($serapan >= 50.0) {
                continue;
            }

            if ($bulanBerjalan >= 6) {
                $anggaran->update([
                    'status_anggaran' => 'dibekukan',
                ]);

                $namaOrmawa = $anggaran->ormawa->nama_ormawa;
                $sisaFormatted = number_format((float) $anggaran->saldo_tersedia, 0, ',', '.');

                $this->notifikasiService->kirimKeOrmawa(
                    $anggaran->id_ormawa,
                    'Anggaran Dibekukan Otomatis (Evaluasi Bulan ke-6)',
                    sprintf(
                        'Serapan anggaran periode %s hanya mencapai %.2f%% (< 50%%) pada bulan ke-6. Sisa saldo Rp %s telah dibekukan dan tidak dapat diajukan lagi. Proposal yang sudah diajukan tetap diproses.',
                        $anggaran->periode,
                        $serapan,
                        $sisaFormatted
                    ),
                    'peringatan'
                );

                $this->notifikasiService->kirimKeRole(
                    'dpm',
                    'Anggaran '.$namaOrmawa.' Dibekukan (Siap Realokasi)',
                    sprintf(
                        'Evaluasi bulan ke-6: serapan %s hanya %.2f%% (< 50%%). Sisa saldo Rp %s telah dibekukan otomatis. Yang dapat di-plotting untuk realokasi Rp %s.',
                        $namaOrmawa,
                        $serapan,
                        $sisaFormatted,
                        number_format(max(0.0, (float) $anggaran->saldo_tersedia - $anggaran->danaTertahanProposal()), 0, ',', '.')
                    ),
                    'realokasi'
                );

                $this->notifikasiService->kirimKeRole(
                    'keuangan',
                    'Pembekuan Otomatis Anggaran '.$namaOrmawa,
                    sprintf(
                        'Sistem membekukan sisa saldo Rp %s milik %s (serapan %.2f%% pada bulan ke-6).',
                        $sisaFormatted,
                        $namaOrmawa,
                        $serapan
                    ),
                    'peringatan'
                );

                $totalDibekukan++;
                $this->warn("[DIBEKUKAN] {$namaOrmawa} (Periode {$anggaran->periode}) - Serapan {$serapan}%");
            } elseif ($bulanBerjalan >= 5) {
                $judulPeringatan = 'Peringatan Evaluasi Bulan ke-5 (Periode '.$anggaran->periode.')';

                // Cukup sekali per periode. Nama Ormawa ikut dicocokkan karena akun
                // bisa saja pindahan dari Ormawa lain yang sudah pernah diperingatkan.
                $sudahDikirim = Notifikasi::where('judul', $judulPeringatan)
                    ->where('pesan', 'like', '%Serapan anggaran '.$anggaran->ormawa->nama_ormawa.' saat ini%')
                    ->whereIn('id_user', $anggaran->ormawa->users()->pluck('id_user'))
                    ->exists();

                if (! $sudahDikirim) {
                    $this->notifikasiService->kirimKeOrmawa(
                        $anggaran->id_ormawa,
                        $judulPeringatan,
                        sprintf(
                            'Perhatian! Serapan anggaran %s saat ini baru mencapai %.2f%% (< 50%%). Segera lakukan pengajuan & realisasi kegiatan sebelum pembekuan otomatis pada bulan ke-6 (%s).',
                            $anggaran->ormawa->nama_ormawa,
                            $serapan,
                            $this->anggaranService->getBatasEvaluasi($anggaran)->format('d M Y')
                        ),
                        'peringatan'
                    );

                    $totalPeringatan++;
                    $this->info("[PERINGATAN] {$anggaran->ormawa->nama_ormawa} (Periode {$anggaran->periode}) - Serapan {$serapan}%");
                }
            }
        }

        $this->info("Evaluasi selesai ({$evalDate->toDateString()}): {$totalPeringatan} peringatan dikirim, {$totalDibekukan} anggaran dibekukan.");

        return self::SUCCESS;
    }
}
