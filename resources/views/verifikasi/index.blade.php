@extends('layouts.app', ['title' => 'Verifikasi & Pencairan - DanaOrmawa UNU', 'pageTitle' => 'Verifikasi & Pencairan'])

@section('content')
@php $user = auth()->user(); @endphp
<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
            Verifikasi, <span class="text-slate-400 font-semibold">Pencairan &amp; LPJ</span>
        </h1>

        <div class="inline-flex items-center gap-2.5 bg-white rounded-full shadow-pill pl-2 pr-4 py-1.5 shrink-0 self-start sm:self-auto">
            <div class="w-8 h-8 rounded-full bg-[#E7F5EE] text-[#0E8A4E] flex items-center justify-center">
                <span class="material-symbols-outlined text-base">fact_check</span>
            </div>
            <span class="text-xs font-bold text-slate-800">{{ $user->nama }} ({{ ucfirst($user->role) }})</span>
        </div>
    </div>

    {{-- Pill Navigation Tabs + Search Bar Row --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 bg-white p-2 rounded-3xl sm:rounded-full shadow-pill w-full sm:w-fit max-w-full">
            <a href="{{ route('verifikasi.index', ['tab' => 'proposal']) }}"
               class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2 sm:px-4 py-2 rounded-full text-xs font-bold text-center transition-all sm:whitespace-nowrap {{ $tab === 'proposal' ? 'bg-[#0E8A4E] text-white shadow-sm' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-base hidden sm:inline">inbox</span>
                <span>Proposal Masuk</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'proposal' ? 'bg-white/20 text-white' : 'bg-[#F3F5F7] text-slate-600' }}">{{ $counts['proposal'] }}</span>
            </a>
            <a href="{{ route('verifikasi.index', ['tab' => 'pencairan']) }}"
               class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2 sm:px-4 py-2 rounded-full text-xs font-bold text-center transition-all sm:whitespace-nowrap {{ $tab === 'pencairan' ? 'bg-[#0E8A4E] text-white shadow-sm' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-base hidden sm:inline">payments</span>
                <span>Menunggu Pencairan</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'pencairan' ? 'bg-white/20 text-white' : 'bg-[#F3F5F7] text-slate-600' }}">{{ $counts['pencairan'] }}</span>
            </a>
            <a href="{{ route('verifikasi.index', ['tab' => 'lpj']) }}"
               class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2 sm:px-4 py-2 rounded-full text-xs font-bold text-center transition-all sm:whitespace-nowrap {{ $tab === 'lpj' ? 'bg-[#0E8A4E] text-white shadow-sm' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-base hidden sm:inline">receipt_long</span>
                <span>Verifikasi LPJ</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'lpj' ? 'bg-white/20 text-white' : 'bg-[#F3F5F7] text-slate-600' }}">{{ $counts['lpj'] }}</span>
            </a>
            <a href="{{ route('verifikasi.index', ['tab' => 'arsip']) }}"
               class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2 sm:px-4 py-2 rounded-full text-xs font-bold text-center transition-all sm:whitespace-nowrap {{ $tab === 'arsip' ? 'bg-[#0E8A4E] text-white shadow-sm' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-base hidden sm:inline">inventory_2</span>
                <span>Arsip</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'arsip' ? 'bg-white/20 text-white' : 'bg-[#F3F5F7] text-slate-600' }}">{{ $counts['arsip'] }}</span>
            </a>
        </div>

        <form action="{{ route('verifikasi.index') }}" method="GET" class="flex items-center gap-2 bg-white rounded-full shadow-pill p-1.5 pl-4 flex-1 max-w-md">
            <input type="hidden" name="tab" value="{{ $tab }}"/>
            <span class="material-symbols-outlined text-slate-400 text-lg">search</span>
            <input name="q" value="{{ $search }}" type="text" placeholder="Cari kegiatan atau Ormawa..." class="w-full bg-transparent text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none"/>
            <button type="submit" class="px-4 py-2 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold transition-colors shrink-0">Cari</button>
        </form>
    </div>

    {{-- Master-Detail Split Workspace --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- LEFT: Master Borderless Table --}}
        <div class="lg:col-span-7 fintech-card p-6">
            <div class="flex items-center justify-between pb-4 mb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#0E8A4E] text-lg">format_list_bulleted</span>
                    <span class="text-sm font-extrabold text-slate-900">
                        {{ $tab === 'lpj' ? 'Antrean Verifikasi LPJ & Nota' : 'Daftar Permohonan Dana' }}
                    </span>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#F3F5F7] text-xs font-bold text-slate-500">
                    {{ $tab === 'lpj' ? $lpjs->total() : $proposals->total() }} item
                </span>
            </div>

            <div class="overflow-x-auto -mx-2 px-2">
                <table class="tabel-kartu w-full text-left border-separate border-spacing-y-1.5">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="pb-2 pl-3">Ormawa &amp; Kegiatan</th>
                            <th class="pb-2 px-3">Tanggal</th>
                            <th class="pb-2 px-3">Status</th>
                            <th class="pb-2 pr-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        @if($tab === 'lpj')
                            @forelse($lpjs as $item)
                                @php $isSelected = $selectedLpj && $selectedLpj->id_lpj === $item->id_lpj; @endphp
                                <tr onclick="window.location='{{ route('verifikasi.index', ['tab' => 'lpj', 'selected' => $item->id_lpj, 'q' => $search, 'page' => $lpjs->currentPage()]) }}'"
                                    class="cursor-pointer transition-colors {{ $isSelected ? 'bg-[#E7F5EE]/75' : 'hover:bg-[#F7F9FA]' }}">
                                    <td class="py-3.5 pl-3 pr-3 rounded-l-2xl">
                                        <span class="text-[11px] font-bold text-[#0E8A4E] block">{{ $item->proposal->ormawa->nama_ormawa }}</span>
                                        <span class="font-bold text-slate-900 text-[13.5px] block leading-snug">{{ $item->proposal->judul_kegiatan }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $item->buktiNotas->count() }} bukti nota</span>
                                    </td>
                                    <td data-label="Tanggal" class="py-3.5 px-3 text-xs text-slate-500 whitespace-nowrap">
                                        {{ $item->tanggal_upload?->translatedFormat('d M Y') }}
                                    </td>
                                    <td data-label="Status" class="py-3.5 px-3 whitespace-nowrap">
                                        <x-status-badge :status="$item->status_lpj" type="lpj" variant="minimal" />
                                    </td>
                                    <td data-label="Nominal" class="py-3.5 pr-3 pl-3 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap rounded-r-2xl">
                                        Rp {{ number_format((float) $item->total_realisasi, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-12 text-center text-sm text-slate-400">Tidak ada LPJ menunggu verifikasi.</td></tr>
                            @endforelse
                        @else
                            @forelse($proposals as $item)
                                @php $isSelected = $selectedProposal && $selectedProposal->id_proposal === $item->id_proposal; @endphp
                                <tr onclick="window.location='{{ route('verifikasi.index', ['tab' => $tab, 'selected' => $item->id_proposal, 'q' => $search, 'page' => $proposals->currentPage()]) }}'"
                                    class="cursor-pointer transition-colors {{ $isSelected ? 'bg-[#E7F5EE]/75' : 'hover:bg-[#F7F9FA]' }}">
                                    <td class="py-3.5 pl-3 pr-3 rounded-l-2xl">
                                        <span class="text-[11px] font-bold text-[#0E8A4E] block">{{ $item->ormawa->nama_ormawa }}</span>
                                        <span class="font-bold text-slate-900 text-[13.5px] block leading-snug">{{ $item->judul_kegiatan }}</span>
                                        <span class="text-[11px] text-slate-400">PROP-{{ str_pad((string) $item->id_proposal, 4, '0', STR_PAD_LEFT) }}</span>
                                    </td>
                                    <td data-label="Tanggal" class="py-3.5 px-3 text-xs text-slate-500 whitespace-nowrap">
                                        {{ $item->tanggal_kegiatan->translatedFormat('d M Y') }}
                                    </td>
                                    <td data-label="Status" class="py-3.5 px-3 whitespace-nowrap">
                                        <x-status-badge :status="$item->status_proposal" variant="minimal" />
                                    </td>
                                    <td data-label="Nominal" class="py-3.5 pr-3 pl-3 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap rounded-r-2xl">
                                        Rp {{ number_format((float) $item->nominal_pengajuan, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-12 text-center text-sm text-slate-400">Tidak ada proposal pada tab ini.</td></tr>
                            @endforelse
                        @endif
                    </tbody>
                </table>
            </div>

            {{ ($tab === 'lpj' ? $lpjs : $proposals)->links('layouts.partials.pagination') }}
        </div>

        {{-- RIGHT: Pinned Detail & Action Panel --}}
        <div id="detail" class="lg:col-span-5 fintech-card p-6 lg:sticky lg:top-24 scroll-mt-24">
            @if($tab === 'lpj' && $selectedLpj)
                <div class="space-y-5">
                    <div class="pb-4 border-b border-slate-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold">LPJ-{{ str_pad((string) $selectedLpj->id_lpj, 4, '0', STR_PAD_LEFT) }}</span>
                            <x-status-badge :status="$selectedLpj->status_lpj" type="lpj" />
                        </div>
                        <h2 class="text-lg font-extrabold text-slate-900 leading-snug">{{ $selectedLpj->proposal->judul_kegiatan }}</h2>
                        <span class="text-xs text-slate-400 block mt-1">{{ $selectedLpj->proposal->ormawa->nama_ormawa }} &bull; Diunggah {{ $selectedLpj->tanggal_upload?->translatedFormat('d M Y H:i') }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-4 rounded-2xl bg-[#F3F5F7]">
                            <span class="text-[11px] font-bold uppercase text-slate-400 block">Dana Dicairkan</span>
                            <div class="text-base font-extrabold text-slate-900 tabular-nums mt-1">
                                Rp {{ number_format((float) ($selectedLpj->proposal->pencairan?->nominal_cair ?? $selectedLpj->proposal->nominal_pengajuan), 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#E7F5EE]">
                            <span class="text-[11px] font-bold uppercase text-[#0E8A4E] block">Total Realisasi LPJ</span>
                            <div class="text-base font-extrabold text-[#074D2A] tabular-nums mt-1">
                                Rp {{ number_format((float) $selectedLpj->total_realisasi, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    @php
                        $totalNota = (float) $selectedLpj->buktiNotas->sum('nominal_nota');
                        $notaTanpaNominal = $selectedLpj->buktiNotas->whereNull('nominal_nota')->count();
                        $selisihNota = round($totalNota - (float) $selectedLpj->total_realisasi, 2);
                    @endphp
                    <div class="p-3.5 rounded-2xl text-xs font-semibold {{ $selisihNota != 0 || $notaTanpaNominal > 0 ? 'bg-amber-50 text-amber-800' : 'bg-[#E7F5EE] text-[#074D2A]' }}">
                        Total nominal nota: <strong class="tabular-nums">Rp {{ number_format($totalNota, 0, ',', '.') }}</strong>.
                        @if($selisihNota != 0)
                            {{ $selisihNota < 0 ? 'Kurang' : 'Lebih' }} Rp {{ number_format(abs($selisihNota), 0, ',', '.') }} dari realisasi{{ $selisihNota > 0 && $selectedLpj->sisaDana() <= 0 ? ' (kelebihan di atas dana cair ditanggung Ormawa)' : '' }}.
                        @else
                            Sama dengan realisasi.
                        @endif
                        @if($notaTanpaNominal > 0)
                            {{ $notaTanpaNominal }} nota tanpa nominal, periksa berkasnya.
                        @endif
                    </div>

                    <div class="space-y-2.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Dokumen LPJ &amp; Bukti Nota</span>
                        <a href="{{ route('files.lpj', $selectedLpj) }}" target="_blank" class="p-3.5 rounded-2xl bg-[#F3F5F7] hover:bg-[#E7F5EE] flex items-center justify-between transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-full bg-white text-rose-500 flex items-center justify-center shrink-0 shadow-xs">
                                    <span class="material-symbols-outlined text-lg">picture_as_pdf</span>
                                </span>
                                <span class="text-xs font-bold text-slate-800 truncate">Dokumen_LPJ_Kegiatan.pdf</span>
                            </div>
                            <span class="text-[#0E8A4E] text-xs font-bold shrink-0">Buka PDF</span>
                        </a>

                        @foreach($selectedLpj->buktiNotas as $nota)
                            <a href="{{ route('files.nota', $nota) }}" target="_blank" class="p-3 rounded-2xl bg-[#F8FAFB] hover:bg-[#F3F5F7] flex items-center justify-between transition-colors">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="material-symbols-outlined text-[#0E8A4E] text-lg">receipt</span>
                                    <div class="min-w-0">
                                        <span class="text-xs font-bold text-slate-800 block truncate">{{ $nota->nama_file }}</span>
                                        <span class="text-[11px] text-slate-400 block truncate">{{ $nota->keterangan ?? 'Bukti nota belanja' }}</span>
                                    </div>
                                </div>
                                <span class="text-xs font-bold text-slate-900 tabular-nums shrink-0 ml-2">
                                    {{ $nota->nominal_nota ? 'Rp '.number_format((float) $nota->nominal_nota, 0, ',', '.') : 'Lihat' }}
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <x-jejak-persetujuan :jejak="$selectedLpj->proposal->jejakPersetujuan" />

                    <form action="{{ route('verifikasi.lpj', $selectedLpj) }}" method="POST" class="space-y-4 pt-4 border-t border-slate-100">
                        @csrf
                        <div>
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Catatan Verifikasi LPJ</label>
                            <textarea name="catatan_verifikasi" rows="3" class="w-full p-3.5 rounded-2xl bg-[#F3F5F7] text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30" placeholder="Tuliskan catatan pemeriksaan atau detail revisi nota...">{{ old('catatan_verifikasi', $selectedLpj->catatan_verifikasi) }}</textarea>
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            <button type="submit" name="keputusan" value="revisi" class="px-4 py-2.5 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                                <span class="material-symbols-outlined text-base">edit_note</span>
                                <span>Minta Revisi LPJ</span>
                            </button>
                            @if($selectedLpj->status_lpj === 'diajukan')
                                <button type="submit" name="keputusan" value="valid" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-emerald transition-all">
                                    <span class="material-symbols-outlined text-base">verified</span>
                                    <span>Sahkan LPJ Valid</span>
                                </button>
                            @endif
                        </div>
                    </form>
                </div>

            @elseif($tab !== 'lpj' && $selectedProposal)
                <div class="space-y-5">
                    <div class="pb-4 border-b border-slate-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold">PROP-{{ str_pad((string) $selectedProposal->id_proposal, 4, '0', STR_PAD_LEFT) }}</span>
                            <x-status-badge :status="$selectedProposal->status_proposal" />
                        </div>
                        <h2 class="text-lg font-extrabold text-slate-900 leading-snug">{{ $selectedProposal->judul_kegiatan }}</h2>
                        <span class="text-xs text-slate-400 block mt-1">{{ $selectedProposal->ormawa->nama_ormawa }} ({{ $selectedProposal->ormawa->jenis_ormawa }})</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-2xl bg-[#F3F5F7]">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Pengaju</span>
                            <div class="text-xs font-bold text-slate-900 mt-0.5">{{ $selectedProposal->pengaju->nama }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#F3F5F7]">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Tanggal Kegiatan</span>
                            <div class="text-xs font-bold text-slate-900 mt-0.5">{{ $selectedProposal->tanggal_kegiatan->translatedFormat('d M Y') }}</div>
                        </div>
                    </div>

                    @if($selectedProposal->deskripsi)
                        <p class="text-xs text-slate-600 bg-[#F8FAFB] p-3.5 rounded-2xl leading-relaxed">{{ $selectedProposal->deskripsi }}</p>
                    @endif

                    {{-- Financial Feasibility Virtual Card --}}
                    <div class="emerald-virtual-card rounded-2xl p-5 text-white space-y-3">
                        <div class="relative z-10 flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-white/80">Nominal Pengajuan</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold uppercase">{{ $selectedProposal->anggaran->status_anggaran }}</span>
                        </div>
                        <div class="relative z-10 text-2xl font-extrabold tabular-nums">
                            Rp {{ number_format((float) $selectedProposal->nominal_pengajuan, 0, ',', '.') }}
                        </div>

                        @php
                            $cukup = (float) $selectedProposal->anggaran->saldo_tersedia >= (float) $selectedProposal->nominal_pengajuan;
                        @endphp
                        <div class="relative z-10 p-2.5 rounded-xl {{ $cukup ? 'bg-white/15 text-white' : 'bg-rose-500/80 text-white' }} flex items-center justify-between text-xs font-bold">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base">{{ $cukup ? 'check_circle' : 'error' }}</span>
                                {{ $cukup ? 'Saldo Pagu Mencukupi' : 'Saldo Tidak Mencukupi' }}
                            </span>
                            <span class="tabular-nums">Sisa: Rp {{ number_format((float) $selectedProposal->anggaran->saldo_tersedia, 0, ',', '.') }}</span>
                        </div>

                        <div class="relative z-10 pt-1">
                            <div class="flex justify-between text-[11px] text-white/80 mb-1">
                                <span>Serapan Ormawa Saat Ini</span>
                                <span class="font-bold text-white">{{ number_format($selectedSerapan, 1) }}%</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-white/20 overflow-hidden">
                                <div class="h-full bg-white rounded-full" style="width: {{ min(100, $selectedSerapan) }}%"></div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('files.proposal', $selectedProposal) }}" target="_blank" class="p-3.5 bg-[#F3F5F7] hover:bg-[#E7F5EE] rounded-2xl flex items-center justify-between transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-white text-rose-500 flex items-center justify-center shrink-0 shadow-xs">
                                <span class="material-symbols-outlined text-lg">picture_as_pdf</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-slate-900 block truncate">Dokumen_Proposal.pdf</span>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white text-[#0E8A4E] text-xs font-bold shrink-0 shadow-xs">Buka PDF</span>
                    </a>

                    <x-jejak-persetujuan :jejak="$selectedProposal->jejakPersetujuan" />

                    <x-riwayat-pembatalan :riwayat="$selectedProposal->pembatalanPencairan" />

                    {{-- Action Panel by Tab & Role --}}
                    @if($tab === 'proposal' && $user->hasRole('kemahasiswaan') && in_array($selectedProposal->status_proposal, ['diajukan', 'revisi']))
                        <form action="{{ route('verifikasi.proposal', $selectedProposal) }}" method="POST" class="space-y-4 pt-4 border-t border-slate-100">
                            @csrf
                            <div>
                                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Catatan Verifikasi / Instruksi Revisi</label>
                                <textarea name="catatan_revisi" rows="3" class="w-full p-3.5 rounded-2xl bg-[#F3F5F7] text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30" placeholder="Wajib diisi jika meminta revisi atau menolak proposal...">{{ old('catatan_revisi', $selectedProposal->catatan_revisi) }}</textarea>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <button type="submit" name="keputusan" value="ditolak" class="px-4 py-2.5 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold inline-flex items-center gap-1 transition-colors">
                                    <span class="material-symbols-outlined text-base">close</span>
                                    <span>Tolak</span>
                                </button>
                                <button type="submit" name="keputusan" value="revisi" class="px-4 py-2.5 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold inline-flex items-center gap-1 transition-colors">
                                    <span class="material-symbols-outlined text-base">edit_note</span>
                                    <span>Revisi</span>
                                </button>
                                @if($selectedProposal->status_proposal === 'diajukan')
                                    <button type="submit" name="keputusan" value="disetujui" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold inline-flex items-center gap-1 shadow-emerald transition-all">
                                        <span class="material-symbols-outlined text-base">check_circle</span>
                                        <span>Setujui (ACC)</span>
                                    </button>
                                @endif
                            </div>
                        </form>
                    @elseif($tab === 'pencairan' && $user->hasRole('keuangan') && $selectedProposal->status_proposal === 'disetujui')
                        <form action="{{ route('verifikasi.pencairan', $selectedProposal) }}" method="POST" class="space-y-4 pt-4 border-t border-slate-100"
                              data-confirm="Konfirmasi catat pencairan dana sebesar Rp {nominal_cair}? Saldo tersedia Ormawa akan langsung dikurangi secara atomik.">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-bold uppercase text-slate-400 block mb-1.5">Nominal Cair (Rp)</label>
                                    <input type="number" name="nominal_cair" value="{{ old('nominal_cair', (int) $selectedProposal->nominal_pengajuan) }}" max="{{ (int) $selectedProposal->nominal_pengajuan }}" min="1" required
                                           class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-right text-sm font-bold tabular-nums focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                                </div>
                                <div>
                                    <label class="text-[11px] font-bold uppercase text-slate-400 block mb-1.5">Tanggal Pencairan</label>
                                    <input type="date" name="tanggal_cair" value="{{ old('tanggal_cair', now()->toDateString()) }}" min="{{ $selectedProposal->tanggalDisetujui()->toDateString() }}" max="{{ now()->toDateString() }}" required
                                           class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                                </div>
                            </div>
                            <div>
                                <label class="text-[11px] font-bold uppercase text-slate-400 block mb-1.5">Metode Pencairan</label>
                                <select name="metode_pencairan" required class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                                    <option value="Transfer Bank Bendahara">Transfer Bank Bendahara Ormawa</option>
                                    <option value="Tunai Kas Biro Keuangan">Tunai Kas Biro Keuangan</option>
                                    <option value="Virtual Account Kampus">Virtual Account Kampus</option>
                                </select>
                            </div>
                            <button type="submit"
                                    class="w-full py-3 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-emerald transition-all">
                                <span class="material-symbols-outlined text-base">payments</span>
                                <span>Catat Pencairan &amp; Potong Saldo</span>
                            </button>
                        </form>
                    @elseif($tab === 'proposal' && ! $user->hasRole('kemahasiswaan'))
                        <div class="p-3.5 rounded-2xl bg-[#F3F5F7] text-xs text-slate-600">
                            Persetujuan proposal diproses oleh <strong>Biro Kemahasiswaan</strong>.
                        </div>
                    @elseif($tab === 'pencairan' && ! $user->hasRole('keuangan'))
                        <div class="p-3.5 rounded-2xl bg-[#F3F5F7] text-xs text-slate-600">
                            Pencairan dana diproses oleh <strong>Biro Keuangan</strong>.
                        </div>
                    @elseif($selectedProposal->pencairan)
                        <div class="p-4 rounded-2xl bg-[#E7F5EE] text-xs text-[#074D2A] space-y-1">
                            <div class="font-extrabold">Riwayat Pencairan</div>
                            <div>Nominal: <strong>Rp {{ number_format((float) $selectedProposal->pencairan->nominal_cair, 0, ',', '.') }}</strong> ({{ $selectedProposal->pencairan->tanggal_cair->translatedFormat('d M Y') }})</div>
                            <div>Metode: {{ $selectedProposal->pencairan->metode_pencairan }} &bull; Verifikator: {{ $selectedProposal->pencairan->verifikator?->nama }}</div>
                        </div>

                        @if($user->hasRole('keuangan') && $selectedProposal->status_proposal === 'dicairkan' && ! $selectedProposal->lpj && ! $selectedProposal->anggaran->isSelesai())
                            <form action="{{ route('verifikasi.pencairan.batal', $selectedProposal) }}" method="POST" class="space-y-3 pt-4 border-t border-slate-100"
                                  data-confirm="Batalkan pencairan ini? Saldo Ormawa akan dikembalikan dan proposal kembali menunggu pencairan.">
                                @csrf
                                <input type="hidden" name="id_pencairan" value="{{ $selectedProposal->pencairan->id_pencairan }}"/>
                                <div>
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Alasan Pembatalan (salah input)</label>
                                    <textarea name="alasan" rows="2" maxlength="500" required class="w-full p-3.5 rounded-2xl bg-[#F3F5F7] text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30" placeholder="Contoh: nominal seharusnya Rp 1.500.000">{{ old('alasan') }}</textarea>
                                </div>
                                <button type="submit" class="w-full py-2.5 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition-colors">
                                    Batalkan Pencairan
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            @else
                <div class="py-16 text-center">
                    <div class="w-14 h-14 rounded-full bg-[#F3F5F7] text-slate-400 flex items-center justify-center mx-auto mb-3">
                        <span class="material-symbols-outlined text-3xl">fact_check</span>
                    </div>
                    <p class="text-xs font-semibold text-slate-400 max-w-xs mx-auto">Pilih salah satu berkas pada tabel di sebelah kiri untuk melihat detail dan melakukan verifikasi.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Di layar sempit, langsung tampilkan detail berkas yang baru diketuk.
if (new URLSearchParams(location.search).has('selected') && matchMedia('(max-width: 1023px)').matches) {
    document.getElementById('detail')?.scrollIntoView();
}
</script>
@endpush
