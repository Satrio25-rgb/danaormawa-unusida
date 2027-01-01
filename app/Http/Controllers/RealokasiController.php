<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\Realokasi;
use App\Services\AnggaranService;
use App\Services\RealokasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RealokasiController extends Controller
{
    public function __construct(
        private readonly RealokasiService $realokasiService,
        private readonly AnggaranService $anggaranService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Realokasi::class);

        $statusFilter = $request->string('status')->toString();

        $anggaranBeku = Anggaran::with(['ormawa', 'kategori'])
            ->withRingkasanKeuangan()
            ->where('status_anggaran', 'dibekukan')
            ->orderByDesc('saldo_tersedia')
            ->get()
            ->map(function (Anggaran $anggaran): Anggaran {
                $anggaran->setAttribute('computed_terpakai', $this->anggaranService->hitungDanaTerpakai($anggaran));
                $anggaran->setAttribute('computed_serapan', $this->anggaranService->hitungPersentaseSerapan($anggaran));
                $anggaran->setAttribute('computed_realokasi_neto', $this->anggaranService->hitungRealokasiNeto($anggaran));
                $anggaran->setAttribute('computed_tertahan', $anggaran->danaTertahanProposal());

                return $anggaran;
            });

        $eligibleTargets = $this->realokasiService->getEligibleTargets()
            ->map(function (Anggaran $anggaran): Anggaran {
                $anggaran->setAttribute('computed_serapan', $this->anggaranService->hitungPersentaseSerapan($anggaran));

                return $anggaran;
            });

        $lockedTargets = Anggaran::with('ormawa')
            ->where('status_anggaran', 'aktif')
            ->get()
            ->filter(fn (Anggaran $a): bool => $a->ormawa?->isDilarangRealokasi() ?? false)
            ->values();

        $riwayatRealokasi = Realokasi::with([
            'anggaranAsal.ormawa',
            'anggaranTujuan.ormawa',
            'pembuat',
            'validator',
        ])
            ->when($statusFilter !== '', fn ($q) => $q->where('status_realokasi', $statusFilter))
            ->latest('created_at')
            ->get();

        $totalDanaBeku = (float) $anggaranBeku->sum('saldo_tersedia');
        $danaDiplotting = (float) Realokasi::whereIn('status_realokasi', ['draf', 'disetujui'])->sum('nominal_realokasi');
        $danaTertahan = (float) $anggaranBeku->sum('computed_tertahan');
        $sisaBelumDialokasi = max(0.0, $totalDanaBeku - $danaTertahan - $danaDiplotting);

        return view('realokasi.index', [
            'anggaranBeku' => $anggaranBeku,
            'eligibleTargets' => $eligibleTargets,
            'lockedTargets' => $lockedTargets,
            'riwayatRealokasi' => $riwayatRealokasi,
            'statusFilter' => $statusFilter,
            'totalDanaBeku' => $totalDanaBeku,
            'danaDiplotting' => $danaDiplotting,
            'sisaBelumDialokasi' => $sisaBelumDialokasi,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Realokasi::class);

        $validated = $request->validate([
            'id_anggaran_asal' => ['required', 'integer', 'exists:anggaran,id_anggaran'],
            'id_anggaran_tujuan' => ['required', 'integer', 'exists:anggaran,id_anggaran'],
            'nominal_realokasi' => ['required', 'numeric', 'min:1'],
            'alasan' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $this->realokasiService->buatDraf($request->user(), $validated);

        return redirect()->route('realokasi.index')
            ->with('success', 'Draf realokasi anggaran berhasil disimpan dan diajukan ke Biro Kemahasiswaan untuk validasi.');
    }

    public function update(Request $request, Realokasi $realokasi): RedirectResponse
    {
        Gate::authorize('update', $realokasi);

        $validated = $request->validate([
            'id_anggaran_asal' => ['required', 'integer', 'exists:anggaran,id_anggaran'],
            'id_anggaran_tujuan' => ['required', 'integer', 'exists:anggaran,id_anggaran'],
            'nominal_realokasi' => ['required', 'numeric', 'min:1'],
            'alasan' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $this->realokasiService->perbaikiDraf($realokasi, $request->user(), $validated);

        return redirect()->route('realokasi.index')
            ->with('success', 'Perbaikan draf realokasi berhasil dikirim ulang ke Biro Kemahasiswaan untuk validasi.');
    }

    public function validasi(Request $request, Realokasi $realokasi): RedirectResponse
    {
        Gate::authorize('validate', $realokasi);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:disetujui,revisi,ditolak'],
            'catatan_validator' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->realokasiService->validasiDraf(
            $realokasi,
            $request->user(),
            $validated['keputusan'],
            $validated['catatan_validator'] ?? null
        );

        $msg = match ($validated['keputusan']) {
            'disetujui' => 'Draf realokasi disetujui. DPM kini dapat mengeksekusi pemindahan saldo.',
            'ditolak' => 'Draf realokasi ditolak dan pemberitahuan telah dikirim ke DPM.',
            default => 'Draf realokasi dikembalikan ke DPM untuk revisi.',
        };

        return redirect()->route('realokasi.index')->with('success', $msg);
    }

    public function eksekusi(Request $request, Realokasi $realokasi): RedirectResponse
    {
        Gate::authorize('execute', $realokasi);

        $this->realokasiService->eksekusiRealokasi($realokasi, $request->user());

        return redirect()->route('realokasi.index')
            ->with('success', 'Pemindahan saldo realokasi berhasil dieksekusi secara atomik dan tembusan telah dikirim ke Biro Keuangan.');
    }
}
