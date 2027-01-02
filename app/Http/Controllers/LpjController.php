<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\Lpj;
use App\Models\Proposal;
use App\Services\LpjService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $periode = Anggaran::periodeDipilih($request);
        $hanyaTerlambat = $request->boolean('terlambat');

        $proposalsSiapLpj = Proposal::with(['ormawa', 'anggaran', 'pencairan', 'lpj.buktiNotas'])
            ->whereIn('status_proposal', ['dicairkan', 'selesai'])
            ->when($hanyaTerlambat, fn ($q) => $q->lpjTerlambat())
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->when($periode !== '', fn ($q) => $q->whereRelation('anggaran', 'periode', $periode))
            ->latest('created_at')
            ->orderByDesc('id_proposal')
            ->paginate(10)
            ->withQueryString();

        // LPJ dan setoran sisa dana masih bisa diselesaikan setelah periode ditutup.
        $tertundaPeriodeLain = $periode === '' ? 0 : Proposal::query()
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->whereRelation('anggaran', 'periode', '!=', $periode)
            ->where(fn ($q) => $q
                ->where('status_proposal', 'dicairkan')
                ->orWhereHas('lpj', fn ($lpj) => $lpj
                    ->where('status_lpj', 'valid')
                    ->whereNull('sisa_disetor_pada')
                    ->whereExists(DB::table('pencairan')
                        ->whereColumn('pencairan.id_proposal', 'lpj.id_proposal')
                        ->whereColumn('pencairan.nominal_cair', '>', 'lpj.total_realisasi'))))
            ->count();

        // Dihitung lintas periode: keterlambatan tidak hilang saat periode berganti.
        $jumlahTerlambat = Proposal::lpjTerlambat()
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->count();

        return view('lpj.index', [
            'hanyaTerlambat' => $hanyaTerlambat,
            'jumlahTerlambat' => $jumlahTerlambat,
            'proposals' => $proposalsSiapLpj,
            'periodes' => Anggaran::daftarPeriode(),
            'selectedPeriode' => $periode,
            'tertundaPeriodeLain' => $tertundaPeriodeLain,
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
            'file_lpj' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'bukti_nota' => ['nullable', 'array'],
            'bukti_nota.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'keterangan_nota' => ['nullable', 'array'],
            'keterangan_nota.*' => ['nullable', 'string', 'max:255'],
            'nominal_nota' => ['nullable', 'array'],
            'nominal_nota.*' => ['nullable', 'numeric', 'gt:0'],
            'nominal_lama' => ['nullable', 'array'],
            'nominal_lama.*' => ['nullable', 'numeric', 'gt:0'],
            'hapus_nota' => ['nullable', 'array'],
            'hapus_nota.*' => ['integer'],
        ], [
            'file_lpj.required' => 'Dokumen LPJ (PDF) wajib diunggah.',
            'file_lpj.mimes' => 'File LPJ harus berformat PDF.',
            'nominal_nota.*.gt' => 'Nominal nota harus lebih dari Rp 0.',
            'nominal_lama.*.gt' => 'Nominal nota harus lebih dari Rp 0.',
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
            $request->input('hapus_nota', []),
            $request->input('nominal_lama', [])
        );

        return redirect()->route('lpj.index', Anggaran::paramPeriode($proposal->anggaran?->periode))
            ->with('success', 'Dokumen LPJ dan bukti nota berhasil diunggah untuk diverifikasi.');
    }
}
