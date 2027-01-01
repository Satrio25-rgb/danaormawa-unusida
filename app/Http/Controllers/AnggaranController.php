<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Models\KategoriAnggaran;
use App\Models\Ormawa;
use App\Services\AnggaranService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnggaranController extends Controller
{
    public function __construct(
        private readonly AnggaranService $anggaranService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $periodes = Anggaran::query()->select('periode')->distinct()->orderByDesc('periode')->pluck('periode');

        $defaultPeriode = Anggaran::query()
            ->where('status_anggaran', '!=', 'selesai')
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->value('periode') ?? ($periodes->first() ?? '');

        $selectedPeriode = $request->has('periode')
            ? $request->string('periode')->toString()
            : $defaultPeriode;

        $query = Anggaran::with(['ormawa', 'kategori'])
            ->withRingkasanKeuangan()
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->when($selectedPeriode !== '', fn ($q) => $q->where('periode', $selectedPeriode))
            ->orderByDesc('periode')
            ->orderBy('id_anggaran');

        $anggarans = $query->get()->map(function (Anggaran $anggaran): Anggaran {
            $anggaran->setAttribute('computed_terpakai', $this->anggaranService->hitungDanaTerpakai($anggaran));
            $anggaran->setAttribute('computed_serapan', $this->anggaranService->hitungPersentaseSerapan($anggaran));
            $anggaran->setAttribute('computed_realokasi_neto', $this->anggaranService->hitungRealokasiNeto($anggaran));
            $anggaran->setAttribute('computed_pagu_efektif', $this->anggaranService->hitungPaguEfektif($anggaran));
            $anggaran->setAttribute('sisa_hari', $this->anggaranService->hitungSisaHariEvaluasi($anggaran));

            return $anggaran;
        });

        $openPeriodes = Anggaran::query()
            ->where('status_anggaran', '!=', 'selesai')
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode');

        $isArsipPeriode = $selectedPeriode !== ''
            && $anggarans->isNotEmpty()
            && $anggarans->every(fn (Anggaran $a): bool => $a->isSelesai());

        $kategoris = KategoriAnggaran::orderBy('default_pagu')->get();
        $ormawas = Ormawa::orderBy('nama_ormawa')->get();

        return view('anggaran.index', [
            'anggarans' => $anggarans,
            'kategoris' => $kategoris,
            'ormawas' => $ormawas,
            'periodes' => $periodes,
            'openPeriodes' => $openPeriodes,
            'selectedPeriode' => $selectedPeriode,
            'isArsipPeriode' => $isArsipPeriode,
        ]);
    }

    public function generatePagu(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Anggaran::class);

        $validated = $request->validate([
            'periode' => ['required', 'string', 'max:20'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_akhir' => ['required', 'date', 'after:tanggal_mulai'],
        ], [
            'tanggal_akhir.after' => 'Tanggal akhir harus lebih lambat dari tanggal mulai.',
        ]);

        $susulan = Anggaran::where('periode', $validated['periode'])->exists();

        $created = $this->anggaranService->generatePaguAwal(
            $validated['periode'],
            Carbon::parse($validated['tanggal_mulai']),
            Carbon::parse($validated['tanggal_akhir'])
        );

        $pesan = $susulan
            ? 'Pagu susulan periode '.$validated['periode'].': '.$created->count().' Ormawa berhasil dibuatkan pagu.'
            : 'Periode baru '.$validated['periode'].' dibuka: '.$created->count().' pagu Ormawa berhasil dibuat.';

        return back()->with('success', $pesan);
    }

    public function closePeriode(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Anggaran::class);

        $validated = $request->validate([
            'periode' => ['required', 'string', 'exists:anggaran,periode'],
        ], [
            'periode.required' => 'Pilih periode yang akan ditutup.',
            'periode.exists' => 'Periode tidak ditemukan.',
        ]);

        $updated = $this->anggaranService->tutupPeriode($validated['periode']);

        if ($updated === 0) {
            return back()->with('warning', 'Periode '.$validated['periode'].' sudah berstatus selesai (Mode Arsip).');
        }

        return back()->with('success', 'Periode '.$validated['periode'].' berhasil ditutup ('.$updated.' anggaran dikunci ke Mode Arsip).');
    }

    public function storeOrmawa(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Anggaran::class);

        $validated = $request->validate([
            'nama_ormawa' => ['required', 'string', 'max:150', 'unique:ormawa,nama_ormawa'],
            'jenis_ormawa' => ['required', 'string', Rule::in(Ormawa::JENIS)],
        ], [
            'nama_ormawa.unique' => 'Nama Ormawa sudah terdaftar.',
        ]);

        Ormawa::create([
            'nama_ormawa' => $validated['nama_ormawa'],
            'jenis_ormawa' => $validated['jenis_ormawa'],
            'status_aktif' => true,
        ]);

        return back()->with('success', 'Ormawa baru berhasil ditambahkan.');
    }

    public function updateOrmawa(Request $request, Ormawa $ormawa): RedirectResponse
    {
        Gate::authorize('manage', Anggaran::class);

        $validated = $request->validate([
            'nama_ormawa' => [
                'required',
                'string',
                'max:150',
                Rule::unique('ormawa', 'nama_ormawa')->ignore($ormawa->id_ormawa, 'id_ormawa'),
            ],
            // Jenis lama di luar daftar baku tetap boleh dipertahankan.
            'jenis_ormawa' => ['required', 'string', Rule::in([...Ormawa::JENIS, $ormawa->jenis_ormawa])],
        ], [
            'nama_ormawa.unique' => 'Nama Ormawa sudah terdaftar.',
        ]);

        $sebelum = $ormawa->only(['nama_ormawa', 'jenis_ormawa']);
        $ormawa->update($validated);

        Log::info('admin.ormawa.updated', [
            'actor_id' => $request->user()->id_user,
            'id_ormawa' => $ormawa->id_ormawa,
            'sebelum' => $sebelum,
            'sesudah' => $ormawa->only(['nama_ormawa', 'jenis_ormawa']),
        ]);

        return back()->with('success', 'Data Ormawa berhasil diperbarui.');
    }

    public function ubahStatusOrmawa(Request $request, Ormawa $ormawa): RedirectResponse
    {
        Gate::authorize('manage', Anggaran::class);

        // Status tujuan dikirim eksplisit agar kirim ganda tidak membalikkan status.
        $aktif = (bool) $request->validate(['status_aktif' => ['required', 'boolean']])['status_aktif'];
        $ormawa->update(['status_aktif' => $aktif]);

        Log::info('admin.ormawa.status', [
            'actor_id' => $request->user()->id_user,
            'id_ormawa' => $ormawa->id_ormawa,
            'status_aktif' => $aktif,
        ]);

        return back()->with('success', $ormawa->nama_ormawa.($aktif ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }
}
