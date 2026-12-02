<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Notifikasi;
use App\Models\Ormawa;
use App\Models\Pencairan;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Services\AnggaranService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $notifikasis = Notifikasi::where('id_user', $user->id_user)
            ->latest('created_at')
            ->take(6)
            ->get();

        $periodes = Anggaran::query()
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode');

        $defaultPeriode = Anggaran::query()
            ->where('status_anggaran', '!=', 'selesai')
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->value('periode') ?? ($periodes->first() ?? '2026/2027');

        $selectedPeriode = $request->string('periode')->toString() ?: $defaultPeriode;

        $ormawaAktif = Ormawa::where('status_aktif', true)
            ->orderBy('nama_ormawa')
            ->get();

        $allAnggaransPeriode = Anggaran::with(['ormawa', 'kategori'])
            ->withRingkasanKeuangan()
            ->where('periode', $selectedPeriode)
            ->get()
            ->map(function (Anggaran $anggaran): Anggaran {
                $anggaran->setAttribute('computed_terpakai', $this->anggaranService->hitungDanaTerpakai($anggaran));
                $anggaran->setAttribute('computed_serapan', $this->anggaranService->hitungPersentaseSerapan($anggaran));
                $anggaran->setAttribute('computed_realokasi_neto', $this->anggaranService->hitungRealokasiNeto($anggaran));

                return $anggaran;
            });

        $totalRealisasiKampus = (float) $allAnggaransPeriode->sum('computed_terpakai');
        $totalPaguKampus = (float) $allAnggaransPeriode->sum('pagu_anggaran');

        $chartKategori = $allAnggaransPeriode
            ->groupBy(fn (Anggaran $a): string => $a->kategori->nama_kategori ?? 'Lainnya')
            ->map(function (Collection $group, string $namaKategori): array {
                $pagu = (float) $group->sum('pagu_anggaran');
                $realisasi = (float) $group->sum('computed_terpakai');

                return [
                    'label' => $namaKategori,
                    'pagu' => $pagu,
                    'realisasi' => $realisasi,
                    'persentase' => $pagu > 0 ? round(($realisasi / $pagu) * 100, 1) : 0.0,
                ];
            })
            ->values();

        $pencairanKampus = Pencairan::query()
            ->where('status_pencairan', 'berhasil')
            ->whereHas('proposal.anggaran', fn ($q) => $q->where('periode', $selectedPeriode))
            ->orderBy('tanggal_cair')
            ->get();

        $anchorDate = $allAnggaransPeriode->min('tanggal_mulai')
            ? Carbon::parse($allAnggaransPeriode->min('tanggal_mulai'))->startOfMonth()
            : now()->startOfYear();

        $chartBulanan = $this->buildMonthlySeries($pencairanKampus, $anchorDate, $totalPaguKampus);
        $sparklineData = $this->buildSparklineSeries($pencairanKampus, $anchorDate, $totalRealisasiKampus);

        if ($user->role === 'ormawa') {
            $anggaran = Anggaran::with(['ormawa', 'kategori'])
                ->withRingkasanKeuangan()
                ->where('id_ormawa', $user->id_ormawa)
                ->where('periode', $selectedPeriode)
                ->first();

            if (! $anggaran) {
                $anggaran = Anggaran::with(['ormawa', 'kategori'])
                    ->withRingkasanKeuangan()
                    ->where('id_ormawa', $user->id_ormawa)
                    ->latest('id_anggaran')
                    ->first();
            }

            $isArsipPeriode = $anggaran?->isSelesai() ?? false;
            $danaTerpakai = $anggaran ? $this->anggaranService->hitungDanaTerpakai($anggaran) : 0.0;
            $persentaseSerapan = $anggaran ? $this->anggaranService->hitungPersentaseSerapan($anggaran) : 0.0;
            $realokasiNeto = $anggaran ? $this->anggaranService->hitungRealokasiNeto($anggaran) : 0.0;
            $sisaHariEvaluasi = $anggaran ? $this->anggaranService->hitungSisaHariEvaluasi($anggaran) : 0;
            $batasEvaluasi = $anggaran ? $this->anggaranService->getBatasEvaluasi($anggaran) : null;

            $proposals = Proposal::with(['pencairan', 'lpj', 'anggaran.kategori'])
                ->where('id_ormawa', $user->id_ormawa)
                ->when($anggaran, fn ($q) => $q->where('id_anggaran', $anggaran->id_anggaran))
                ->latest('created_at')
                ->get();

            $pencairanOrmawa = $proposals
                ->pluck('pencairan')
                ->filter(fn ($p): bool => $p !== null && $p->status_pencairan === 'berhasil');

            $ormawaAnchor = $anggaran?->tanggal_mulai
                ? Carbon::parse($anggaran->tanggal_mulai)->startOfMonth()
                : $anchorDate;

            $chartBulananOrmawa = $this->buildMonthlySeries(
                $pencairanOrmawa,
                $ormawaAnchor,
                (float) ($anggaran?->pagu_anggaran ?? 0)
            );

            $proposalButuhLpj = $isArsipPeriode
                ? null
                : $proposals->first(
                    fn (Proposal $p): bool => $p->status_proposal === 'dicairkan'
                        && (! $p->lpj || $p->lpj->status_lpj === 'revisi')
                );

            return view('dashboard.ormawa', [
                'user' => $user,
                'anggaran' => $anggaran,
                'isArsipPeriode' => $isArsipPeriode,
                'danaTerpakai' => $danaTerpakai,
                'persentaseSerapan' => $persentaseSerapan,
                'realokasiNeto' => $realokasiNeto,
                'sisaHariEvaluasi' => $sisaHariEvaluasi,
                'batasEvaluasi' => $batasEvaluasi,
                'proposals' => $proposals,
                'notifikasis' => $notifikasis,
                'periodes' => $periodes,
                'selectedPeriode' => $anggaran?->periode ?? $selectedPeriode,
                'ormawaAktif' => $ormawaAktif,
                'totalRealisasiKampus' => $totalRealisasiKampus,
                'chartBulanan' => $chartBulananOrmawa,
                'chartKategori' => $chartKategori,
                'sparklineData' => $sparklineData,
                'proposalButuhLpj' => $proposalButuhLpj,
            ]);
        }

        // Dashboard Eksekutif untuk DPM, Biro Kemahasiswaan, dan Biro Keuangan
        $anggarans = $allAnggaransPeriode->isNotEmpty()
            ? $allAnggaransPeriode
            : Anggaran::with(['ormawa', 'kategori'])
                ->latest('id_anggaran')
                ->get()
                ->map(function (Anggaran $anggaran): Anggaran {
                    $anggaran->setAttribute('computed_terpakai', $this->anggaranService->hitungDanaTerpakai($anggaran));
                    $anggaran->setAttribute('computed_serapan', $this->anggaranService->hitungPersentaseSerapan($anggaran));

                    return $anggaran;
                });

        $isArsipPeriode = $anggarans->isNotEmpty() && $anggarans->every(fn (Anggaran $a): bool => $a->isSelesai());
        $anggaranIds = $anggarans->pluck('id_anggaran');

        $stats = [
            'total_pagu' => (float) $anggarans->sum('pagu_anggaran'),
            'total_terpakai' => (float) $anggarans->sum('computed_terpakai'),
            'total_saldo' => (float) $anggarans->sum('saldo_tersedia'),
            'total_dana_beku' => (float) $anggarans->where('status_anggaran', 'dibekukan')->sum('saldo_tersedia'),
            'total_saldo_aktif' => (float) $anggarans->where('status_anggaran', '!=', 'dibekukan')->sum('saldo_tersedia'),
            'count_proposal_masuk' => Proposal::whereIn('id_anggaran', $anggaranIds)->where('status_proposal', 'diajukan')->count(),
            'count_siap_cair' => Proposal::whereIn('id_anggaran', $anggaranIds)->where('status_proposal', 'disetujui')->count(),
            'count_lpj_review' => Lpj::whereHas('proposal', fn ($q) => $q->whereIn('id_anggaran', $anggaranIds))->where('status_lpj', 'diajukan')->count(),
            'count_realokasi_pending' => Realokasi::whereIn('id_anggaran_asal', $anggaranIds)->whereIn('status_realokasi', ['draf', 'disetujui'])->count(),
        ];

        $recentProposals = Proposal::with(['ormawa', 'lpj', 'anggaran.kategori'])
            ->whereIn('id_anggaran', $anggaranIds)
            ->latest('created_at')
            ->take(8)
            ->get();

        $anggaranAktifList = $anggarans->where('status_anggaran', 'aktif');

        $minSisaHari = $anggaranAktifList
            ->map(fn (Anggaran $a): int => $this->anggaranService->hitungSisaHariEvaluasi($a))
            ->min() ?? 0;

        $batasEvaluasiTerdekat = $anggaranAktifList
            ->map(fn (Anggaran $a): Carbon => $this->anggaranService->getBatasEvaluasi($a))
            ->sort()
            ->first();

        return view('dashboard.admin', [
            'user' => $user,
            'anggarans' => $anggarans,
            'isArsipPeriode' => $isArsipPeriode,
            'stats' => $stats,
            'recentProposals' => $recentProposals,
            'notifikasis' => $notifikasis,
            'periodes' => $periodes,
            'selectedPeriode' => $selectedPeriode,
            'ormawaAktif' => $ormawaAktif,
            'chartBulanan' => $chartBulanan,
            'chartKategori' => $chartKategori,
            'sparklineData' => $sparklineData,
            'minSisaHari' => $minSisaHari,
            'batasEvaluasiTerdekat' => $batasEvaluasiTerdekat,
        ]);
    }

    /**
     * @param  Collection<int, Pencairan>  $pencairans
     * @return list<array{label: string, realisasi: float, persentase: float}>
     */
    private function buildMonthlySeries(Collection $pencairans, Carbon $anchorDate, float $paguBasis): array
    {
        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $anchorDate->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $buckets[$key] = [
                'label' => $month->translatedFormat('M'),
                'realisasi' => 0.0,
            ];
        }

        foreach ($pencairans as $pencairan) {
            if (! $pencairan->tanggal_cair) {
                continue;
            }
            $key = Carbon::parse($pencairan->tanggal_cair)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['realisasi'] += (float) $pencairan->nominal_cair;
            } else {
                $monthLabel = Carbon::parse($pencairan->tanggal_cair)->translatedFormat('M');
                $firstKey = array_key_first($buckets);
                if ($firstKey !== null) {
                    $buckets[$key] = [
                        'label' => $monthLabel,
                        'realisasi' => (float) $pencairan->nominal_cair,
                    ];
                }
            }
        }

        $buckets = array_slice($buckets, -6, 6, true);
        $totalSeries = array_sum(array_column($buckets, 'realisasi'));
        $denominator = $paguBasis > 0 ? $paguBasis : max(1.0, $totalSeries);

        return array_values(array_map(function (array $row) use ($denominator): array {
            return [
                'label' => $row['label'],
                'realisasi' => round($row['realisasi'], 2),
                'persentase' => round(($row['realisasi'] / $denominator) * 100, 1),
            ];
        }, $buckets));
    }

    /**
     * @param  Collection<int, Pencairan>  $pencairans
     * @return list<array{label: string, value: float}>
     */
    private function buildSparklineSeries(Collection $pencairans, Carbon $anchorDate, float $totalRealisasi): array
    {
        $points = [];
        $running = 0.0;

        for ($i = 0; $i < 6; $i++) {
            $month = $anchorDate->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $monthSum = (float) $pencairans
                ->filter(fn (Pencairan $p): bool => $p->tanggal_cair && Carbon::parse($p->tanggal_cair)->format('Y-m') === $key)
                ->sum('nominal_cair');

            $running += $monthSum;
            $points[] = [
                'label' => $month->translatedFormat('M Y'),
                'value' => round($running, 2),
            ];
        }

        if ($running <= 0 && $totalRealisasi > 0) {
            $multipliers = [0.15, 0.32, 0.48, 0.66, 0.84, 1.0];
            foreach ($points as $idx => $pt) {
                $points[$idx]['value'] = round($totalRealisasi * $multipliers[$idx], 2);
            }
        }

        return $points;
    }
}
