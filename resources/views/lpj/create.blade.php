@extends('layouts.app', ['title' => 'Upload LPJ & Bukti Nota - DanaOrmawa UNU', 'pageTitle' => 'Unggah LPJ'])

@section('content')
<div class="max-w-4xl mx-auto flex flex-col gap-6">
    <div>
        <a href="{{ route('lpj.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0E8A4E] hover:underline mb-2">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span>Kembali ke Daftar LPJ</span>
        </a>
        <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
            Upload <span class="text-slate-400 font-semibold">LPJ &amp; Bukti Nota</span>
        </h1>
        <p class="text-sm text-slate-500 mt-1">{{ $proposal->judul_kegiatan }} &bull; {{ $proposal->ormawa->nama_ormawa }}</p>
    </div>

    @if($proposal->lpj?->status_lpj === 'revisi' && $proposal->lpj->catatan_verifikasi)
        <div class="fintech-card p-5 border-l-4 border-amber-400 flex items-start gap-4">
            <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">announcement</span>
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-amber-700 block">Catatan Revisi LPJ dari Verifikator</span>
                <p class="text-sm text-slate-700 mt-1">{{ $proposal->lpj->catatan_verifikasi }}</p>
            </div>
        </div>
    @endif

    <div class="fintech-card p-6 md:p-8">
        {{-- Emerald Summary Pill Card --}}
        <div class="mb-7 p-5 rounded-3xl bg-[#E7F5EE] flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E8A4E]">Dana Dicairkan</span>
                <div class="text-2xl font-extrabold text-[#074D2A] tabular-nums mt-0.5">
                    Rp {{ number_format((float) ($proposal->pencairan?->nominal_cair ?? $proposal->nominal_pengajuan), 0, ',', '.') }}
                </div>
            </div>
            <div class="text-right">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E8A4E]">Tanggal Pencairan</span>
                <div class="text-sm font-bold text-slate-800 mt-0.5">{{ $proposal->pencairan?->tanggal_cair?->translatedFormat('d M Y') ?? '-' }}</div>
            </div>
        </div>

        <form action="{{ route('lpj.store', $proposal) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="space-y-2">
                <label for="total_realisasi" class="text-xs font-bold text-slate-700 block">Total Realisasi Aktual (IDR) <span class="text-rose-500">*</span></label>
                <div class="relative flex items-center">
                    <span class="absolute left-4 text-xs font-bold text-slate-400">Rp</span>
                    <input id="total_realisasi" name="total_realisasi" type="number" required min="1" max="{{ (float) ($proposal->pencairan?->nominal_cair ?? $proposal->nominal_pengajuan) }}"
                           value="{{ old('total_realisasi', (int) ($proposal->lpj?->total_realisasi ?? $proposal->pencairan?->nominal_cair ?? $proposal->nominal_pengajuan)) }}"
                           class="w-full h-12 pl-12 pr-4 rounded-2xl bg-[#F3F5F7] text-sm font-bold text-slate-900 text-right tabular-nums focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                </div>
            </div>

            <div class="space-y-2">
                <label for="file_lpj" class="text-xs font-bold text-slate-700 block">Dokumen LPJ (PDF — Privat) <span class="text-rose-500">*</span></label>
                <p class="text-xs text-slate-400">Berkas ini tidak dipublikasikan. Portal publik hanya menampilkan ringkasan otomatis dari data kegiatan.</p>
                <div class="border-2 border-dashed border-[#82B69A]/60 bg-[#EEF6F1]/50 rounded-3xl p-5">
                    <input id="file_lpj" name="file_lpj" type="file" accept="application/pdf" required
                           class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-[#0E8A4E] file:text-white file:font-bold cursor-pointer"/>
                </div>
            </div>

            {{-- Multiple Bukti Nota --}}
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <label class="text-xs font-bold text-slate-800 block">Lampiran Bukti Nota / Kwitansi (Storage Privat) <span class="text-rose-500">*</span></label>
                        <p class="text-xs text-slate-400 mt-0.5">Hanya dapat diakses oleh Ormawa pemilik, Kemahasiswaan, Keuangan, dan DPM. Format PDF/JPG/PNG.</p>
                    </div>
                    <button type="button" onclick="tambahBarisNota()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#E7F5EE] hover:bg-[#D1EFE0] text-[#0E8A4E] text-xs font-bold shrink-0 transition-colors self-start sm:self-auto">
                        <span class="material-symbols-outlined text-sm">add</span>
                        <span>Tambah Nota</span>
                    </button>
                </div>

                @if($proposal->lpj?->status_lpj === 'revisi' && $proposal->lpj->buktiNotas->isNotEmpty())
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold text-slate-500 block">Nota yang sudah terunggah. Centang yang salah untuk menghapusnya saat LPJ dikirim.</span>
                        @foreach($proposal->lpj->buktiNotas as $nota)
                            <div class="p-3 rounded-2xl bg-[#F3F5F7] flex flex-wrap items-center justify-between gap-3">
                                <a href="{{ route('files.nota', $nota) }}" target="_blank" class="text-xs font-bold text-slate-800 hover:text-[#0E8A4E] break-all">
                                    {{ $nota->nama_file }}
                                    @if($nota->nominal_nota)
                                        <span class="font-medium text-slate-400 tabular-nums">(Rp {{ number_format((float) $nota->nominal_nota, 0, ',', '.') }})</span>
                                    @endif
                                </a>
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="hapus_nota[]" value="{{ $nota->id_bukti_nota }}" class="w-4 h-4 rounded-md"
                                           @checked(in_array($nota->id_bukti_nota, old('hapus_nota', [])))/>
                                    <span>Hapus</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div id="nota-container" class="space-y-3">
                    <div class="nota-row p-4 rounded-2xl bg-[#F3F5F7] grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        <div class="md:col-span-5">
                            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">File Nota / Kwitansi</label>
                            <input type="file" name="bukti_nota[]" accept=".pdf,.jpg,.jpeg,.png" @required(! $proposal->lpj)
                                   class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:bg-white file:text-slate-700 file:font-bold"/>
                        </div>
                        <div class="md:col-span-4">
                            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Keterangan Item</label>
                            <input type="text" name="keterangan_nota[]" placeholder="Contoh: Konsumsi peserta"
                                   class="w-full h-10 px-3.5 rounded-xl bg-white text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                        </div>
                        <div class="md:col-span-3">
                            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Nominal Nota (Rp)</label>
                            <input type="number" name="nominal_nota[]" min="0" placeholder="0"
                                   class="w-full h-10 px-3.5 rounded-xl bg-white text-xs font-bold text-slate-800 text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('lpj.index') }}" class="px-5 py-3 rounded-full bg-[#F3F5F7] hover:bg-slate-200/80 text-slate-700 text-xs font-bold">Batal</a>
                <button type="submit" class="px-7 py-3 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald inline-flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-base">cloud_upload</span>
                    <span>Kirim LPJ &amp; Bukti Nota</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tambahBarisNota() {
    const container = document.getElementById('nota-container');
    const row = document.createElement('div');
    row.className = 'nota-row p-4 rounded-2xl bg-[#F3F5F7] grid grid-cols-1 md:grid-cols-12 gap-3 items-end';
    row.innerHTML = `
        <div class="md:col-span-5">
            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">File Nota / Kwitansi</label>
            <input type="file" name="bukti_nota[]" accept=".pdf,.jpg,.jpeg,.png" required
                   class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:bg-white file:text-slate-700 file:font-bold"/>
        </div>
        <div class="md:col-span-4">
            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Keterangan Item</label>
            <input type="text" name="keterangan_nota[]" placeholder="Contoh: Sewa sound system"
                   class="w-full h-10 px-3.5 rounded-xl bg-white text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]/30"/>
        </div>
        <div class="md:col-span-2">
            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Nominal (Rp)</label>
            <input type="number" name="nominal_nota[]" min="0" placeholder="0"
                   class="w-full h-10 px-3.5 rounded-xl bg-white text-xs font-bold text-slate-800 text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]/30"/>
        </div>
        <div class="md:col-span-1 flex justify-end">
            <button type="button" onclick="this.closest('.nota-row').remove()" class="w-9 h-9 rounded-full bg-white text-rose-500 hover:bg-rose-50 flex items-center justify-center shadow-xs" title="Hapus baris">
                <span class="material-symbols-outlined text-lg">delete</span>
            </button>
        </div>
    `;
    container.appendChild(row);
}
</script>
@endpush
