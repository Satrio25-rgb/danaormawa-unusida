@extends('layouts.public', ['title' => 'DanaOrmawa UNUSIDA - Portal Transparansi Dana Ormawa'])

@push('vendor-scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
@endpush

@section('content')
<div class="flex flex-col gap-7">
    {{-- Header Sederhana & Minim Teks --}}
    <div id="ringkasan-dana" class="scroll-mt-28 flex flex-col gap-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl md:text-[34px] font-extrabold tracking-tight text-slate-900 leading-tight">
                    Transparansi Dana <span class="text-[#0E8A4E]">{{ $totalOrmawa }} Ormawa</span>
                </h1>
                @if(! empty($isArsipPeriode))
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-200/80 text-slate-700 text-xs font-bold">
                        <span class="material-symbols-outlined text-sm">inventory_2</span>
                        <span>Mode Arsip (Hanya Baca)</span>
                    </span>
                @endif
            </div>

            {{-- Pemilih Periode --}}
            <form action="{{ route('public.transparansi') }}" method="GET" class="shrink-0">
                <div class="inline-flex items-center gap-2 bg-white rounded-full shadow-pill pl-4 pr-3 py-2.5">
                    <span class="material-symbols-outlined text-[18px] text-[#0E8A4E]">calendar_today</span>
                    <select name="periode" onchange="this.form.submit()" aria-label="Pilih Periode Anggaran" class="bg-transparent text-xs font-bold text-slate-700 focus:outline-none cursor-pointer pr-1">
                        @foreach($periodes as $periode)
                            <option value="{{ $periode }}" @selected($selectedPeriode === $periode)>Periode {{ $periode }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        {{-- RINGKASAN ATAS: 3 Kartu Bersih & Padat --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
            {{-- Kartu 1: Total Dana Kampus (32 Ormawa) --}}
            <div class="fintech-card p-6 flex flex-col justify-between gap-4 border border-slate-100/80">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-500 block">Total Dana Kampus ({{ $totalOrmawa }} Ormawa)</span>
                        <div class="text-2xl sm:text-[28px] font-extrabold text-slate-900 tabular-nums tracking-tight mt-2">
                            Rp {{ number_format($totalPagu, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-[#E7F5EE] text-[#0E8A4E] flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">account_balance_wallet</span>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400 font-medium">Pagu Tahunan UNUSIDA</span>
                    <span class="font-bold text-slate-700">{{ $selectedPeriode }}</span>
                </div>
            </div>

            {{-- Kartu 2: Dana Sudah Dipakai + Donut Chart --}}
            <div class="fintech-card p-6 flex flex-col justify-between gap-4 border border-slate-100/80">
                <div class="flex items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-slate-500">Dana Sudah Dipakai</span>
                            <span id="summary-donut-scope" class="px-2 py-0.5 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[10px] font-bold">
                                Semua Ormawa
                            </span>
                        </div>
                        <div id="summary-terpakai-nominal" class="text-2xl sm:text-[26px] font-extrabold text-[#0E8A4E] tabular-nums tracking-tight mt-2">
                            Rp {{ number_format($totalTerpakai, 0, ',', '.') }}
                        </div>
                    </div>

                    {{-- Donut Chart Ringkasan --}}
                    <div class="relative w-24 h-24 shrink-0 flex items-center justify-center">
                        <canvas id="summaryDonutChart" aria-label="Grafik bulat persentase serapan dana"></canvas>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span id="summary-donut-percent" class="text-base font-extrabold text-slate-900 tabular-nums leading-none">
                                {{ number_format($persentaseSerapanTotal, 1, ',', '.') }}%
                            </span>
                            <span class="text-[9px] font-semibold text-slate-400 uppercase tracking-wide mt-0.5">Terserap</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5 pt-2 border-t border-slate-100">
                    <div class="w-full h-2 bg-[#EEF1F4] rounded-full overflow-hidden">
                        <div id="summary-progress-bar" class="h-full bg-[#0E8A4E] rounded-full transition-all duration-500" style="width: {{ min(100, $persentaseSerapanTotal) }}%;"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span id="summary-progress-caption">{{ $jumlahKegiatanValid }} LPJ Valid</span>
                        <span class="font-semibold text-slate-700">Target &ge; 50%</span>
                    </div>
                </div>
            </div>

            {{-- Kartu 3: Sisa Dana Tersedia --}}
            <div class="fintech-card p-6 flex flex-col justify-between gap-4 border border-slate-100/80">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-500 block">Sisa Dana Tersedia</span>
                        <div class="text-2xl sm:text-[28px] font-extrabold text-slate-900 tabular-nums tracking-tight mt-2">
                            Rp {{ number_format($totalSaldo, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-[#F3F5F7] text-slate-600 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">schedule</span>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                    <span class="text-slate-400 font-medium">Evaluasi 6 bulan</span>
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-bold tabular-nums">
                        {{ $minSisaHari > 0 ? $minSisaHari.' hari lagi' : 'Masa Evaluasi' }}
                    </span>
                </div>
            </div>
        </section>
    </div>

    {{-- FOKUS UTAMA: DAFTAR KETERBUKAAN DANA PER ORMAWA --}}
    <section id="daftar-ormawa" class="scroll-mt-28 fintech-card p-5 sm:p-7 space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Daftar Keterbukaan Dana per Ormawa</h2>

            {{-- Keterangan Status Sederhana --}}
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E]">
                    <span class="w-2 h-2 rounded-full bg-[#0E8A4E]"></span>
                    Aman (&gt;=50%) &middot; {{ $statusCounts['aman'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    Perlu Percepatan (&lt;50%) &middot; {{ $statusCounts['percepatan'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-700">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    Dana Dibekukan &middot; {{ $statusCounts['dibekukan'] }}
                </span>
            </div>
        </div>

        {{-- Filter Pencarian Nama Ormawa + 5 Tab Kategori Terpisah --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            {{-- Input Pencarian --}}
            <div class="relative w-full lg:max-w-sm">
                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
                <input
                    id="ormawa-search-input"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Cari nama Ormawa (contoh: Informatika, Futsal, BEM)..."
                    class="w-full h-11 pl-11 pr-10 rounded-full bg-[#F3F5F7] text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all"
                />
                <button
                    type="button"
                    id="clear-search-btn"
                    class="{{ $search ? '' : 'hidden' }} absolute right-3 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors"
                    title="Hapus pencarian"
                >
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            </div>

            {{-- 5 Tab Kategori: Semua, BEM, DPM, HIMA, UKM --}}
            <div class="flex flex-wrap sm:inline-flex items-center gap-1 bg-[#F3F5F7] p-1 rounded-3xl sm:rounded-full max-w-full" id="kategori-tabs" role="tablist">
                <button type="button" data-filter="all" class="kategori-tab px-4 py-2 rounded-full bg-[#0E8A4E] text-white text-xs font-bold whitespace-nowrap transition-all">
                    Semua ({{ $categoryCounts['all'] }})
                </button>
                <button type="button" data-filter="BEM" class="kategori-tab px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 text-xs font-bold whitespace-nowrap transition-all">
                    BEM ({{ $categoryCounts['BEM'] }})
                </button>
                <button type="button" data-filter="DPM" class="kategori-tab px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 text-xs font-bold whitespace-nowrap transition-all">
                    DPM ({{ $categoryCounts['DPM'] }})
                </button>
                <button type="button" data-filter="HIMA" class="kategori-tab px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 text-xs font-bold whitespace-nowrap transition-all">
                    HIMA ({{ $categoryCounts['HIMA'] }})
                </button>
                <button type="button" data-filter="UKM" class="kategori-tab px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 text-xs font-bold whitespace-nowrap transition-all">
                    UKM ({{ $categoryCounts['UKM'] }})
                </button>
            </div>
        </div>

        {{-- Info Jumlah Tampil --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span>Menampilkan <strong id="visible-ormawa-count" class="text-slate-800">{{ $totalOrmawa }}</strong> dari {{ $totalOrmawa }} Ormawa</span>
            <span class="hidden sm:inline">Diurutkan dari serapan tertinggi</span>
        </div>

        {{-- Daftar Ormawa --}}
        <div class="space-y-3" id="ormawa-list">
            {{-- Header Kolom Desktop --}}
            <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                <div class="col-span-4">Nama Ormawa &amp; Status</div>
                <div class="col-span-2 text-right">Pagu Awal</div>
                <div class="col-span-2 text-right">Dana Terpakai</div>
                <div class="col-span-2 text-right">Sisa Dana</div>
                <div class="col-span-2 text-right">Aksi</div>
            </div>

            @forelse($anggarans as $item)
                @php
                    $serapan = (float) $item->computed_serapan;
                    $terpakai = (float) $item->computed_terpakai;
                    $pagu = (float) $item->pagu_anggaran;
                    $sisa = (float) $item->saldo_tersedia;
                    $jumlahKegiatan = $item->kegiatan_tercatat->count();

                    $categoryBadgeClass = match ($item->filter_group) {
                        'BEM' => 'bg-[#E7F5EE] text-[#0E8A4E] border border-[#0E8A4E]/15',
                        'DPM' => 'bg-slate-100 text-slate-700 border border-slate-300/70',
                        'HIMA' => 'bg-teal-50 text-teal-700 border border-teal-200/80',
                        default => 'bg-orange-50 text-orange-700 border border-orange-200/80',
                    };

                    $statusStyle = match ($item->status_key) {
                        'dibekukan' => [
                            'pill' => 'bg-rose-50 text-rose-700',
                            'dot' => 'bg-rose-500',
                            'bar' => 'bg-rose-500',
                            'pct' => 'text-rose-600',
                        ],
                        'aman' => [
                            'pill' => 'bg-[#E7F5EE] text-[#0E8A4E]',
                            'dot' => 'bg-[#0E8A4E]',
                            'bar' => 'bg-[#0E8A4E]',
                            'pct' => 'text-[#0E8A4E]',
                        ],
                        default => [
                            'pill' => 'bg-amber-50 text-amber-700',
                            'dot' => 'bg-amber-500',
                            'bar' => 'bg-amber-500',
                            'pct' => 'text-amber-700',
                        ],
                    };
                @endphp

                <div
                    class="ormawa-row group rounded-2xl border border-slate-200/80 bg-[#F8FAFC] hover:bg-white hover:border-[#0E8A4E]/35 hover:shadow-card transition-all p-4 sm:p-5 cursor-pointer"
                    data-group="{{ $item->filter_group }}"
                    data-name="{{ strtolower($item->ormawa->nama_ormawa . ' ' . $item->ormawa->jenis_ormawa . ' ' . $item->filter_group) }}"
                    data-modal-id="ormawa-detail-{{ $item->id_anggaran }}"
                    data-modal-title="{{ $item->ormawa->nama_ormawa }}"
                    data-terpakai="{{ $terpakai }}"
                    data-sisa="{{ $sisa }}"
                    data-serapan="{{ $serapan }}"
                    onclick="openOrmawaModal(this)"
                >
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                        {{-- Kolom 1: Nama Ormawa, Badge Kategori Berwarna, Status Anggaran, Progress Bar --}}
                        <div class="lg:col-span-4 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm sm:text-[15px] font-extrabold text-slate-900 group-hover:text-[#0E8A4E] transition-colors">
                                    {{ $item->ormawa->nama_ormawa }}
                                </h3>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $categoryBadgeClass }}">
                                    {{ $item->ormawa->jenis_ormawa }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusStyle['pill'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusStyle['dot'] }}"></span>
                                    {{ $item->status_label }}
                                </span>
                            </div>

                            {{-- Progress Bar Persentase Serapan --}}
                            <div class="flex items-center gap-3 pt-0.5">
                                <div class="flex-1 h-2 bg-[#E9EDF1] rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $statusStyle['bar'] }}" style="width: {{ min(100, $serapan) }}%;"></div>
                                </div>
                                <span class="text-xs font-extrabold tabular-nums {{ $statusStyle['pct'] }} min-w-[44px] text-right">
                                    {{ number_format($serapan, 1, ',', '.') }}%
                                </span>
                            </div>
                        </div>

                        {{-- Kolom 2-4: Pagu Awal, Dana Terpakai, Sisa Dana --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 lg:contents gap-1.5 sm:gap-3 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 sm:block lg:col-span-2 lg:text-right">
                                <span class="text-[11px] font-medium text-slate-400 block lg:hidden">Pagu Awal</span>
                                <span class="text-xs sm:text-sm font-bold text-slate-700 tabular-nums block">
                                    Rp {{ number_format($pagu, 0, ',', '.') }}
                                </span>
                                @if((float) ($item->computed_realokasi_neto ?? 0) !== 0.0)
                                    @php $netoPub = (float) $item->computed_realokasi_neto; @endphp
                                    <span class="text-[10px] font-bold {{ $netoPub > 0 ? 'text-[#0E8A4E]' : 'text-rose-600' }} tabular-nums">
                                        {{ $netoPub > 0 ? '+' : '-' }}Rp {{ number_format(abs($netoPub), 0, ',', '.') }} realokasi
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 sm:block lg:col-span-2 lg:text-right">
                                <span class="text-[11px] font-medium text-slate-400 block lg:hidden">Dana Terpakai</span>
                                <span class="text-xs sm:text-sm font-extrabold text-[#0E8A4E] tabular-nums">
                                    Rp {{ number_format($terpakai, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 sm:block lg:col-span-2 lg:text-right">
                                <span class="text-[11px] font-medium text-slate-400 block lg:hidden">Sisa Dana</span>
                                <span class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums">
                                    Rp {{ number_format($sisa, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Kolom 5: Tombol Lihat Rincian Kegiatan --}}
                        <div class="lg:col-span-2 flex lg:justify-end pt-1 lg:pt-0">
                            <button
                                type="button"
                                onclick="event.stopPropagation(); openOrmawaModal(this.closest('.ormawa-row'))"
                                class="w-full lg:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-white group-hover:bg-[#0E8A4E] text-slate-700 group-hover:text-white border border-slate-200/90 group-hover:border-[#0E8A4E] text-xs font-bold transition-all whitespace-nowrap"
                            >
                                <span>Lihat Rincian Kegiatan</span>
                                @if($jumlahKegiatan > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-[#E7F5EE] text-[#0E8A4E] group-hover:bg-white/20 group-hover:text-white text-[10px] font-extrabold tabular-nums">
                                        {{ $jumlahKegiatan }}
                                    </span>
                                @endif
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Template Detail Rincian Kegiatan + Donut Chart Khusus Ormawa untuk Modal --}}
                <template id="ormawa-detail-{{ $item->id_anggaran }}">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                        {{-- Sisi Kiri Modal: Grafik Bulat (Donut Chart) + Angka Pagu, Terpakai, Sisa --}}
                        <div class="md:col-span-5 rounded-2xl bg-[#F3F5F7] p-5 space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $categoryBadgeClass }}">
                                    {{ $item->ormawa->jenis_ormawa }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $statusStyle['pill'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusStyle['dot'] }}"></span>
                                    {{ $item->status_label }}
                                </span>
                            </div>

                            {{-- Donut Chart Khusus Ormawa --}}
                            <div class="flex flex-col items-center">
                                <div class="relative w-44 h-44 flex items-center justify-center">
                                    <canvas id="modalOrmawaDonutChart" aria-label="Grafik bulat serapan {{ $item->ormawa->nama_ormawa }}"></canvas>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                        <span class="text-2xl font-extrabold text-slate-900 tabular-nums leading-none">
                                            {{ number_format($serapan, 1, ',', '.') }}%
                                        </span>
                                        <span class="text-[11px] font-semibold text-slate-500 mt-1">Dana Terserap</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-center gap-4 mt-3 text-[11px] font-semibold text-slate-600">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#0E8A4E]"></span>
                                        Dana Terpakai
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#E2E8F0]"></span>
                                        Sisa Dana
                                    </span>
                                </div>
                            </div>

                            {{-- Angka Pagu, Terpakai, Sisa --}}
                            <div class="space-y-2">
                                <div class="bg-white rounded-xl px-4 py-2.5 flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-500">Pagu Awal</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-slate-900 tabular-nums">
                                        Rp {{ number_format($pagu, 0, ',', '.') }}
                                    </span>
                                </div>
                                @if((float) ($item->computed_realokasi_neto ?? 0) !== 0.0)
                                    @php $netoModal = (float) $item->computed_realokasi_neto; @endphp
                                    <div class="bg-white rounded-xl px-4 py-2.5 flex items-center justify-between gap-2">
                                        <span class="text-xs font-medium text-slate-500">Penyesuaian Realokasi</span>
                                        <span class="text-xs sm:text-sm font-extrabold {{ $netoModal > 0 ? 'text-[#0E8A4E]' : 'text-rose-600' }} tabular-nums">
                                            {{ $netoModal > 0 ? '+' : '-' }}Rp {{ number_format(abs($netoModal), 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                                <div class="bg-white rounded-xl px-4 py-2.5 flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-500">Dana Terpakai</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-[#0E8A4E] tabular-nums">
                                        Rp {{ number_format($terpakai, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="bg-white rounded-xl px-4 py-2.5 flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-500">Sisa Dana</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-slate-900 tabular-nums">
                                        Rp {{ number_format($sisa, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            @if($item->status_key === 'dibekukan')
                                <p class="text-[11px] text-rose-600 font-medium leading-relaxed">
                                    Sisa dana dibekukan karena serapan belum mencapai 50% pada batas evaluasi 6 bulan.
                                </p>
                            @elseif($item->status_key === 'percepatan')
                                <p class="text-[11px] text-amber-700 font-medium leading-relaxed">
                                    Serapan masih di bawah 50%. Perlu percepatan kegiatan sebelum evaluasi 6 bulan berakhir.
                                </p>
                            @else
                                <p class="text-[11px] text-[#0E8A4E] font-medium leading-relaxed">
                                    Serapan sudah memenuhi standar minimal 50% (Aman).
                                </p>
                            @endif
                        </div>

                        {{-- Sisi Kanan Modal: Daftar "Dana Dipakai Untuk Apa Saja?" --}}
                        <div class="md:col-span-7 space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-extrabold text-slate-900">Dana Dipakai Untuk Apa Saja?</h4>
                                <span class="text-xs font-semibold text-slate-400">{{ $jumlahKegiatan }} kegiatan</span>
                            </div>

                            @forelse($item->kegiatan_tercatat as $kegiatan)
                                @php
                                    $lpj = $kegiatan->lpj;
                                    $lpjValid = $lpj !== null && $lpj->status_lpj === 'valid';
                                    $nominalDigunakan = $lpjValid
                                        ? (float) $lpj->total_realisasi
                                        : (float) ($kegiatan->pencairan->nominal_cair ?? $kegiatan->nominal_pengajuan);
                                @endphp
                                <div class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 space-y-3 shadow-xs">
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                        <div class="space-y-1">
                                            <h5 class="text-sm sm:text-[15px] font-extrabold text-slate-900 leading-snug">
                                                {{ $kegiatan->judul_kegiatan }}
                                            </h5>
                                            <div class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                                                <span class="material-symbols-outlined text-sm text-[#0E8A4E]">event</span>
                                                <span>Tanggal Pelaksanaan: {{ $kegiatan->tanggal_kegiatan->translatedFormat('d F Y') }}</span>
                                            </div>
                                        </div>

                                        @if($lpjValid)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold shrink-0 self-start">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#0E8A4E]"></span>
                                                LPJ Terverifikasi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold shrink-0 self-start">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                LPJ Dalam Proses
                                            </span>
                                        @endif
                                    </div>

                                    @if($kegiatan->deskripsi)
                                        <p class="text-xs text-slate-500 leading-relaxed">{{ $kegiatan->deskripsi }}</p>
                                    @endif

                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
                                        <div>
                                            <span class="text-[11px] font-medium text-slate-400 block">Nominal Dana yang Digunakan</span>
                                            <span class="text-base font-extrabold text-slate-900 tabular-nums">
                                                Rp {{ number_format($nominalDigunakan, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        @if($lpjValid)
                                            <a
                                                href="{{ route('public.lpj.file', $lpj) }}"
                                                target="_blank"
                                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald transition-all"
                                            >
                                                <span class="material-symbols-outlined text-base">description</span>
                                                <span>Lihat Ringkasan LPJ</span>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#F3F5F7] text-slate-500 text-xs font-semibold">
                                                <span class="material-symbols-outlined text-base">hourglass_top</span>
                                                <span>Menunggu Validasi LPJ</span>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-2xl bg-[#F3F5F7] p-8 text-center space-y-2">
                                    <div class="w-12 h-12 rounded-full bg-white text-slate-400 flex items-center justify-center mx-auto">
                                        <span class="material-symbols-outlined text-2xl">event_note</span>
                                    </div>
                                    <p class="text-sm font-bold text-slate-700">Belum Ada Kegiatan yang Menggunakan Dana</p>
                                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                                        Ormawa ini belum mencairkan dana kegiatan pada periode {{ $item->periode }}. Seluruh pagu sebesar Rp {{ number_format($pagu, 0, ',', '.') }} masih utuh.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </template>
            @empty
                <div class="rounded-2xl bg-[#F3F5F7] p-12 text-center">
                    <p class="text-sm font-semibold text-slate-500">Belum ada data Ormawa untuk periode {{ $selectedPeriode }}.</p>
                </div>
            @endforelse

            {{-- Empty State Hasil Pencarian --}}
            <div id="empty-search-state" class="hidden rounded-2xl bg-[#F3F5F7] p-10 text-center space-y-2">
                <div class="w-12 h-12 rounded-full bg-white text-slate-400 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-2xl">search_off</span>
                </div>
                <p class="text-sm font-bold text-slate-700">Ormawa tidak ditemukan</p>
                <p class="text-xs text-slate-500">Coba kata kunci lain atau pilih tab kategori "Semua".</p>
            </div>
        </div>
    </section>
</div>

{{-- Modal Interaktif: Grafik Serapan & Rincian Kegiatan Ormawa --}}
<div
    id="ormawa-detail-modal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-ormawa-title"
>
    <div class="bg-white rounded-3xl shadow-card-hover w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
        {{-- Modal Header --}}
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E8A4E] block">Rincian Transparansi Dana</span>
                <h3 id="modal-ormawa-title" class="text-lg sm:text-xl font-extrabold text-slate-900 mt-0.5"></h3>
            </div>
            <button
                type="button"
                onclick="closeOrmawaModal()"
                aria-label="Tutup modal"
                class="w-9 h-9 rounded-full bg-[#F3F5F7] hover:bg-slate-200 text-slate-600 flex items-center justify-center transition-colors shrink-0"
            >
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        {{-- Modal Body (Scrollable) --}}
        <div id="modal-ormawa-body" class="p-6 overflow-y-auto flex-1"></div>

        {{-- Modal Footer --}}
        <div class="px-6 py-4 border-t border-slate-100 bg-[#FAFBFD] flex justify-end shrink-0">
            <button
                type="button"
                onclick="closeOrmawaModal()"
                class="px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors"
            >
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const categorySummaries = @json($categorySummaries);
    const defaultKegiatanCaption = @json($jumlahKegiatanValid . ' LPJ Valid');

    const searchInput = document.getElementById('ormawa-search-input');
    const clearBtn = document.getElementById('clear-search-btn');
    const tabButtons = document.querySelectorAll('#kategori-tabs .kategori-tab');
    const rows = document.querySelectorAll('.ormawa-row');
    const countLabel = document.getElementById('visible-ormawa-count');
    const emptyState = document.getElementById('empty-search-state');
    const modal = document.getElementById('ormawa-detail-modal');
    const modalTitle = document.getElementById('modal-ormawa-title');
    const modalBody = document.getElementById('modal-ormawa-body');

    const summaryScopeEl = document.getElementById('summary-donut-scope');
    const summaryNominalEl = document.getElementById('summary-terpakai-nominal');
    const summaryPercentEl = document.getElementById('summary-donut-percent');
    const summaryBarEl = document.getElementById('summary-progress-bar');
    const summaryCaptionEl = document.getElementById('summary-progress-caption');

    let activeCategory = 'all';
    let summaryDonutChart = null;
    let modalDonutChart = null;

    function formatRupiah(value) {
        return 'Rp ' + Math.round(Number(value || 0)).toLocaleString('id-ID');
    }

    function formatPercent(value) {
        return Number(value || 0).toFixed(1).replace('.', ',') + '%';
    }

    /**
     * Helper Chart.js Donut (cutout 72%, sudut membulat, 2 warna ramah awam).
     */
    function createSerapanDonut(canvas, terpakai, sisa) {
        if (!canvas || typeof Chart === 'undefined') return null;

        const used = Math.max(0, Number(terpakai || 0));
        const remaining = Math.max(0, Number(sisa || 0));
        const hasBothSegments = used > 0 && remaining > 0;
        const chartData = (used === 0 && remaining === 0) ? [0, 1] : [used, remaining];

        return new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: ['Dana Terpakai', 'Sisa Dana'],
                datasets: [{
                    data: chartData,
                    backgroundColor: ['#0E8A4E', '#E2E8F0'],
                    hoverBackgroundColor: ['#0B703F', '#CBD5E1'],
                    borderWidth: 0,
                    borderRadius: hasBothSegments ? 10 : 0,
                    spacing: hasBothSegments ? 2 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '72%',
                rotation: -90,
                animation: {
                    duration: 450,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleFont: { family: 'Plus Jakarta Sans', weight: '700', size: 12 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        padding: 10,
                        cornerRadius: 12,
                        displayColors: true,
                        callbacks: {
                            label: (ctx) => {
                                const nominal = ctx.dataIndex === 0 ? used : remaining;
                                return ` ${ctx.label}: ${formatRupiah(nominal)}`;
                            },
                        },
                    },
                },
            },
        });
    }

    function renderSummaryDonut(categoryKey) {
        const summary = categorySummaries[categoryKey] || categorySummaries.all;
        if (!summary) return;

        if (summaryScopeEl) {
            summaryScopeEl.textContent = summary.label;
        }
        if (summaryNominalEl) {
            summaryNominalEl.textContent = formatRupiah(summary.terpakai);
        }
        if (summaryPercentEl) {
            summaryPercentEl.textContent = formatPercent(summary.persentase);
        }
        if (summaryBarEl) {
            summaryBarEl.style.width = Math.min(100, Number(summary.persentase || 0)) + '%';
        }
        if (summaryCaptionEl) {
            summaryCaptionEl.textContent = categoryKey === 'all'
                ? defaultKegiatanCaption
                : `Dari total pagu ${formatRupiah(summary.pagu)} (${summary.count} Ormawa)`;
        }

        const summaryCanvas = document.getElementById('summaryDonutChart');
        if (!summaryCanvas) return;

        if (summaryDonutChart) {
            summaryDonutChart.destroy();
            summaryDonutChart = null;
        }

        summaryDonutChart = createSerapanDonut(summaryCanvas, summary.terpakai, summary.sisa);
    }

    function applyFilters() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        if (clearBtn) {
            clearBtn.classList.toggle('hidden', keyword.length === 0);
        }

        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesCategory = activeCategory === 'all' || row.dataset.group === activeCategory;
            const matchesKeyword = keyword === '' || (row.dataset.name || '').includes(keyword);
            const show = matchesCategory && matchesKeyword;

            row.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        if (countLabel) {
            countLabel.textContent = String(visibleCount);
        }
        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        }
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeCategory = btn.dataset.filter || 'all';

            tabButtons.forEach((b) => {
                b.classList.remove('bg-[#0E8A4E]', 'text-white');
                b.classList.add('text-slate-600');
            });

            btn.classList.remove('text-slate-600');
            btn.classList.add('bg-[#0E8A4E]', 'text-white');

            applyFilters();
            renderSummaryDonut(activeCategory);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            applyFilters();
        });
    }

    window.openOrmawaModal = function (rowElement) {
        if (!rowElement || !modal || !modalBody || !modalTitle) return;

        const templateId = rowElement.dataset.modalId;
        const title = rowElement.dataset.modalTitle || '';
        const terpakai = Number(rowElement.dataset.terpakai || 0);
        const sisa = Number(rowElement.dataset.sisa || 0);

        const template = document.getElementById(templateId);
        if (!template) return;

        // Destroy instance Chart.js modal sebelumnya agar tidak menumpuk/error
        if (modalDonutChart) {
            modalDonutChart.destroy();
            modalDonutChart = null;
        }

        modalTitle.textContent = title;
        modalBody.innerHTML = '';
        modalBody.appendChild(template.content.cloneNode(true));
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        // Render Donut Chart baru khusus untuk Ormawa yang diklik
        const modalCanvas = modalBody.querySelector('#modalOrmawaDonutChart');
        if (modalCanvas) {
            modalDonutChart = createSerapanDonut(modalCanvas, terpakai, sisa);
        }
    };

    window.closeOrmawaModal = function () {
        if (modalDonutChart) {
            modalDonutChart.destroy();
            modalDonutChart = null;
        }
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                window.closeOrmawaModal();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            window.closeOrmawaModal();
        }
    });

    // Inisialisasi Donut Chart Ringkasan Atas
    renderSummaryDonut('all');

    if (searchInput && searchInput.value.trim() !== '') {
        applyFilters();
    }
});
</script>
@endpush
