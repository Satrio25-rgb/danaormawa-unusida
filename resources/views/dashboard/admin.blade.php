@extends('layouts.app', ['title' => 'Dashboard Internal - DanaOrmawa UNUSIDA', 'pageTitle' => 'Beranda'])

@push('vendor-scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
@endpush

@section('content')
@php
    $persenGlobal = $stats['total_pagu'] > 0 ? round(($stats['total_terpakai'] / $stats['total_pagu']) * 100, 1) : 0.0;
    $canVerify = $user->hasRole('kemahasiswaan', 'keuangan');
    $canRealokasi = $user->hasRole('dpm', 'kemahasiswaan', 'keuangan');
    $saldoAktif = (float) ($stats['total_saldo_aktif'] ?? max(0.0, $stats['total_saldo'] - $stats['total_dana_beku']));
    $isArsip = ! empty($isArsipPeriode);
@endphp

<div class="flex flex-col gap-6">
    {{-- Greeting & Period Selector --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900 leading-tight">
                Selamat Datang, <span class="text-slate-400 font-semibold">{{ $user->nama }}</span>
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

    {{-- TOP 3-COLUMN BENTO GRID (Tanpa Duplikasi Data & Grafik Rumit) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {{-- KOLOM KIRI: Kartu Anggaran Kampus + 3 Kotak Antrean Tugas Klik Langsung --}}
        <div class="lg:col-span-4 flex flex-col gap-5">
            <div class="fintech-card p-5 flex flex-col gap-4 flex-1">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Kartu Anggaran Kampus</h2>
                    <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold uppercase">{{ $user->role }}</span>
                </div>

                <div class="emerald-virtual-card rounded-[20px] p-6 text-white shadow-emerald flex-1 flex flex-col justify-between min-h-[205px]">
                    <div class="relative z-10 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-full bg-white/15 backdrop-blur-md flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">account_balance</span>
                            </span>
                            <span class="text-xs font-semibold text-white/85">Saldo Tersedia</span>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white/15 backdrop-blur-md text-[10px] font-extrabold tracking-widest uppercase">
                            {{ $selectedPeriode }}
                        </span>
                    </div>

                    <div class="relative z-10 my-5">
                        <div class="text-[28px] sm:text-[32px] font-extrabold tracking-tight tabular-nums leading-none">
                            Rp {{ number_format($stats['total_saldo'], 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="relative z-10 flex items-end justify-between gap-2 pt-3 border-t border-white/15">
                        <div>
                            <span class="text-[10px] uppercase tracking-wider text-white/65 block">Total Pagu</span>
                            <span class="text-sm font-bold tabular-nums">Rp {{ number_format($stats['total_pagu'], 0, ',', '.') }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] uppercase tracking-wider text-white/65 block">Dana Beku</span>
                            <span class="text-xs font-bold tabular-nums text-[#FDE68A]">Rp {{ number_format($stats['total_dana_beku'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3 Kotak Ringkasan Antrean Tugas (Bisa Diklik Langsung ke Halaman Verifikasi) --}}
            <div class="fintech-card p-4">
                <div class="grid grid-cols-3 gap-2.5 text-center">
                    <a href="{{ $canVerify ? route('verifikasi.index', ['tab' => 'proposal']) : route('proposal.index', ['status' => 'diajukan', 'periode' => $selectedPeriode]) }}"
                       class="p-3 rounded-2xl bg-[#F3F5F7] hover:bg-[#E7F5EE] transition-colors group">
                        <span class="text-xl font-extrabold text-slate-900 group-hover:text-[#0E8A4E] block tabular-nums">{{ $stats['count_proposal_masuk'] }}</span>
                        <span class="text-[11px] font-bold text-slate-500 group-hover:text-[#0E8A4E] mt-0.5 block">Proposal Masuk</span>
                    </a>
                    <a href="{{ $canVerify ? route('verifikasi.index', ['tab' => 'pencairan']) : route('proposal.index', ['status' => 'disetujui', 'periode' => $selectedPeriode]) }}"
                       class="p-3 rounded-2xl bg-[#F3F5F7] hover:bg-[#E7F5EE] transition-colors group">
                        <span class="text-xl font-extrabold text-[#0E8A4E] block tabular-nums">{{ $stats['count_siap_cair'] }}</span>
                        <span class="text-[11px] font-bold text-slate-500 group-hover:text-[#0E8A4E] mt-0.5 block">Siap Cair</span>
                    </a>
                    <a href="{{ $canVerify ? route('verifikasi.index', ['tab' => 'lpj']) : route('lpj.index', ['periode' => $selectedPeriode]) }}"
                       class="p-3 rounded-2xl bg-[#F3F5F7] hover:bg-amber-50 transition-colors group">
                        <span class="text-xl font-extrabold text-amber-600 block tabular-nums">{{ $stats['count_lpj_review'] }}</span>
                        <span class="text-[11px] font-bold text-slate-500 group-hover:text-amber-700 mt-0.5 block">Audit LPJ</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- KOLOM TENGAH: 1 Grafik Bulat (Proporsi Anggaran Kampus) --}}
        <div class="lg:col-span-4 fintech-card p-6 flex flex-col justify-between gap-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-slate-900">Proporsi Anggaran Kampus</h2>
                <span class="px-2.5 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold shrink-0">{{ $anggarans->count() }} Ormawa</span>
            </div>

            <div class="flex flex-col items-center justify-center my-auto">
                <div class="relative w-48 h-48 flex items-center justify-center">
                    <canvas id="adminProporsiDonutChart" aria-label="Grafik bulat proporsi anggaran kampus"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-3xl font-extrabold text-slate-900 tabular-nums leading-none">
                            {{ number_format($persenGlobal, 1, ',', '.') }}%
                        </span>
                        <span class="text-[11px] font-semibold text-slate-400 mt-1">Terserap</span>
                    </div>
                </div>
            </div>

            {{-- Rincian 3 Segmen Warna --}}
            <div class="space-y-2 pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between text-xs px-1">
                    <span class="inline-flex items-center gap-2 font-semibold text-slate-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0E8A4E]"></span>
                        Dana Terpakai
                    </span>
                    <span class="font-extrabold text-[#0E8A4E] tabular-nums">Rp {{ number_format($stats['total_terpakai'], 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-xs px-1">
                    <span class="inline-flex items-center gap-2 font-semibold text-slate-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E2E8F0]"></span>
                        Saldo Tersedia
                    </span>
                    <span class="font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($saldoAktif, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-xs px-1">
                    <span class="inline-flex items-center gap-2 font-semibold text-slate-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FB7185]"></span>
                        Dana Beku
                    </span>
                    <span class="font-extrabold text-rose-600 tabular-nums">Rp {{ number_format($stats['total_dana_beku'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Sisa Waktu Evaluasi 6 Bulan + Aksi Cepat + Notifikasi Singkat --}}
        <div class="lg:col-span-4 fintech-card p-6 flex flex-col justify-between gap-5">
            {{-- Sisa Waktu Evaluasi 6 Bulan --}}
            <div class="space-y-4">
                <div class="p-4 rounded-2xl bg-[#F3F5F7] flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 block">Sisa Waktu Evaluasi 6 Bulan</span>
                        <div class="text-2xl font-extrabold {{ $minSisaHari <= 30 ? 'text-rose-600' : 'text-slate-900' }} mt-1 tabular-nums leading-none">
                            {{ $minSisaHari > 0 ? $minSisaHari.' Hari Lagi' : 'Masa Evaluasi' }}
                        </div>
                        <div class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 mt-2">
                            <span class="material-symbols-outlined text-sm text-[#0E8A4E]">event</span>
                            <span>Batas: <strong class="text-slate-700">{{ $batasEvaluasiTerdekat?->translatedFormat('d M Y') ?? '-' }}</strong></span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl {{ $minSisaHari <= 30 ? 'bg-rose-100 text-rose-600' : 'bg-white text-[#0E8A4E] shadow-xs' }} flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">hourglass_bottom</span>
                    </div>
                </div>

                {{-- Tombol Aksi Cepat Sesuai Role (Disembunyikan di Mode Arsip) --}}
                @if($isArsip)
                    <div class="py-2.5 px-4 rounded-full bg-[#F3F5F7] text-slate-500 text-xs font-bold flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-base">inventory_2</span>
                        <span>Mode Arsip (Hanya Baca)</span>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @if($canVerify)
                            <a href="{{ route('verifikasi.index') }}" class="py-2.5 px-4 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald flex items-center justify-center gap-1.5 transition-all">
                                <span>Proses Verifikasi</span>
                                <span class="material-symbols-outlined text-base">north_east</span>
                            </a>
                            <a href="{{ route('realokasi.index') }}" class="py-2.5 px-4 rounded-full bg-[#EEF1F4] hover:bg-slate-200/80 text-slate-800 text-xs font-bold flex items-center justify-center gap-1.5 transition-all">
                                <span>Realokasi ({{ $stats['count_realokasi_pending'] }})</span>
                                <span class="material-symbols-outlined text-base">swap_horiz</span>
                            </a>
                        @elseif($canRealokasi)
                            <a href="{{ route('realokasi.index') }}" class="sm:col-span-2 py-2.5 px-4 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald flex items-center justify-center gap-1.5 transition-all">
                                <span>Kelola Realokasi ({{ $stats['count_realokasi_pending'] }})</span>
                                <span class="material-symbols-outlined text-base">swap_horiz</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Notifikasi Terbaru Singkat --}}
            <div class="pt-4 border-t border-slate-100 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Notifikasi Terbaru</h2>
                    <a href="{{ route('notifikasi.index') }}" class="text-xs font-bold text-[#0E8A4E] hover:underline">Semua</a>
                </div>

                <div class="space-y-2">
                    @forelse($notifikasis->take(3) as $notif)
                        <div class="p-3 rounded-2xl {{ $notif->status_baca ? 'bg-[#F8FAFB]' : 'bg-[#F3F7F5] ring-1 ring-[#0E8A4E]/15' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 truncate">{{ $notif->judul }}</span>
                                <span class="text-[10px] font-medium text-slate-400 shrink-0">{{ $notif->created_at->diffForHumans(null, true) }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $notif->pesan }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-2">Belum ada notifikasi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- BOTTOM FULL-WIDTH CARD: Aktivitas Proposal Terbaru --}}
    <section class="fintech-card p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5">
            <h2 class="text-base font-extrabold text-slate-900">Aktivitas Proposal Terbaru</h2>
            <a href="{{ route('proposal.index', ['periode' => $selectedPeriode]) }}" class="px-4 py-2 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-bold text-slate-600 transition-colors self-start sm:self-auto">
                Lihat Semua
            </a>
        </div>

        <div class="overflow-x-auto -mx-2 px-2">
            <table class="tabel-kartu w-full text-left border-separate border-spacing-y-1.5">
                <thead>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="pb-2 pl-3">Kegiatan &amp; Ormawa</th>
                        <th class="pb-2 px-3">Tanggal</th>
                        <th class="pb-2 px-3">Status</th>
                        <th class="pb-2 pr-3 text-right">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($recentProposals as $prop)
                        <tr class="hover:bg-[#F7F9FA] transition-colors">
                            <td class="py-3.5 pl-3 pr-3 rounded-l-2xl">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-xs font-extrabold flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($prop->ormawa->nama_ormawa, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 text-[13.5px]">{{ $prop->judul_kegiatan }}</div>
                                        <div class="text-xs text-slate-400 mt-0.5">{{ $prop->ormawa->nama_ormawa }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Tanggal" class="py-3.5 px-3 text-xs font-medium text-slate-500 whitespace-nowrap">
                                {{ $prop->tanggal_kegiatan->translatedFormat('d M Y') }}
                            </td>
                            <td data-label="Status" class="py-3.5 px-3 whitespace-nowrap">
                                <x-status-badge :status="$prop->status_proposal" variant="minimal" />
                            </td>
                            <td data-label="Nominal" class="py-3.5 pr-3 pl-3 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap rounded-r-2xl text-[13.5px]">
                                Rp {{ number_format((float) $prop->nominal_pengajuan, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-sm text-slate-400">Belum ada aktivitas proposal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('adminProporsiDonutChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const terpakai = Math.max(0, Number(@json((float) $stats['total_terpakai'])));
    const saldoAktif = Math.max(0, Number(@json($saldoAktif)));
    const danaBeku = Math.max(0, Number(@json((float) $stats['total_dana_beku'])));

    const activeSegments = [terpakai, saldoAktif, danaBeku].filter(v => v > 0).length;
    const rawValues = [terpakai, saldoAktif, danaBeku];
    const chartData = activeSegments === 0 ? [0, 1, 0] : rawValues;

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: ['Dana Terpakai', 'Saldo Tersedia', 'Dana Beku'],
            datasets: [{
                data: chartData,
                backgroundColor: ['#0E8A4E', '#E2E8F0', '#FB7185'],
                hoverBackgroundColor: ['#0B703F', '#CBD5E1', '#F43F5E'],
                borderWidth: 0,
                borderRadius: activeSegments > 1 ? 10 : 0,
                spacing: activeSegments > 1 ? 2 : 0,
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
                            const val = rawValues[ctx.dataIndex] ?? 0;
                            return ` ${ctx.label}: Rp ${Math.round(val).toLocaleString('id-ID')}`;
                        },
                    },
                },
            },
        },
    });
});
</script>
@endpush
