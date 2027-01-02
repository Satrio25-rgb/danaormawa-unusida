<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\Proposal;
use App\Services\AnggaranService;
use App\Services\ProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalService $proposalService,
        private readonly AnggaranService $anggaranService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->string('status')->toString();
        $periode = Anggaran::periodeDipilih($request);

        $proposals = Proposal::with(['ormawa', 'anggaran.kategori', 'pencairan', 'lpj', 'jejakPersetujuan'])
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->when($statusFilter !== '', fn ($q) => $q->where('status_proposal', $statusFilter))
            ->when($periode !== '', fn ($q) => $q->whereRelation('anggaran', 'periode', $periode))
            ->latest('created_at')
            ->orderByDesc('id_proposal')
            ->paginate(15)
            ->withQueryString();

        $tertundaPeriodeLain = $periode === '' ? 0 : Proposal::query()
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->whereIn('status_proposal', [...Proposal::BISA_DIBATALKAN, 'dicairkan'])
            ->whereRelation('anggaran', 'periode', '!=', $periode)
            ->count();

        return view('proposal.index', [
            'proposals' => $proposals,
            'statusFilter' => $statusFilter,
            'periodes' => Anggaran::daftarPeriode(),
            'selectedPeriode' => $periode,
            'tertundaPeriodeLain' => $tertundaPeriodeLain,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Proposal::class);

        $user = $request->user();
        $anggaran = Anggaran::with(['ormawa', 'kategori'])
            ->where('id_ormawa', $user->id_ormawa)
            ->where('status_anggaran', '!=', 'selesai')
            ->orderByDesc('periode')
            ->first()
            ?? Anggaran::with(['ormawa', 'kategori'])
                ->where('id_ormawa', $user->id_ormawa)
                ->orderByDesc('periode')
                ->first();

        $danaTerpakai = $anggaran ? $this->anggaranService->hitungDanaTerpakai($anggaran) : 0.0;
        $persentaseSerapan = $anggaran ? $this->anggaranService->hitungPersentaseSerapan($anggaran) : 0.0;

        return view('proposal.create', [
            'anggaran' => $anggaran,
            'danaTerpakai' => $danaTerpakai,
            'persentaseSerapan' => $persentaseSerapan,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Proposal::class);

        $validated = $request->validate([
            'id_anggaran' => ['required', 'integer', 'exists:anggaran,id_anggaran'],
            'judul_kegiatan' => ['required', 'string', 'max:200'],
            'tanggal_kegiatan' => ['required', 'date'],
            'nominal_pengajuan' => ['required', 'numeric', 'min:1'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'file_proposal' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'file_proposal.required' => 'Dokumen proposal (PDF) wajib diunggah.',
            'file_proposal.mimes' => 'File proposal harus berformat PDF.',
            'file_proposal.max' => 'Ukuran file proposal maksimal 5 MB.',
        ]);

        $proposal = $this->proposalService->ajukanProposal(
            $request->user(),
            $validated,
            $request->file('file_proposal')
        );

        return redirect()->route('proposal.index', Anggaran::paramPeriode($proposal->anggaran?->periode))
            ->with('success', 'Proposal kegiatan berhasil diajukan dan diteruskan ke Biro Kemahasiswaan.');
    }

    public function cancel(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('cancel', $proposal);

        $validated = $request->validate(
            ['alasan' => ['required', 'string', 'max:500']],
            ['alasan.required' => 'Alasan pembatalan wajib diisi.', 'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.']
        );

        $this->proposalService->batalkanProposal($proposal, $request->user(), $validated['alasan']);

        return redirect()->route('proposal.index', Anggaran::paramPeriode($proposal->anggaran?->periode))
            ->with('success', 'Proposal dibatalkan. Saldo yang tertahan dapat diajukan kembali.');
    }

    public function edit(Proposal $proposal): View
    {
        Gate::authorize('update', $proposal);

        $anggaran = $proposal->anggaran()->with(['ormawa', 'kategori'])->firstOrFail();

        return view('proposal.edit', [
            'proposal' => $proposal,
            'anggaran' => $anggaran,
            'danaTerpakai' => $this->anggaranService->hitungDanaTerpakai($anggaran),
            'persentaseSerapan' => $this->anggaranService->hitungPersentaseSerapan($anggaran),
        ]);
    }

    public function update(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('update', $proposal);

        $validated = $request->validate([
            'judul_kegiatan' => ['required', 'string', 'max:200'],
            'tanggal_kegiatan' => ['required', 'date'],
            'nominal_pengajuan' => ['required', 'numeric', 'min:1'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'file_proposal' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $this->proposalService->perbaikiProposal(
            $proposal,
            $request->user(),
            $validated,
            $request->file('file_proposal')
        );

        return redirect()->route('proposal.index', Anggaran::paramPeriode($proposal->anggaran?->periode))
            ->with('success', 'Revisi proposal berhasil dikirim ulang untuk diverifikasi Biro Kemahasiswaan.');
    }
}
