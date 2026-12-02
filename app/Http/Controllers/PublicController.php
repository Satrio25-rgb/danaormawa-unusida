<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Services\AnggaranService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService
    ) {}

    public function index(Request $request): View
    {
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
        $search = trim($request->string('q')->toString());

        $anggarans = Anggaran::with([
            'ormawa',
            'kategori',
            'proposals' => function ($query): void {
                $query->whereIn('status_proposal', ['dicairkan', 'selesai'])
                    ->with(['pencairan', 'lpj'])
                    ->orderByDesc('tanggal_kegiatan');
            },
        ])
            ->withRingkasanKeuangan()
            ->where('periode', $selectedPeriode)
            ->get()
            ->map(function (Anggaran $anggaran): Anggaran {
                $pagu = (float) $anggaran->pagu_anggaran;
                $terpakai = $this->anggaranService->hitungDanaTerpakai($anggaran);
                $realokasiNeto = $this->anggaranService->hitungRealokasiNeto($anggaran);
                $paguEfektif = $this->anggaranService->hitungPaguEfektif($anggaran);
                $serapan = $pagu > 0 ? round(($terpakai / $pagu) * 100, 1) : 0.0;

                if ($anggaran->status_anggaran === 'dibekukan') {
                    $statusKey = 'dibekukan';
                    $statusLabel = 'Dana Dibekukan';
                } elseif ($serapan >= 50) {
                    $statusKey = 'aman';
                    $statusLabel = 'Aman (>=50%)';
                } else {
                    $statusKey = 'percepatan';
                    $statusLabel = 'Perlu Percepatan (<50%)';
                }

                $jenis = $anggaran->ormawa->jenis_ormawa ?? '';
                $filterGroup = match (true) {
                    in_array($jenis, ['BEM Univ', 'BEM Universitas', 'BEM Fakultas'], true) => 'BEM',
                    $jenis === 'DPM' => 'DPM',
                    $jenis === 'UKM' => 'UKM',
                    default => 'HIMA',
                };

                $kegiatanTercatat = $anggaran->proposals
                    ->filter(fn ($proposal): bool => $proposal->pencairan !== null && $proposal->pencairan->status_pencairan === 'berhasil')
                    ->values();

                $anggaran->setAttribute('computed_terpakai', $terpakai);
                $anggaran->setAttribute('computed_realokasi_neto', $realokasiNeto);
                $anggaran->setAttribute('computed_pagu_efektif', $paguEfektif);
                $anggaran->setAttribute('computed_serapan', $serapan);
                $anggaran->setAttribute('status_key', $statusKey);
                $anggaran->setAttribute('status_label', $statusLabel);
                $anggaran->setAttribute('filter_group', $filterGroup);
                $anggaran->setAttribute('kegiatan_tercatat', $kegiatanTercatat);
                $anggaran->setAttribute('sisa_hari_evaluasi', $this->anggaranService->hitungSisaHariEvaluasi($anggaran));

                return $anggaran;
            })
            ->sort(function (Anggaran $a, Anggaran $b): int {
                $serapanCompare = ((float) $b->computed_serapan) <=> ((float) $a->computed_serapan);

                if ($serapanCompare !== 0) {
                    return $serapanCompare;
                }

                return strcmp((string) ($a->ormawa->nama_ormawa ?? ''), (string) ($b->ormawa->nama_ormawa ?? ''));
            })
            ->values();

        $totalOrmawa = $anggarans->count();
        $totalPagu = (float) $anggarans->sum('pagu_anggaran');
        $totalTerpakai = (float) $anggarans->sum('computed_terpakai');
        $totalSaldo = (float) $anggarans->sum('saldo_tersedia');
        $persentaseSerapanTotal = $totalPagu > 0 ? round(($totalTerpakai / $totalPagu) * 100, 1) : 0.0;

        $jumlahKegiatanValid = $anggarans->sum(function (Anggaran $anggaran): int {
            return $anggaran->kegiatan_tercatat
                ->filter(fn ($proposal): bool => $proposal->lpj !== null && $proposal->lpj->status_lpj === 'valid')
                ->count();
        });

        $minSisaHari = $anggarans
            ->where('status_anggaran', 'aktif')
            ->pluck('sisa_hari_evaluasi')
            ->min() ?? 0;

        $categoryCounts = [
            'all' => $totalOrmawa,
            'BEM' => $anggarans->where('filter_group', 'BEM')->count(),
            'DPM' => $anggarans->where('filter_group', 'DPM')->count(),
            'HIMA' => $anggarans->where('filter_group', 'HIMA')->count(),
            'UKM' => $anggarans->where('filter_group', 'UKM')->count(),
        ];

        $buildSummary = static function ($collection, string $label): array {
            $pagu = (float) $collection->sum('pagu_anggaran');
            $terpakai = (float) $collection->sum('computed_terpakai');
            $sisa = (float) $collection->sum('saldo_tersedia');
            $persentase = $pagu > 0 ? round(($terpakai / $pagu) * 100, 1) : 0.0;

            return [
                'label' => $label,
                'count' => $collection->count(),
                'pagu' => $pagu,
                'terpakai' => $terpakai,
                'sisa' => $sisa,
                'persentase' => $persentase,
            ];
        };

        $categorySummaries = [
            'all' => $buildSummary($anggarans, 'Semua Ormawa'),
            'BEM' => $buildSummary($anggarans->where('filter_group', 'BEM'), 'Kategori BEM'),
            'DPM' => $buildSummary($anggarans->where('filter_group', 'DPM'), 'Kategori DPM'),
            'HIMA' => $buildSummary($anggarans->where('filter_group', 'HIMA'), 'Kategori HIMA'),
            'UKM' => $buildSummary($anggarans->where('filter_group', 'UKM'), 'Kategori UKM'),
        ];

        $statusCounts = [
            'aman' => $anggarans->where('status_key', 'aman')->count(),
            'percepatan' => $anggarans->where('status_key', 'percepatan')->count(),
            'dibekukan' => $anggarans->where('status_key', 'dibekukan')->count(),
        ];

        $isArsipPeriode = $anggarans->isNotEmpty() && $anggarans->every(fn (Anggaran $a): bool => $a->isSelesai());

        return view('public.transparansi', [
            'periodes' => $periodes,
            'selectedPeriode' => $selectedPeriode,
            'isArsipPeriode' => $isArsipPeriode,
            'search' => $search,
            'anggarans' => $anggarans,
            'totalOrmawa' => $totalOrmawa,
            'totalPagu' => $totalPagu,
            'totalTerpakai' => $totalTerpakai,
            'totalSaldo' => $totalSaldo,
            'persentaseSerapanTotal' => $persentaseSerapanTotal,
            'jumlahKegiatanValid' => $jumlahKegiatanValid,
            'minSisaHari' => $minSisaHari,
            'categoryCounts' => $categoryCounts,
            'categorySummaries' => $categorySummaries,
            'statusCounts' => $statusCounts,
        ]);
    }
}
