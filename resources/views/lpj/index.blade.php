@extends('layouts.app', ['title' => 'LPJ & Bukti Nota - DanaOrmawa UNU', 'pageTitle' => 'LPJ & Nota'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
            LPJ &amp; <span class="text-slate-400 font-semibold">Bukti Nota Kegiatan</span>
        </h1>
        <x-filter-periode :action="route('lpj.index')" :periodes="$periodes" :selected="$selectedPeriode" class="self-start md:self-auto" />
    </div>

    <x-tertunda-periode-lain :jumlah="$tertundaPeriodeLain" :url="route('lpj.index', ['periode' => ''])" />

    @if($hanyaTerlambat || $jumlahTerlambat > 0)
        <div class="p-4 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs bg-rose-50 text-rose-700">
            <span><strong>{{ $jumlahTerlambat }} kegiatan</strong> melewati tenggat LPJ (semua periode).</span>
            @if($hanyaTerlambat)
                <a href="{{ route('lpj.index') }}" class="font-bold underline">Tampilkan semua kegiatan</a>
            @else
                <a href="{{ route('lpj.index', ['periode' => '', 'terlambat' => 1]) }}" class="font-bold underline">Lihat yang terlambat</a>
            @endif
        </div>
    @endif

    <div class="flex flex-col gap-5">
        @forelse($proposals as $proposal)
            <div class="fintech-card fintech-card-hover p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold">
                            {{ $proposal->ormawa->nama_ormawa }}
                        </span>
                        <span class="px-3 py-1 rounded-full bg-[#F3F5F7] text-slate-600 text-[11px] font-bold">Periode {{ $proposal->anggaran?->periode }}</span>
                        <x-status-badge :status="$proposal->status_proposal" />
                        @if($proposal->lpj)
                            <x-status-badge :status="$proposal->lpj->status_lpj" type="lpj" />
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Belum Upload LPJ
                            </span>
                        @endif
                    </div>

                    <h2 class="text-lg font-extrabold text-slate-900 leading-snug">{{ $proposal->judul_kegiatan }}</h2>

                    <div class="flex flex-wrap items-center gap-5 text-xs text-slate-500">
                        <span>Dana Cair: <strong class="text-slate-900 tabular-nums">Rp {{ number_format((float) ($proposal->pencairan?->nominal_cair ?? $proposal->nominal_pengajuan), 0, ',', '.') }}</strong></span>
                        @if($proposal->lpj)
                            <span>Realisasi LPJ: <strong class="text-[#0E8A4E] tabular-nums">Rp {{ number_format((float) $proposal->lpj->total_realisasi, 0, ',', '.') }}</strong></span>
                            <span>Lampiran Nota: <strong class="text-slate-900">{{ $proposal->lpj->buktiNotas->count() }} file</strong></span>
                        @endif
                        <x-tenggat-lpj :proposal="$proposal" />
                    </div>

                    @if($proposal->lpj?->status_lpj === 'valid')
                        @php
                            $proposal->lpj->setRelation('proposal', $proposal);
                            $sisaDana = $proposal->lpj->sisaDana();
                        @endphp
                        @if($sisaDana > 0)
                            <div class="p-3.5 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs {{ $proposal->lpj->sisa_disetor_pada ? 'bg-[#E7F5EE] text-[#074D2A]' : 'bg-amber-50 text-amber-800' }}">
                                <span>
                                    <strong>Sisa Dana: Rp {{ number_format($sisaDana, 0, ',', '.') }}.</strong>
                                    @if($proposal->lpj->sisa_disetor_pada)
                                        Diterima {{ $proposal->lpj->nama_penerima_sisa }}, {{ $proposal->lpj->sisa_disetor_pada->translatedFormat('d M Y') }}.
                                    @else
                                        Belum tercatat disetor ke Biro Keuangan.
                                    @endif
                                </span>
                                @can('recordRefund', $proposal->lpj)
                                    <form action="{{ route('lpj.setoran', $proposal->lpj) }}" method="POST"
                                          data-confirm="Catat sisa dana Rp {{ number_format($sisaDana, 0, ',', '.') }} sudah diterima? Catatan ini tidak bisa diubah.">
                                        @csrf
                                        <button type="submit" class="px-4 py-2 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold">Catat Setoran</button>
                                    </form>
                                @endcan
                            </div>
                        @endif
                    @endif

                    @if($proposal->lpj?->catatan_verifikasi)
                        <div class="p-3.5 rounded-2xl {{ $proposal->lpj->status_lpj === 'revisi' ? 'bg-amber-50 text-amber-800' : 'bg-[#F3F5F7] text-slate-600' }} text-xs">
                            <strong>Catatan Verifikasi:</strong> {{ $proposal->lpj->catatan_verifikasi }}
                        </div>
                    @endif

                    @if($proposal->lpj && $proposal->lpj->buktiNotas->isNotEmpty())
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach($proposal->lpj->buktiNotas as $nota)
                                <a href="{{ route('files.nota', $nota) }}" target="_blank" class="inline-flex max-w-full items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-semibold text-slate-700 transition-colors">
                                    <span class="material-symbols-outlined text-sm text-[#0E8A4E]">receipt</span>
                                    <span class="min-w-0 truncate">{{ $nota->nama_file }}</span>
                                    @if($nota->nominal_nota)
                                        <span class="shrink-0 text-slate-400 tabular-nums">(Rp {{ number_format((float) $nota->nominal_nota, 0, ',', '.') }})</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($proposal->lpj)
                        <a href="{{ route('files.lpj', $proposal->lpj) }}" target="_blank" class="px-4 py-2.5 rounded-full bg-[#F3F5F7] hover:bg-slate-200/80 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-base text-[#0E8A4E]">description</span>
                            <span>Lihat LPJ</span>
                        </a>
                    @endif

                    @if($proposal->status_proposal === 'dicairkan' && auth()->user()->id_ormawa === $proposal->id_ormawa && (! $proposal->lpj || $proposal->lpj->status_lpj === 'revisi'))
                        @if($proposal->lpjSudahBisaDiunggah())
                        <a href="{{ route('lpj.create', $proposal) }}" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-emerald transition-all">
                            <span class="material-symbols-outlined text-base">upload_file</span>
                            <span>{{ $proposal->lpj ? 'Upload Revisi LPJ' : 'Upload LPJ & Nota' }}</span>
                        </a>
                        @else
                            <span class="text-xs font-semibold text-slate-500">LPJ dibuka {{ $proposal->tanggal_kegiatan->translatedFormat('d M Y') }}</span>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="fintech-card p-14 text-center">
                <div class="w-14 h-14 rounded-full bg-[#F3F5F7] text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <span class="material-symbols-outlined text-3xl">receipt_long</span>
                </div>
                <p class="text-sm font-semibold text-slate-500">
                    @if($hanyaTerlambat)
                        Tidak ada LPJ yang terlambat.
                    @else
                        Belum ada kegiatan yang sudah dicairkan untuk {{ $selectedPeriode !== '' ? 'periode '.$selectedPeriode : 'semua periode' }}.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    {{ $proposals->links('layouts.partials.pagination') }}
</div>
@endsection
