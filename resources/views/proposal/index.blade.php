@extends('layouts.app', ['title' => 'Proposal Kegiatan - DanaOrmawa UNU', 'pageTitle' => 'Proposal Kegiatan'])

@section('content')
<div class="flex flex-col gap-6">
    {{-- Header Row --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900 leading-tight">
            Proposal <span class="text-slate-400 font-semibold">Kegiatan Ormawa</span>
        </h1>

        <div class="flex flex-wrap items-center gap-2">
        <x-filter-periode :action="route('proposal.index')" :periodes="$periodes" :selected="$selectedPeriode" :status="$statusFilter" />

        @if(auth()->user()->hasRole('ormawa', 'dpm') && auth()->user()->id_ormawa)
            <a href="{{ route('proposal.create') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald transition-all self-start md:self-auto">
                <span class="material-symbols-outlined text-base">add</span>
                <span>Ajukan Proposal Baru</span>
            </a>
        @endif
        </div>
    </div>

    <x-tertunda-periode-lain :jumlah="$tertundaPeriodeLain" :url="route('proposal.index', ['periode' => ''])" />

    {{-- Pill Status Filter Bar --}}
    <div class="grid grid-cols-3 sm:flex sm:flex-wrap items-center gap-1.5 bg-white p-2 rounded-3xl sm:rounded-full shadow-pill w-full sm:w-fit max-w-full">
        @php
            $statuses = ['' => 'Semua Status', 'diajukan' => 'Diajukan', 'revisi' => 'Perlu Revisi', 'disetujui' => 'Disetujui', 'dicairkan' => 'Dicairkan', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
        @endphp
        @foreach($statuses as $key => $label)
            <a href="{{ route('proposal.index', ['periode' => $selectedPeriode] + ($key !== '' ? ['status' => $key] : [])) }}"
               class="px-2 sm:px-4 py-2 rounded-full text-center text-xs font-bold transition-all whitespace-nowrap {{ $statusFilter === $key ? 'bg-[#0E8A4E] text-white shadow-sm' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Airy Borderless Table Card --}}
    <div class="fintech-card p-6">
        <div class="overflow-x-auto -mx-2 px-2">
            <table class="tabel-kartu w-full text-left border-separate border-spacing-y-2">
                <thead>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="pb-2 pl-4">Ormawa &amp; Judul Kegiatan</th>
                        <th class="pb-2 px-4">Tanggal</th>
                        <th class="pb-2 px-4">Status</th>
                        <th class="pb-2 px-4 text-right">Nominal Pengajuan</th>
                        <th class="pb-2 pr-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($proposals as $proposal)
                        @php
                            $iconBg = match ($proposal->status_proposal) {
                                'selesai', 'disetujui', 'dicairkan' => 'bg-[#E7F5EE] text-[#0E8A4E]',
                                'revisi' => 'bg-amber-50 text-amber-600',
                                'ditolak' => 'bg-rose-50 text-rose-600',
                                'dibatalkan' => 'bg-slate-100 text-slate-500',
                                default => 'bg-blue-50 text-blue-600',
                            };
                        @endphp
                        <tr class="hover:bg-[#F7F9FA] transition-colors {{ $proposal->status_proposal === 'revisi' ? 'bg-amber-50/40' : '' }}">
                            <td class="py-4 pl-4 pr-4 rounded-l-2xl">
                                <div class="flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-full {{ $iconBg }} flex items-center justify-center shrink-0 mt-0.5">
                                        <span class="material-symbols-outlined text-[19px]">description</span>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#0E8A4E]">{{ $proposal->ormawa->nama_ormawa }}</span>
                                        <span class="text-[11px] font-semibold text-slate-500 ml-1.5 whitespace-nowrap">Periode {{ $proposal->anggaran?->periode }}</span>
                                        <div class="font-bold text-slate-900 text-sm mt-0.5">{{ $proposal->judul_kegiatan }}</div>
                                        @if($proposal->status_proposal === 'dibatalkan')
                                            <div class="mt-2 px-3 py-2 rounded-2xl bg-slate-100 text-xs text-slate-700 break-words">
                                                <strong>Alasan batal:</strong> {{ $proposal->jejakPersetujuan->firstWhere('keputusan', 'dibatalkan')?->catatan }}
                                            </div>
                                        @elseif($proposal->catatan_revisi)
                                            <div class="mt-2 px-3 py-2 rounded-2xl bg-amber-50 text-xs text-amber-800">
                                                <strong>Catatan Verifikator:</strong> {{ $proposal->catatan_revisi }}
                                            </div>
                                        @endif
                                        @can('cancel', $proposal)
                                            <details class="mt-2">
                                                <summary class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer list-none">
                                                    <span class="material-symbols-outlined text-sm">cancel</span>
                                                    <span>Batalkan</span>
                                                </summary>
                                                <form method="POST" action="{{ route('proposal.cancel', $proposal) }}" data-confirm="Batalkan proposal ini? Tindakan ini tidak dapat diurungkan." class="mt-2 max-w-sm space-y-2">
                                                    @csrf
                                                    <textarea name="alasan" required maxlength="500" rows="2" aria-label="Alasan pembatalan" placeholder="Alasan pembatalan" class="w-full px-3 py-2 rounded-2xl bg-[#F3F5F7] text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-300"></textarea>
                                                    <button type="submit" class="px-3.5 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Batalkan proposal</button>
                                                </form>
                                            </details>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                            <td data-label="Tanggal" class="py-4 px-4 whitespace-nowrap text-xs font-medium text-slate-500">
                                {{ $proposal->tanggal_kegiatan->translatedFormat('d M Y') }}
                            </td>
                            <td data-label="Status" class="py-4 px-4 whitespace-nowrap">
                                <x-status-badge :status="$proposal->status_proposal" variant="minimal" />
                            </td>
                            <td data-label="Nominal pengajuan" class="py-4 px-4 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap">
                                Rp {{ number_format((float) $proposal->nominal_pengajuan, 0, ',', '.') }}
                            </td>
                            <td data-aksi class="py-4 pr-4 pl-4 text-right whitespace-nowrap rounded-r-2xl">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('files.proposal', $proposal) }}" target="_blank" class="px-3.5 py-2 rounded-full bg-[#F3F5F7] hover:bg-slate-200/80 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                                        <span class="material-symbols-outlined text-sm text-rose-500">picture_as_pdf</span>
                                        <span>PDF</span>
                                    </a>
                                    @if(! $proposal->anggaran?->isSelesai() && $proposal->status_proposal === 'revisi' && auth()->user()->id_ormawa === $proposal->id_ormawa)
                                        <a href="{{ route('proposal.edit', $proposal) }}" class="px-4 py-2 rounded-full bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold inline-flex items-center gap-1 transition-colors">
                                            <span class="material-symbols-outlined text-sm">edit</span>
                                            <span>Perbaiki</span>
                                        </a>
                                    @endif
                                    @if($proposal->status_proposal === 'dicairkan' && auth()->user()->id_ormawa === $proposal->id_ormawa && (! $proposal->lpj || $proposal->lpj->status_lpj === 'revisi') && $proposal->lpjSudahBisaDiunggah())
                                        <a href="{{ route('lpj.create', $proposal) }}" class="px-4 py-2 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold inline-flex items-center gap-1 shadow-xs transition-colors">
                                            <span class="material-symbols-outlined text-sm">upload_file</span>
                                            <span>Upload LPJ</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-14 text-center text-sm text-slate-400">Belum ada data proposal untuk {{ $selectedPeriode !== '' ? 'periode '.$selectedPeriode : 'semua periode' }} pada status ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $proposals->links('layouts.partials.pagination') }}
</div>
@endsection
