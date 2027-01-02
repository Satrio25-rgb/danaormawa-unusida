<?php

namespace App\Http\Controllers;

use App\Models\Lpj;
use App\Models\Proposal;
use App\Services\AnggaranService;
use App\Services\LpjService;
use App\Services\PencairanService;
use App\Services\ProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    public function __construct(
        private readonly ProposalService $proposalService,
        private readonly PencairanService $pencairanService,
        private readonly LpjService $lpjService,
        private readonly AnggaranService $anggaranService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $defaultTab = $user->role === 'keuangan' ? 'pencairan' : 'proposal';
        $tab = $request->string('tab')->toString() ?: $defaultTab;
        $search = trim($request->string('q')->toString());
        $selectedId = $request->integer('selected') ?: null;

        $counts = [
            'proposal' => Proposal::whereIn('status_proposal', ['diajukan', 'revisi'])->count(),
            'pencairan' => Proposal::where('status_proposal', 'disetujui')->count(),
            'lpj' => Lpj::whereIn('status_lpj', ['diajukan', 'revisi'])->count(),
            'arsip' => Proposal::whereIn('status_proposal', ['dicairkan', 'selesai', 'ditolak', 'dibatalkan'])->count(),
        ];

        $proposals = null;
        $lpjs = null;
        $selectedProposal = null;
        $selectedLpj = null;

        if ($tab === 'lpj') {
            $query = Lpj::with(['proposal.ormawa', 'proposal.anggaran.kategori', 'proposal.pencairan', 'proposal.jejakPersetujuan', 'buktiNotas', 'pengunggah'])
                ->whereIn('status_lpj', ['diajukan', 'revisi'])
                ->when($search !== '', function ($q) use ($search): void {
                    $q->whereHas('proposal', function ($p) use ($search): void {
                        $p->where('judul_kegiatan', 'like', "%{$search}%")
                            ->orWhereHas('ormawa', fn ($o) => $o->where('nama_ormawa', 'like', "%{$search}%"));
                    });
                })
                ->latest('tanggal_upload')
                ->orderByDesc('id_lpj');

            $lpjs = (clone $query)->paginate(10)->appends($this->parameterHalaman($tab, $search));
            $selectedLpj = $selectedId ? $query->find($selectedId) : $lpjs->first();
        } else {
            $statusList = match ($tab) {
                'pencairan' => ['disetujui'],
                'arsip' => ['dicairkan', 'selesai', 'ditolak', 'dibatalkan'],
                default => ['diajukan', 'revisi'],
            };

            $query = Proposal::with(['ormawa', 'anggaran.kategori', 'pengaju', 'pencairan.verifikator', 'lpj.buktiNotas', 'jejakPersetujuan', 'pembatalanPencairan'])
                ->whereIn('status_proposal', $statusList)
                ->when($search !== '', function ($q) use ($search): void {
                    // Dikelompokkan agar "atau nama Ormawa" tidak menembus filter status tab.
                    $q->where(function ($w) use ($search): void {
                        $w->where('judul_kegiatan', 'like', "%{$search}%")
                            ->orWhereHas('ormawa', fn ($o) => $o->where('nama_ormawa', 'like', "%{$search}%"));
                    });
                })
                ->latest('created_at')
                ->orderByDesc('id_proposal');

            $proposals = (clone $query)->paginate(10)->appends($this->parameterHalaman($tab, $search));
            $selectedProposal = $selectedId ? $query->find($selectedId) : $proposals->first();
        }

        $selectedSerapan = 0.0;
        if ($selectedProposal?->anggaran) {
            $selectedSerapan = $this->anggaranService->hitungPersentaseSerapan($selectedProposal->anggaran);
        } elseif ($selectedLpj?->proposal?->anggaran) {
            $selectedSerapan = $this->anggaranService->hitungPersentaseSerapan($selectedLpj->proposal->anggaran);
        }

        return view('verifikasi.index', [
            'tab' => $tab,
            'search' => $search,
            'counts' => $counts,
            'proposals' => $proposals,
            'lpjs' => $lpjs,
            'selectedProposal' => $selectedProposal,
            'selectedLpj' => $selectedLpj,
            'selectedSerapan' => $selectedSerapan,
        ]);
    }

    /**
     * Parameter yang dibawa tautan halaman; "selected" sengaja tidak ikut.
     *
     * @return array<string, string|null>
     */
    private function parameterHalaman(string $tab, string $search): array
    {
        return ['tab' => $tab, 'q' => $search !== '' ? $search : null];
    }

    public function prosesProposal(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('verify', $proposal);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:disetujui,revisi,ditolak'],
            'catatan_revisi' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->proposalService->verifikasiProposal(
            $proposal,
            $request->user(),
            $validated['keputusan'],
            $validated['catatan_revisi'] ?? null
        );

        return redirect()->route('verifikasi.index', ['tab' => 'proposal'])
            ->with('success', 'Status proposal berhasil diperbarui menjadi '.strtoupper($validated['keputusan']).'.');
    }

    public function prosesPencairan(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('disburse', $proposal);

        $validated = $request->validate([
            'nominal_cair' => ['required', 'numeric', 'min:1'],
            'tanggal_cair' => ['required', 'date'],
            'metode_pencairan' => ['required', 'string', 'max:50'],
        ]);

        $this->pencairanService->prosesPencairan($proposal, $request->user(), $validated);

        return redirect()->route('verifikasi.index', ['tab' => 'pencairan'])
            ->with('success', 'Pencairan dana berhasil dicatat dan saldo Ormawa telah dikurangi secara atomik.');
    }

    public function batalkanPencairan(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('cancelDisbursement', $proposal);

        $validated = $request->validate([
            'id_pencairan' => ['required', 'integer'],
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        $this->pencairanService->batalkanPencairan(
            $proposal,
            $request->user(),
            (int) $validated['id_pencairan'],
            $validated['alasan']
        );

        return redirect()->route('verifikasi.index', ['tab' => 'pencairan', 'selected' => $proposal->id_proposal])
            ->with('success', 'Pencairan dibatalkan dan saldo dikembalikan. Catat ulang pencairan dengan data yang benar.');
    }

    public function prosesLpj(Request $request, Lpj $lpj): RedirectResponse
    {
        Gate::authorize('verify', $lpj);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:valid,revisi'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->lpjService->verifikasiLpj(
            $lpj,
            $request->user(),
            $validated['keputusan'],
            $validated['catatan_verifikasi'] ?? null
        );

        $msg = $validated['keputusan'] === 'valid'
            ? 'LPJ dinyatakan VALID, status kegiatan selesai dan otomatis dipublikasikan ke Laman Transparansi Publik.'
            : 'LPJ dikembalikan ke Ormawa untuk revisi beserta catatan verifikasi.';

        return redirect()->route('verifikasi.index', ['tab' => 'lpj'])
            ->with('success', $msg);
    }
}
