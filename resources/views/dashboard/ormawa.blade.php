@extends('layouts.app', ['title' => 'Dashboard Ormawa - DanaOrmawa UNUSIDA', 'pageTitle' => 'Beranda Ormawa'])

@push('vendor-scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
@endpush

@section('content')
@php
    $displayOrmawa = $user->ormawa?->nama_ormawa ?? $user->nama;
    $saldoTersedia = (float) ($anggaran?->saldo_tersedia ?? 0);
    $paguAwal = (float) ($anggaran?->pagu_anggaran ?? 0);
    $isFrozen = $anggaran?->status_anggaran === 'dibekukan';
    $isArsip = ! empty($isArsipPeriode) || ($anggaran?->isSelesai() ?? false);
    $targetMinimalRp = $paguAwal * 0.5;
    $kekuranganTarget = max(0.0, $targetMinimalRp - (float) $danaTerpakai);
@endphp

<div class="flex flex-col gap-6">
    {{-- Greeting & Period Selector Only (Tanpa Duplikasi Tombol Aksi) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900 leading-tight">
                Selamat Datang, <span class="text-slate-400 font-semibold">{{ $displayOrmawa }}</span>
            </h1>
            @if($isArsip)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-200/80 text-slate-700 text-xs font-bold">
                    <span class="material-symbols-outlined text-sm">inventory_2</span>
                    <span>Mode Arsip (Hanya Baca)</span>
                </span>
            @endif
        </div>

        <form action="{{ route('dashboard') }}" method="GET" class="shrink-0">
            <div class="inline-flex items-center gap-2 bg-white rounded-full shadow-pill pl-4 pr-3 py-2.5">
                <span class="material-symbols-outlined text-[18px] text-[#0E8A4E]">calendar_today</span>
                <select name="periode" onchange="this.form.submit()" aria-label="Pilih Periode" class="bg-transparent text-xs font-bold text-slate-700 focus:outline-none cursor-pointer pr-1">
                    @forelse($periodes as $periode)
                        <option value="{{ $periode }}" @selected($selectedPeriode === $periode)>Periode {{ $periode }}</option>
                    @empty
                        <option value="{{ $selectedPeriode }}">Periode {{ $selectedPeriode }}</option>
                    @endforelse
                </select>
            </div>
        </form>
    </div>

    {{-- Banner Peringatan 1 Baris Padat (Disembunyikan di Mode Arsip) --}}
    @if(! $isArsip && $anggaran && $isFrozen)
        <div class="fintech-card px-5 py-3.5 flex items-center gap-3 border-l-4 border-rose-500">
            <span class="material-symbols-outlined text-xl text-rose-600 shrink-0">ac_unit</span>
            <p class="text-xs sm:text-sm font-semibold text-slate-700">
                Dana dibekukan (serapan {{ number_format($persentaseSerapan, 1, ',', '.') }}%) &mdash; sisa saldo <strong class="text-rose-600 tabular-nums">Rp {{ number_format($saldoTersedia, 0, ',', '.') }}</strong> masuk realokasi DPM.
            </p>
        </div>
    @elseif(! $isArsip && $anggaran && $persentaseSerapan < 50)
        <div class="fintech-card px-5 py-3.5 flex items-center gap-3 border-l-4 border-amber-400">
            <span class="material-symbols-outlined text-xl text-amber-600 shrink-0">warning</span>
            <p class="text-xs sm:text-sm font-semibold text-slate-700">
                Serapan {{ number_format($persentaseSerapan, 1, ',', '.') }}% &mdash; kurang <strong class="text-amber-700 tabular-nums">Rp {{ number_format($kekuranganTarget, 0, ',', '.') }}</strong> untuk mencapai target 50% sebelum <strong class="text-slate-900">{{ $batasEvaluasi?->translatedFormat('d M Y') ?? '-' }}</strong>.
            </p>
        </div>
    @endif

    {{-- TOP BENTO GRID ROW (3 Kartu Bersih & Proporsional) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {{-- Kolom Kiri: Kartu Anggaran Ormawa (Tanpa Duplikasi Card Kecil Dana Terserap) --}}
        <div class="lg:col-span-4 fintech-card p-6 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-slate-900">Kartu Anggaran</h2>
                @if($anggaran)
                    <x-status-badge :status="$anggaran->status_anggaran" type="anggaran" />
                @endif
            </div>

            <div class="emerald-virtual-card rounded-[22px] p-6 text-white shadow-emerald flex-1 flex flex-col justify-between min-h-[240px]">
                <div class="relative z-10 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-full bg-white/15 backdrop-blur-md flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                        </span>
                        <span class="text-xs font-semibold text-white/85">Saldo Tersedia</span>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/15 backdrop-blur-md text-[10px] font-extrabold tracking-widest uppercase text-white">
                        {{ $anggaran?->kategori?->nama_kategori ?? 'ORMAWA' }}
                    </span>
                </div>

                <div class="relative z-10 my-6">
                    <div class="text-3xl sm:text-[34px] font-extrabold tracking-tight tabular-nums leading-none">
                        Rp {{ number_format($saldoTersedia, 0, ',', '.') }}
                    </div>
                </div>

                <div class="relative z-10 flex items-end justify-between gap-2 pt-4 border-t border-white/15">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-white/65 block">Pagu Awal</span>
                        <span class="text-sm font-bold tabular-nums">Rp {{ number_format($paguAwal, 0, ',', '.') }}</span>
                        @if((float) ($realokasiNeto ?? 0) !== 0.0)
                            @php $netoCard = (float) $realokasiNeto; @endphp
                            <span class="block text-[10px] font-bold {{ $netoCard > 0 ? 'text-[#B8E6CE]' : 'text-[#FDE68A]' }} tabular-nums mt-0.5">
                                {{ $netoCard > 0 ? '+' : '-' }}Rp {{ number_format(abs($netoCard), 0, ',', '.') }} realokasi
                            </span>
                        @endif
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] uppercase tracking-wider text-white/65 block">Periode</span>
                        <span class="text-xs font-bold">{{ $anggaran?->periode ?? $selectedPeriode }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Tengah: Donut Chart Serapan Khusus Ormawa --}}
        <div class="lg:col-span-4 fintech-card p-6 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-slate-900">Serapan Dana Ormawa</h2>
                @if($isFrozen)
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold shrink-0">Dibekukan</span>
                @elseif($persentaseSerapan >= 50)
                    <span class="px-2.5 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold shrink-0">Aman (&ge;50%)</span>
                @else
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold shrink-0">Target &ge;50%</span>
                @endif
            </div>

            <div class="flex flex-col items-center justify-center my-auto">
                <div class="relative w-44 h-44 flex items-center justify-center">
                    <canvas id="ormawaSerapanDonutChart" aria-label="Grafik bulat serapan dana {{ $displayOrmawa }}"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-3xl font-extrabold text-slate-900 tabular-nums leading-none">
                            {{ number_format($persentaseSerapan, 1, ',', '.') }}%
                        </span>
                        <span class="text-[11px] font-semibold text-slate-400 mt-1">Terserap</span>
                    </div>
                </div>

                <div class="flex items-center justify-center gap-5 mt-3 text-xs font-semibold text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0E8A4E]"></span>
                        Terpakai
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E2E8F0]"></span>
                        Sisa Saldo
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-slate-100">
                <div class="rounded-2xl bg-[#F8FAFB] px-3.5 py-2.5">
                    <span class="text-[11px] font-medium text-slate-400 block">Terpakai</span>
                    <span class="text-xs sm:text-sm font-extrabold text-[#0E8A4E] tabular-nums mt-0.5 block">
                        Rp {{ number_format($danaTerpakai, 0, ',', '.') }}
                    </span>
                </div>
                <div class="rounded-2xl bg-[#F8FAFB] px-3.5 py-2.5">
                    <span class="text-[11px] font-medium text-slate-400 block">Sisa Saldo</span>
                    <span class="text-xs sm:text-sm font-extrabold text-slate-900 tabular-nums mt-0.5 block">
                        Rp {{ number_format($saldoTersedia, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan Evaluasi + Tombol Aksi Utama Terpusat --}}
        <div class="lg:col-span-4 fintech-card p-6 flex flex-col justify-between gap-5">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Ringkasan Evaluasi</h2>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $isFrozen ? 'bg-rose-50 text-rose-600' : ($sisaHariEvaluasi <= 30 ? 'bg-rose-50 text-rose-600' : 'bg-[#E7F5EE] text-[#0E8A4E]') }}">
                        @if($isFrozen)
                            Dibekukan
                        @elseif($sisaHariEvaluasi > 0)
                            {{ $sisaHariEvaluasi <= 30 ? 'Segera Berakhir' : 'Aktif' }}
                        @else
                            Evaluasi Selesai
                        @endif
                    </span>
                </div>

                <div class="p-5 rounded-2xl bg-[#F3F5F7] flex items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 block">Sisa Waktu Evaluasi 6 Bulan</span>
                        <div class="text-3xl font-extrabold {{ $sisaHariEvaluasi <= 30 ? 'text-rose-600' : 'text-slate-900' }} mt-1.5 tabular-nums leading-none">
                            {{ $sisaHariEvaluasi > 0 ? $sisaHariEvaluasi.' Hari Lagi' : 'Terlewati' }}
                        </div>
                        <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 mt-2.5">
                            <span class="material-symbols-outlined text-sm text-[#0E8A4E]">event</span>
                            <span>Batas: <strong class="text-slate-700">{{ $batasEvaluasi?->translatedFormat('d M Y') ?? '-' }}</strong></span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl {{ $sisaHariEvaluasi <= 30 ? 'bg-rose-100 text-rose-600' : 'bg-white text-[#0E8A4E] shadow-xs' }} flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">hourglass_bottom</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 pt-3 border-t border-slate-100">
                @if($isArsip)
                    <div class="w-full py-3 px-4 rounded-full bg-[#F3F5F7] text-slate-500 text-xs font-bold flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base">inventory_2</span>
                        <span>Mode Arsip (Hanya Baca)</span>
                    </div>
                @else
                    @if($anggaran && ! $isFrozen)
                        <a href="{{ route('proposal.create') }}" class="w-full py-3 px-4 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald flex items-center justify-center gap-2 transition-all">
                            <span>Ajukan Proposal</span>
                            <span class="material-symbols-outlined text-base">north_east</span>
                        </a>
                    @else
                        <span class="w-full py-3 px-4 rounded-full bg-slate-100 text-slate-400 text-xs font-bold flex items-center justify-center gap-2 cursor-not-allowed">
                            <span>Pengajuan Dikunci</span>
                            <span class="material-symbols-outlined text-base">lock</span>
                        </span>
                    @endif

                    <a href="{{ $proposalButuhLpj ? route('lpj.create', $proposalButuhLpj) : route('lpj.index', ['periode' => $selectedPeriode]) }}" class="w-full py-3 px-4 rounded-full bg-[#EEF1F4] hover:bg-slate-200/80 text-slate-800 text-xs font-bold flex items-center justify-center gap-2 transition-all">
                        <span>Upload LPJ</span>
                        <span class="material-symbols-outlined text-base">south_west</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- BOTTOM BENTO GRID ROW: Riwayat Proposal & LPJ + Notifikasi Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-8 fintech-card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5">
                <h2 class="text-base font-extrabold text-slate-900">Riwayat Proposal &amp; LPJ</h2>

                <div class="flex items-center gap-2.5">
                    <div class="relative flex-1 sm:flex-none">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">search</span>
                        <input id="ormawaSearchInput" type="text" placeholder="Cari kegiatan..." class="w-full sm:w-48 pl-10 pr-4 py-2 rounded-full bg-[#F3F5F7] text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]/25"/>
                    </div>
                    <a href="{{ route('proposal.index', ['periode' => $selectedPeriode]) }}" class="px-4 py-2 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-bold text-slate-600 transition-colors whitespace-nowrap">
                        Lihat Semua
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto -mx-2 px-2">
                <table class="tabel-kartu w-full text-left border-separate border-spacing-y-1.5">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="pb-2 pl-3">Kegiatan</th>
                            <th class="pb-2 px-3">Tanggal</th>
                            <th class="pb-2 px-3">Status</th>
                            <th class="pb-2 px-3 text-right">Nominal (Rp)</th>
                            <th class="pb-2 pr-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="ormawaProposalBody" class="text-sm">
                        @forelse($proposals as $proposal)
                            @php
                                $iconName = match ($proposal->status_proposal) {
                                    'selesai' => 'verified',
                                    'dicairkan' => 'payments',
                                    'revisi' => 'edit_note',
                                    'disetujui' => 'task_alt',
                                    'ditolak' => 'cancel',
                                    'dibatalkan' => 'cancel',
                                    default => 'description',
                                };
                                $iconBg = match ($proposal->status_proposal) {
                                    'selesai', 'disetujui', 'dicairkan' => 'bg-[#E7F5EE] text-[#0E8A4E]',
                                    'revisi' => 'bg-amber-50 text-amber-600',
                                    'ditolak' => 'bg-rose-50 text-rose-600',
                                    'dibatalkan' => 'bg-slate-100 text-slate-500',
                                    default => 'bg-blue-50 text-blue-600',
                                };
                            @endphp
                            <tr class="group hover:bg-[#F7F9FA] transition-colors">
                                <td class="py-3.5 pl-3 pr-3 rounded-l-2xl">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-10 h-10 rounded-full {{ $iconBg }} flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[19px]">{{ $iconName }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 text-[13.5px] leading-snug">{{ $proposal->judul_kegiatan }}</div>
                                            @if($proposal->status_proposal === 'revisi' && $proposal->catatan_revisi)
                                                <div class="text-xs text-amber-600 font-medium mt-0.5">Revisi: "{{ $proposal->catatan_revisi }}"</div>
                                            @elseif($proposal->lpj?->status_lpj === 'revisi' && $proposal->lpj->catatan_verifikasi)
                                                <div class="text-xs text-amber-600 font-medium mt-0.5">Revisi LPJ: "{{ $proposal->lpj->catatan_verifikasi }}"</div>
                                            @elseif($proposal->lpj)
                                                <div class="text-[11px] text-slate-400 mt-0.5">LPJ: {{ strtoupper($proposal->lpj->status_lpj) }}</div>
                                            @endif
                                            <x-tenggat-lpj :proposal="$proposal" class="block text-[11px] mt-0.5" />
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Tanggal" class="py-3.5 px-3 text-xs font-medium text-slate-500 whitespace-nowrap">
                                    {{ $proposal->tanggal_kegiatan->translatedFormat('d M Y') }}
                                </td>
                                <td data-label="Status" class="py-3.5 px-3 whitespace-nowrap">
                                    <x-status-badge :status="$proposal->status_proposal" variant="minimal" />
                                </td>
                                <td data-label="Nominal" class="py-3.5 px-3 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap text-[13.5px]">
                                    Rp {{ number_format((float) $proposal->nominal_pengajuan, 0, ',', '.') }}
                                </td>
                                <td data-aksi class="py-3.5 pr-3 pl-2 text-right whitespace-nowrap rounded-r-2xl">
                                    @if(! $isArsip && $proposal->status_proposal === 'revisi')
                                        <a href="{{ route('proposal.edit', $proposal) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition-colors">
                                            <span class="material-symbols-outlined text-sm">edit</span>
                                            <span>Perbaiki</span>
                                        </a>
                                    @elseif($proposal->status_proposal === 'dicairkan' && (! $proposal->lpj || $proposal->lpj->status_lpj === 'revisi') && $proposal->lpjSudahBisaDiunggah())
                                        <a href="{{ route('lpj.create', $proposal) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold transition-colors">
                                            <span class="material-symbols-outlined text-sm">upload_file</span>
                                            <span>{{ $proposal->lpj ? 'Revisi LPJ' : 'Upload LPJ' }}</span>
                                        </a>
                                    @else
                                        <a href="{{ route('files.proposal', $proposal) }}" target="_blank" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-[#F3F5F7] hover:bg-slate-200/80 text-slate-700 text-xs font-semibold transition-colors">
                                            <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                                            <span>Berkas</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-400">
                                    Belum ada pengajuan proposal pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Kolom Kanan Bawah: Notifikasi Terbaru --}}
        <aside class="lg:col-span-4 fintech-card p-6 space-y-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-slate-900">Notifikasi Terbaru</h2>
                <a href="{{ route('notifikasi.index') }}" class="px-3.5 py-1.5 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-bold text-slate-600 transition-colors shrink-0">
                    Lihat Semua
                </a>
            </div>

            <div class="space-y-3">
                @forelse($notifikasis as $notif)
                    @php
                        $notifStyle = match ($notif->jenis) {
                            'peringatan' => ['icon' => 'warning', 'bg' => 'bg-rose-50 text-rose-600', 'tag' => 'Peringatan', 'tagBg' => 'bg-rose-50 text-rose-700'],
                            'revisi' => ['icon' => 'edit_note', 'bg' => 'bg-amber-50 text-amber-600', 'tag' => 'Revisi', 'tagBg' => 'bg-amber-50 text-amber-700'],
                            'persetujuan' => ['icon' => 'check_circle', 'bg' => 'bg-[#E7F5EE] text-[#0E8A4E]', 'tag' => 'Disetujui', 'tagBg' => 'bg-[#E7F5EE] text-[#0E8A4E]'],
                            default => ['icon' => 'notifications', 'bg' => 'bg-slate-100 text-slate-600', 'tag' => 'Info', 'tagBg' => 'bg-slate-100 text-slate-600'],
                        };
                    @endphp
                    <div class="p-4 rounded-2xl {{ $notif->status_baca ? 'bg-[#F8FAFB]' : 'bg-[#F3F7F5] ring-1 ring-[#0E8A4E]/15' }} hover:bg-[#F3F5F7] transition-colors">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl {{ $notifStyle['bg'] }} flex items-center justify-center shrink-0 mt-0.5">
                                <span class="material-symbols-outlined text-[18px]">{{ $notifStyle['icon'] }}</span>
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $notifStyle['tagBg'] }}">
                                        {{ $notifStyle['tag'] }}
                                    </span>
                                    <div class="inline-flex items-center gap-1.5 shrink-0">
                                        @if(! $notif->status_baca)
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#0E8A4E]"></span>
                                        @endif
                                        <span class="text-[10px] font-medium text-slate-400">{{ $notif->created_at->diffForHumans(null, true) }}</span>
                                    </div>
                                </div>
                                <h3 class="text-xs font-extrabold text-slate-900 leading-snug">{{ $notif->judul }}</h3>
                                <p class="text-[11px] text-slate-500 leading-relaxed">{{ $notif->pesan }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl bg-[#F8FAFB] p-8 text-center">
                        <p class="text-xs font-semibold text-slate-400">Belum ada notifikasi.</p>
                    </div>
                @endforelse
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const donutCanvas = document.getElementById('ormawaSerapanDonutChart');
    if (donutCanvas && typeof Chart !== 'undefined') {
        const danaTerpakai = Math.max(0, Number(@json((float) $danaTerpakai)));
        const sisaSaldo = Math.max(0, Number(@json($saldoTersedia)));
        const hasBothSegments = danaTerpakai > 0 && sisaSaldo > 0;
        const chartData = (danaTerpakai === 0 && sisaSaldo === 0) ? [0, 1] : [danaTerpakai, sisaSaldo];

        new Chart(donutCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Dana Terpakai', 'Sisa Saldo'],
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
                    duration: 500,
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
                                const nominal = ctx.dataIndex === 0 ? danaTerpakai : sisaSaldo;
                                return ` ${ctx.label}: Rp ${Math.round(nominal).toLocaleString('id-ID')}`;
                            },
                        },
                    },
                },
            },
        });
    }

    const input = document.getElementById('ormawaSearchInput');
    if (input) {
        input.addEventListener('input', (e) => {
            const q = e.target.value.toLowerCase();
            document.querySelectorAll('#ormawaProposalBody tr').forEach(tr => {
                tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush
