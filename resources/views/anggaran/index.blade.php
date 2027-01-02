@extends('layouts.app', ['title' => 'Data Anggaran - DanaOrmawa UNUSIDA', 'pageTitle' => 'Data Anggaran'])

@section('content')
@php $user = auth()->user(); @endphp
<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
                Data Anggaran <span class="text-slate-400 font-semibold">&amp; Periode</span>
            </h1>
            @if(! empty($isArsipPeriode))
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-200/80 text-slate-700 text-xs font-bold">
                    <span class="material-symbols-outlined text-sm">inventory_2</span>
                    <span>Mode Arsip (Hanya Baca)</span>
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('anggaran.ekspor.excel', ['periode' => $selectedPeriode]) }}" class="inline-flex items-center gap-1.5 bg-white rounded-full shadow-pill px-4 py-2.5 text-xs font-bold text-slate-700 hover:text-[#0E8A4E]">
            <span class="material-symbols-outlined text-[18px] text-[#0E8A4E]">description</span>
            <span>Unduh Excel</span>
        </a>
        <a href="{{ route('anggaran.ekspor.cetak', ['periode' => $selectedPeriode]) }}" class="inline-flex items-center gap-1.5 bg-white rounded-full shadow-pill px-4 py-2.5 text-xs font-bold text-slate-700 hover:text-[#0E8A4E]">
            <span class="material-symbols-outlined text-[18px] text-[#0E8A4E]">picture_as_pdf</span>
            <span>Cetak / PDF</span>
        </a>

        <form action="{{ route('anggaran.index') }}" method="GET" class="shrink-0">
            <div class="inline-flex items-center gap-2 bg-white rounded-full shadow-pill pl-4 pr-3 py-2.5">
                <span class="material-symbols-outlined text-[18px] text-[#0E8A4E]">calendar_today</span>
                <select name="periode" onchange="this.form.submit()" aria-label="Pilih Periode" class="bg-transparent text-xs font-bold text-slate-700 focus:outline-none cursor-pointer pr-1">
                    <option value="">Semua Periode</option>
                    @foreach($periodes as $periode)
                        <option value="{{ $periode }}" @selected($selectedPeriode === $periode)>Periode {{ $periode }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        </div>
    </div>

    {{-- Standar Pagu Baku --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
        @foreach($kategoris as $kat)
            <div class="fintech-card fintech-card-hover p-4 sm:p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $kat->nama_kategori }}</span>
                    <span class="w-8 h-8 rounded-full bg-[#E7F5EE] text-[#0E8A4E] flex items-center justify-center">
                        <span class="material-symbols-outlined text-base">account_balance_wallet</span>
                    </span>
                </div>
                <div class="text-base sm:text-xl font-extrabold text-[#0E8A4E] tabular-nums">Rp {{ number_format((float) $kat->default_pagu, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    {{-- Manajemen Periode & Master Ormawa (Khusus Biro Keuangan) --}}
    @if($user->hasRole('keuangan'))
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Buka Periode Baru (Generate Master Pagu) --}}
            <div class="fintech-card p-6 space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Buka Periode Baru</h2>
                <p class="text-xs text-slate-500">Untuk Ormawa baru di tengah periode, isi nama periode yang sedang berjalan. Evaluasi dihitung dari tanggal mulai, dan tanggal akhir mengikuti periode.</p>
                <form action="{{ route('anggaran.generate') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Nama Periode</label>
                        <input name="periode" value="{{ old('periode', '2027/2028') }}" required placeholder="2027/2028" class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                        @error('periode')
                            <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Mulai</label>
                            <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required class="w-full h-11 px-3 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                            @error('tanggal_mulai')
                                <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Akhir</label>
                            <input type="date" name="tanggal_akhir" value="{{ old('tanggal_akhir', now()->addYear()->toDateString()) }}" required class="w-full h-11 px-3 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-emerald transition-all">
                        <span class="material-symbols-outlined text-base">auto_fix_high</span>
                        <span>Generate Master Pagu</span>
                    </button>
                </form>
            </div>

            {{-- Tutup Periode (Kunci ke Mode Arsip) --}}
            <div class="fintech-card p-6 flex flex-col justify-between gap-4">
                <h2 class="text-base font-extrabold text-slate-900">Tutup Periode</h2>
                @if($openPeriodes->isNotEmpty())
                    <form action="{{ route('anggaran.close-periode') }}" method="POST" class="space-y-4"
                          data-confirm="Tutup periode {periode}? Anggaran periode ini dikunci ke Mode Arsip. Proposal yang belum cair dan realokasi yang belum dieksekusi akan dibatalkan. LPJ untuk dana yang sudah cair tetap bisa diselesaikan.">
                        @csrf
                        <div>
                            <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Periode Aktif</label>
                            <select name="periode" required class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-rose-400/30">
                                @foreach($openPeriodes as $openPeriode)
                                    <option value="{{ $openPeriode }}" @selected($selectedPeriode === $openPeriode)>Periode {{ $openPeriode }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-all">
                            <span class="material-symbols-outlined text-base">lock</span>
                            <span>Tutup Periode &amp; Arsipkan</span>
                        </button>
                    </form>
                @else
                    <div class="p-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold text-slate-500">
                        Seluruh periode saat ini sudah ditutup (Mode Arsip).
                    </div>
                @endif
            </div>

            {{-- Tambah Master Ormawa --}}
            <div class="fintech-card p-6 space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Tambah Master Ormawa</h2>
                <form action="{{ route('ormawa.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Nama Ormawa</label>
                        <input name="nama_ormawa" required placeholder="Contoh: UKM Robotika" class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 block mb-1.5">Jenis Ormawa</label>
                        <select name="jenis_ormawa" required class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                            <option value="HIMA">HIMA</option>
                            <option value="UKM">UKM</option>
                            <option value="BEM Fakultas">BEM Fakultas</option>
                            <option value="BEM Univ">BEM Univ</option>
                            <option value="DPM">DPM</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-all">
                        <span class="material-symbols-outlined text-base">add_business</span>
                        <span>Simpan Ormawa</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Tabel Anggaran --}}
    <div class="fintech-card p-6">
        <div class="overflow-x-auto -mx-2 px-2">
            <table class="tabel-kartu w-full text-left border-separate border-spacing-y-1.5">
                <thead>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="pb-2 pl-3">Ormawa &amp; Kategori</th>
                        <th class="pb-2 px-3">Periode</th>
                        <th class="pb-2 px-3 text-right">Pagu Awal</th>
                        <th class="pb-2 px-3 text-right">Terpakai</th>
                        <th class="pb-2 px-3 text-right">Saldo Tersedia</th>
                        <th class="pb-2 px-3">Serapan</th>
                        <th class="pb-2 pr-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @foreach($anggarans as $ang)
                        <tr class="hover:bg-[#F7F9FA] transition-colors">
                            <td class="py-3.5 pl-3 pr-3 rounded-l-2xl">
                                <span class="font-bold text-slate-900 block">{{ $ang->ormawa->nama_ormawa }}</span>
                                <span class="text-xs text-slate-400">{{ $ang->kategori->nama_kategori }}</span>
                            </td>
                            <td data-label="Periode" class="py-3.5 px-3 text-xs font-medium text-slate-500 whitespace-nowrap">{{ $ang->periode }}</td>
                            <td data-label="Pagu awal" class="py-3.5 px-3 text-right text-xs font-semibold text-slate-600 tabular-nums whitespace-nowrap">
                                <span class="block">Rp {{ number_format((float) $ang->pagu_anggaran, 0, ',', '.') }}</span>
                                @if((float) ($ang->computed_realokasi_neto ?? 0) !== 0.0)
                                    @php $neto = (float) $ang->computed_realokasi_neto; @endphp
                                    <span class="text-[10px] font-bold {{ $neto > 0 ? 'text-[#0E8A4E]' : 'text-rose-600' }}">
                                        {{ $neto > 0 ? '+' : '-' }}Rp {{ number_format(abs($neto), 0, ',', '.') }} realokasi
                                    </span>
                                @endif
                            </td>
                            <td data-label="Terpakai" class="py-3.5 px-3 text-right text-xs font-semibold text-slate-600 tabular-nums whitespace-nowrap">Rp {{ number_format((float) $ang->computed_terpakai, 0, ',', '.') }}</td>
                            <td data-label="Saldo tersedia" class="py-3.5 px-3 text-right font-extrabold text-[#0E8A4E] tabular-nums whitespace-nowrap">Rp {{ number_format((float) $ang->saldo_tersedia, 0, ',', '.') }}</td>
                            <td data-label="Serapan" class="py-3.5 px-3 min-w-[150px]">
                                <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                                    <span class="{{ $ang->computed_serapan < 50 ? 'text-rose-600' : 'text-[#0E8A4E]' }}">{{ number_format((float) $ang->computed_serapan, 1, ',', '.') }}%</span>
                                    <span class="text-[11px] font-medium text-slate-400">
                                        @if($ang->isSelesai())
                                            Arsip
                                        @else
                                            {{ $ang->sisa_hari > 0 ? $ang->sisa_hari.' hr' : 'Lewat' }}
                                        @endif
                                    </span>
                                </div>
                                <div class="w-full h-2 bg-[#EEF1F4] rounded-full overflow-hidden">
                                    <div class="{{ $ang->computed_serapan < 50 ? 'bg-rose-500' : 'bg-[#0E8A4E]' }} h-full rounded-full" style="width: {{ min(100, $ang->computed_serapan) }}%"></div>
                                </div>
                            </td>
                            <td data-label="Status" class="py-3.5 pr-3 pl-3 text-right rounded-r-2xl whitespace-nowrap">
                                @if($ang->isSelesai())
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                        <span>Selesai</span>
                                    </span>
                                @else
                                    <x-status-badge :status="$ang->status_anggaran" type="anggaran" variant="minimal" />
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($user->hasRole('keuangan'))
        <x-kelola-ormawa :ormawas="$ormawas" />
    @endif
</div>
@endsection
