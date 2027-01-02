<?php

namespace App\Http\Controllers;

use App\Models\Lpj;
use App\Models\Proposal;
use App\Services\LpjService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LpjController extends Controller
{
    public function __construct(
        private readonly LpjService $lpjService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $proposalsSiapLpj = Proposal::with(['ormawa', 'anggaran', 'pencairan', 'lpj.buktiNotas'])
            ->whereIn('status_proposal', ['dicairkan', 'selesai'])
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->latest('created_at')
            ->orderByDesc('id_proposal')
            ->paginate(10);

        return view('lpj.index', [
            'proposals' => $proposalsSiapLpj,
        ]);
    }

    public function catatSetoran(Request $request, Lpj $lpj): RedirectResponse
    {
        Gate::authorize('recordRefund', $lpj);

        $this->lpjService->catatSetoranSisa($lpj, $request->user());

        return back()->with('success', 'Setoran sisa dana berhasil dicatat.');
    }

    public function create(Proposal $proposal): View
    {
        Gate::authorize('createForProposal', [Lpj::class, $proposal]);

        $proposal->load(['ormawa', 'pencairan', 'lpj.buktiNotas']);

        return view('lpj.create', [
            'proposal' => $proposal,
        ]);
    }

    public function store(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('createForProposal', [Lpj::class, $proposal]);

        $validated = $request->validate([
            'total_realisasi' => ['required', 'numeric', 'min:1'],
            'file_lpj' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'bukti_nota' => ['nullable', 'array'],
            'bukti_nota.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'keterangan_nota' => ['nullable', 'array'],
            'keterangan_nota.*' => ['nullable', 'string', 'max:255'],
            'nominal_nota' => ['nullable', 'array'],
            'nominal_nota.*' => ['nullable', 'numeric', 'min:0'],
            'hapus_nota' => ['nullable', 'array'],
            'hapus_nota.*' => ['integer'],
        ], [
            'file_lpj.required' => 'Dokumen LPJ (PDF) wajib diunggah.',
            'file_lpj.mimes' => 'File LPJ harus berformat PDF.',
            'bukti_nota.*.mimes' => 'File bukti nota harus berformat PDF, JPG, JPEG, atau PNG.',
        ]);

        $this->lpjService->uploadLpj(
            $proposal,
            $request->user(),
            $validated,
            $request->file('file_lpj'),
            $request->file('bukti_nota', []),
            $request->input('keterangan_nota', []),
            $request->input('nominal_nota', []),
            $request->input('hapus_nota', [])
        );

        return redirect()->route('lpj.index')
            ->with('success', 'Dokumen LPJ dan bukti nota berhasil diunggah untuk diverifikasi.');
    }
}
