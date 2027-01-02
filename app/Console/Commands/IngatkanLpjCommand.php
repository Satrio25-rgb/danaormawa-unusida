<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class IngatkanLpjCommand extends Command
{
    protected $signature = 'lpj:ingatkan {--date= : Tanggal referensi (YYYY-MM-DD)}';

    protected $description = 'Kirim pengingat LPJ menjelang tenggat dan pemberitahuan bila sudah terlambat.';

    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $hariIni = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))->startOfDay()
            : now()->startOfDay();

        $jumlah = ['pengingat' => 0, 'terlambat' => 0];

        Proposal::menungguLpj()->with('pencairan')->eachById(function (Proposal $proposal) use ($hariIni, &$jumlah): void {
            $tenggat = $proposal->tenggatLpj();
            $sisaHari = $proposal->sisaHariLpj($hariIni);

            if ($sisaHari === null || $sisaHari > config('anggaran.pengingat_lpj_hari')) {
                return;
            }

            $jenis = $sisaHari < 0 ? 'terlambat' : 'pengingat';

            DB::transaction(function () use ($proposal, $tenggat, $jenis, &$jumlah): void {
                $kolom = $jenis.'_lpj_pada';

                // Klaim dulu agar eksekusi ganda tidak mengirim dua kali.
                // toBase() supaya updated_at proposal tidak ikut berubah.
                $diklaim = Proposal::menungguLpj()
                    ->whereKey($proposal->id_proposal)
                    ->whereNull($kolom)
                    ->toBase()
                    ->update([$kolom => now()]);

                if ($diklaim === 0) {
                    return;
                }

                $this->notifikasiService->kirimKeOrmawa(
                    $proposal->id_ormawa,
                    $jenis === 'terlambat' ? 'LPJ Terlambat' : 'Tenggat LPJ Sudah Dekat',
                    sprintf(
                        $jenis === 'terlambat'
                            ? 'LPJ kegiatan "%s" sudah melewati tenggat %s. Segera unggah LPJ dan bukti nota.'
                            : 'LPJ kegiatan "%s" harus diunggah paling lambat %s.',
                        $proposal->judul_kegiatan,
                        $tenggat->translatedFormat('d M Y')
                    ),
                    'peringatan'
                );

                $jumlah[$jenis]++;
            });
        }, 100, 'id_proposal');

        $this->info("Pengingat LPJ selesai ({$hariIni->toDateString()}): {$jumlah['pengingat']} pengingat, {$jumlah['terlambat']} terlambat.");

        return self::SUCCESS;
    }
}
