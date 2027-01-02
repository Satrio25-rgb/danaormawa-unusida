@extends('layouts.app', ['title' => 'Perbaiki Proposal - DanaOrmawa UNU', 'pageTitle' => 'Revisi Proposal'])

@section('content')
<div class="max-w-4xl mx-auto flex flex-col gap-6">
    <div>
        <a href="{{ route('proposal.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0E8A4E] hover:underline mb-2">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span>Kembali ke Daftar Proposal</span>
        </a>
        <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
            Revisi <span class="text-slate-400 font-semibold">Proposal Kegiatan</span>
        </h1>
    </div>

    @if($proposal->catatan_revisi)
        <div class="fintech-card p-5 border-l-4 border-amber-400 flex items-start gap-4">
            <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">announcement</span>
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-amber-700 block">Catatan Revisi dari Biro Kemahasiswaan</span>
                <p class="text-sm text-slate-700 mt-1">{{ $proposal->catatan_revisi }}</p>
            </div>
        </div>
    @endif

    <div class="fintech-card p-6 md:p-8">
        <form action="{{ route('proposal.update', $proposal) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="flex items-center justify-between p-4 rounded-2xl bg-[#E7F5EE] text-[#0E8A4E]">
                <span class="text-xs font-bold">Bisa Diajukan {{ $anggaran->ormawa->nama_ormawa }}</span>
                <strong class="text-base font-extrabold tabular-nums">Rp {{ number_format($anggaran->saldoBisaDiajukan($proposal), 0, ',', '.') }}</strong>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-700 block">Judul Kegiatan <span class="text-rose-500">*</span></label>
                <input name="judul_kegiatan" value="{{ old('judul_kegiatan', $proposal->judul_kegiatan) }}" required
                       class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-700 block">Tanggal Kegiatan <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_kegiatan" min="{{ $anggaran?->tanggal_mulai?->toDateString() }}" max="{{ $anggaran?->tanggal_akhir?->toDateString() }}" value="{{ old('tanggal_kegiatan', $proposal->tanggal_kegiatan->toDateString()) }}" required
                           class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-700 block">Nominal Pengajuan (IDR) <span class="text-rose-500">*</span></label>
                    <input type="number" name="nominal_pengajuan" value="{{ old('nominal_pengajuan', (int) $proposal->nominal_pengajuan) }}" required min="1"
                           class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-sm font-bold text-slate-900 text-right tabular-nums focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                </div>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-700 block">Deskripsi Kegiatan</label>
                <textarea name="deskripsi" rows="3" class="w-full p-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">{{ old('deskripsi', $proposal->deskripsi) }}</textarea>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-700 block">Ganti File Proposal (PDF) — Opsional jika tidak berubah</label>
                <div class="border-2 border-dashed border-[#82B69A]/60 bg-[#EEF6F1]/50 rounded-3xl p-5">
                    <input type="file" name="file_proposal" accept="application/pdf"
                           class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-[#0E8A4E] file:text-white file:font-bold cursor-pointer"/>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('proposal.index') }}" class="px-5 py-2.5 rounded-full bg-[#F3F5F7] hover:bg-slate-200/80 text-slate-700 text-xs font-bold">Batal</a>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald inline-flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-base">send</span>
                    <span>Kirim Ulang Revisi Proposal</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
