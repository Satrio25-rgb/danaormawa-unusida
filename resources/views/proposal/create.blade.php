@extends('layouts.app', ['title' => 'Pengajuan Proposal Baru - DanaOrmawa UNU', 'pageTitle' => 'Ajukan Proposal'])

@section('content')
<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('proposal.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0E8A4E] hover:underline mb-2">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali ke Daftar Proposal</span>
            </a>
            <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
                Pengajuan <span class="text-slate-400 font-semibold">Proposal Baru</span>
            </h1>
        </div>

        @if($anggaran)
            <div class="inline-flex items-center gap-2.5 bg-white rounded-full shadow-pill px-4 py-2.5 self-start md:self-auto">
                <span class="w-2 h-2 rounded-full {{ $anggaran->status_anggaran === 'dibekukan' ? 'bg-rose-500' : 'bg-[#0E8A4E] animate-pulse' }}"></span>
                <span class="text-xs font-semibold text-slate-500">Periode <strong class="text-slate-900">{{ $anggaran->periode }}</strong></span>
            </div>
        @endif
    </div>

    @if(! $anggaran)
        <div class="fintech-card p-8 border-l-4 border-rose-500">
            <h2 class="text-base font-bold text-slate-900">Anggaran Belum Tersedia</h2>
            <p class="text-sm text-slate-500 mt-1">Ormawa Anda belum memiliki pagu anggaran aktif pada periode ini. Silakan hubungi Biro Keuangan.</p>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Form Card --}}
            <div class="lg:col-span-8 flex flex-col gap-6">
                @if($anggaran->status_anggaran === 'dibekukan')
                    <div class="fintech-card p-5 border-l-4 border-rose-500 flex items-center gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-2xl">ac_unit</span>
                        </div>
                        <div>
                            <strong class="text-sm font-bold text-slate-900 block">Anggaran Dibekukan (Frozen)</strong>
                            <span class="text-xs text-slate-500">Pengajuan proposal baru dikunci otomatis karena serapan di bawah 50% pada evaluasi bulan ke-6.</span>
                        </div>
                    </div>
                @endif

                <div class="fintech-card p-6 md:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-6 mb-6 border-b border-slate-100">
                        <h2 class="text-base font-extrabold text-slate-900">Formulir Proposal Kegiatan</h2>
                        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-xs font-bold shrink-0">
                            <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                            <span>Saldo: Rp {{ number_format((float) $anggaran->saldo_tersedia, 0, ',', '.') }}</span>
                        </span>
                    </div>

                    <form action="{{ route('proposal.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf
                        <input type="hidden" name="id_anggaran" value="{{ $anggaran->id_anggaran }}"/>

                        <div class="space-y-2">
                            <label for="judul_kegiatan" class="text-xs font-bold text-slate-700 flex items-center justify-between">
                                <span>Judul Kegiatan <span class="text-rose-500">*</span></span>
                                <span class="font-medium text-slate-400">Maksimal 200 karakter</span>
                            </label>
                            <input id="judul_kegiatan" name="judul_kegiatan" value="{{ old('judul_kegiatan') }}" required
                                   class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all"
                                   placeholder="Contoh: Web Development Bootcamp & Hackathon 2026" type="text"/>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="space-y-2">
                                <label for="tanggal_kegiatan" class="text-xs font-bold text-slate-700 block">Tanggal Pelaksanaan <span class="text-rose-500">*</span></label>
                                <input id="tanggal_kegiatan" name="tanggal_kegiatan" min="{{ $anggaran?->tanggal_mulai?->toDateString() }}" max="{{ $anggaran?->tanggal_akhir?->toDateString() }}" value="{{ old('tanggal_kegiatan', now()->addDays(14)->toDateString()) }}" required
                                       class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all" type="date"/>
                            </div>

                            <div class="space-y-2">
                                <label for="nominal_pengajuan" class="text-xs font-bold text-slate-700 block">Nominal Pengajuan (IDR) <span class="text-rose-500">*</span></label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-4 text-xs font-bold text-slate-400 pointer-events-none">Rp</span>
                                    <input id="nominal_pengajuan" name="nominal_pengajuan" value="{{ old('nominal_pengajuan') }}" required min="1" step="1"
                                           data-max-saldo="{{ $anggaran->saldoBisaDiajukan() }}"
                                           class="w-full h-12 pl-11 pr-4 rounded-2xl bg-[#F3F5F7] text-sm font-bold text-slate-900 text-right tabular-nums focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all"
                                           placeholder="0" type="number"/>
                                </div>
                                <div id="saldo-feedback" class="flex items-center gap-1.5 text-xs font-semibold text-[#0E8A4E] pt-0.5">
                                    <span class="material-symbols-outlined text-sm">check_circle</span>
                                    <span>Bisa diajukan: Rp {{ number_format($anggaran->saldoBisaDiajukan(), 0, ',', '.') }} (sudah dikurangi proposal yang masih diproses)</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label for="deskripsi" class="text-xs font-bold text-slate-700 block">Ringkasan Latar Belakang &amp; Output Kegiatan</label>
                            <textarea id="deskripsi" name="deskripsi" rows="3"
                                      class="w-full p-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all"
                                      placeholder="Deskripsikan urgensi pelaksanaan, target peserta, dan keluaran kegiatan...">{{ old('deskripsi') }}</textarea>
                        </div>

                        <div class="space-y-2">
                            <label for="file_proposal" class="text-xs font-bold text-slate-700 block">Unggah Dokumen Proposal Resmi (PDF) <span class="text-rose-500">*</span></label>
                            <p class="text-xs text-slate-400">Disimpan pada storage privat terproteksi. Format wajib PDF, maksimal 5 MB.</p>
                            <div class="border-2 border-dashed border-[#82B69A]/60 hover:border-[#0E8A4E] bg-[#EEF6F1]/50 rounded-3xl p-6 transition-all">
                                <input id="file_proposal" name="file_proposal" type="file" accept="application/pdf" required
                                       class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-5 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#0E8A4E] file:text-white hover:file:bg-[#0B703F] cursor-pointer"/>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-center justify-between gap-3">
                            <a href="{{ route('proposal.index') }}" class="w-full sm:w-auto text-center px-6 py-3 rounded-full bg-[#F3F5F7] hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition-colors">
                                Batal
                            </a>
                            <button type="submit" @disabled($anggaran->status_anggaran === 'dibekukan')
                                    class="w-full sm:w-auto px-7 py-3 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-emerald flex items-center justify-center gap-2 transition-all">
                                <span>Kirim Pengajuan ke Kemahasiswaan</span>
                                <span class="material-symbols-outlined text-base">send</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Right Column: Virtual Budget Summary Card + Alur Pengajuan --}}
            <div class="lg:col-span-4 flex flex-col gap-6">
                <div class="fintech-card p-5 space-y-4">
                    <div class="emerald-virtual-card rounded-[20px] p-5 text-white shadow-emerald">
                        <div class="relative z-10 flex items-center justify-between">
                            <span class="text-xs font-semibold text-white/80">Saldo Tersedia</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold uppercase">{{ $anggaran->kategori->nama_kategori }}</span>
                        </div>
                        <div class="relative z-10 text-2xl font-extrabold tabular-nums my-4">
                            Rp {{ number_format((float) $anggaran->saldo_tersedia, 0, ',', '.') }}
                        </div>
                        <div class="relative z-10 flex items-center justify-between text-xs text-white/80 pt-3 border-t border-white/15">
                            <span>Pagu: Rp {{ number_format((float) $anggaran->pagu_anggaran, 0, ',', '.') }}</span>
                            <span class="font-bold">{{ number_format($persentaseSerapan, 1) }}% Terserap</span>
                        </div>
                    </div>

                    <div class="px-1 space-y-2">
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-400">Realisasi Terserap</span>
                            <span class="font-bold text-slate-800 tabular-nums">Rp {{ number_format($danaTerpakai, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-full h-2 bg-[#EEF1F4] rounded-full overflow-hidden">
                            <div class="h-full bg-[#0E8A4E] rounded-full" style="width: {{ min(100, $persentaseSerapan) }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="fintech-card p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-extrabold text-slate-900">Alur Pengajuan</span>
                        <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold">4 Tahap</span>
                    </div>
                    <div class="space-y-4 pt-1">
                        @foreach([
                            ['icon' => 'edit_note', 'active' => true, 'title' => '1. Pengajuan & Cek Saldo', 'desc' => 'Validasi nominal ≤ saldo tersedia & anggaran aktif.'],
                            ['icon' => 'fact_check', 'active' => false, 'title' => '2. Review Kemahasiswaan', 'desc' => 'Keputusan ACC, Revisi dengan catatan, atau Tolak.'],
                            ['icon' => 'payments', 'active' => false, 'title' => '3. Pencairan Biro Keuangan', 'desc' => 'Saldo berkurang atomik saat dana dicairkan.'],
                            ['icon' => 'task_alt', 'active' => false, 'title' => '4. Upload LPJ & Publikasi', 'desc' => 'LPJ valid otomatis tampil di Portal Transparansi.'],
                        ] as $step)
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full {{ $step['active'] ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'bg-[#F3F5F7] text-slate-400' }} flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-base">{{ $step['icon'] }}</span>
                                </div>
                                <div>
                                    <span class="text-xs font-bold {{ $step['active'] ? 'text-[#0E8A4E]' : 'text-slate-800' }} block">{{ $step['title'] }}</span>
                                    <span class="text-[11px] text-slate-400 leading-relaxed">{{ $step['desc'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('nominal_pengajuan');
    const feedback = document.getElementById('saldo-feedback');
    if (!input || !feedback) return;

    const maxSaldo = parseFloat(input.dataset.maxSaldo || '0');
    input.addEventListener('input', () => {
        const val = parseFloat(input.value || '0');
        if (val > maxSaldo) {
            feedback.className = 'flex items-center gap-1.5 text-xs font-bold text-rose-600 pt-0.5';
            feedback.innerHTML = '<span class="material-symbols-outlined text-sm">error</span><span>Melebihi saldo yang bisa diajukan! Sistem akan menolak otomatis.</span>';
        } else {
            feedback.className = 'flex items-center gap-1.5 text-xs font-semibold text-[#0E8A4E] pt-0.5';
            feedback.innerHTML = `<span class="material-symbols-outlined text-sm">check_circle</span><span>Nominal valid (Sisa proyeksi: Rp ${Math.max(0, maxSaldo - val).toLocaleString('id-ID')})</span>`;
        }
    });
});
</script>
@endpush
