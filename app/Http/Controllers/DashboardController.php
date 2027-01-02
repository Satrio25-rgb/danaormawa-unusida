<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Notifikasi;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Services\AnggaranService;
use Carbon\Carbon;
use Illuminate\Http\Request;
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

            $proposalButuhLpj = $isArsipPeriode
                ? null
                : $proposals->first(
                    fn (Proposal $p): bool => $p->status_proposal === 'dicairkan'
                        && (! $p->lpj || $p->lpj->status_lpj === 'revisi')
                        && $p->lpjSudahBisaDiunggah()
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
                'proposalButuhLpj' => $proposalButuhLpj,
            ]);
        }

        // Dashboard Eksekutif untuk DPM, Biro Kemahasiswaan, dan Biro Keuangan
        $anggarans = Anggaran::with(['ormawa', 'kategori'])
            ->withRingkasanKeuangan()
            ->where('periode', $selectedPeriode)
            ->get();

        if ($anggarans->isEmpty()) {
            $anggarans = Anggaran::with(['ormawa', 'kategori'])
                ->latest('id_anggaran')
                ->get();
        }

        $anggarans->each(fn (Anggaran $anggaran) => $anggaran->setAttribute(
            'computed_terpakai',
            $this->anggaranService->hitungDanaTerpakai($anggaran)
        ));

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
            'minSisaHari' => $minSisaHari,
            'batasEvaluasiTerdekat' => $batasEvaluasiTerdekat,
        ]);
    }
}
