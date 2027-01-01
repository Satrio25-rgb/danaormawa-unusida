<?php

namespace App\Http\Controllers;

use App\Models\BuktiNota;
use App\Models\Lpj;
use App\Models\Proposal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    /**
     * Unduh / pratinjau dokumen proposal dari private disk dengan otorisasi ketat.
     */
    public function proposal(Proposal $proposal): StreamedResponse
    {
        Gate::authorize('view', $proposal);

        if (! $proposal->file_proposal || ! Storage::disk('local')->exists($proposal->file_proposal)) {
            abort(404, 'Dokumen proposal tidak ditemukan.');
        }

        return Storage::disk('local')->response($proposal->file_proposal);
    }

    /**
     * Unduh / pratinjau dokumen LPJ dari private disk dengan otorisasi ketat.
     */
    public function lpjPrivate(Lpj $lpj): StreamedResponse
    {
        $lpj->loadMissing('proposal');
        Gate::authorize('view', $lpj);

        if ($lpj->file_lpj && Storage::disk('local')->exists($lpj->file_lpj)) {
            return Storage::disk('local')->response($lpj->file_lpj);
        }

        abort(404, 'Dokumen LPJ tidak ditemukan.');
    }

    /**
     * Unduh / pratinjau bukti nota internal dari private disk (pemilik Ormawa, DPM, Kemahasiswaan, Keuangan).
     */
    public function buktiNota(BuktiNota $buktiNota): StreamedResponse
    {
        $lpj = $buktiNota->lpj()->with('proposal')->firstOrFail();
        Gate::authorize('view', $lpj);

        if (! Storage::disk('local')->exists($buktiNota->file_path)) {
            abort(404, 'File bukti nota tidak ditemukan.');
        }

        return Storage::disk('local')->response($buktiNota->file_path, $buktiNota->nama_file);
    }

    /**
     * Tampilkan ringkasan publik dari data sistem, tanpa membuka berkas LPJ.
     */
    public function lpjPublik(Lpj $lpj): View|StreamedResponse
    {
        if ($lpj->status_lpj !== 'valid') {
            $user = auth()->user();
            if (! $user || ! Gate::forUser($user)->allows('view', $lpj)) {
                abort(403, 'Dokumen LPJ ini belum dipublikasikan.');
            }

            return $this->lpjPrivate($lpj);
        }

        $lpj->load(['proposal.ormawa', 'proposal.anggaran', 'proposal.pencairan']);

        return view('public.ringkasan-lpj', ['lpj' => $lpj, 'proposal' => $lpj->proposal]);
    }
}
