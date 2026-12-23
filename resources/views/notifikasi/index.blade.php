@extends('layouts.app', ['title' => 'Notifikasi - DanaOrmawa UNU', 'pageTitle' => 'Pusat Notifikasi'])

@section('content')
<div class="max-w-4xl mx-auto flex flex-col gap-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
            Pusat <span class="text-slate-400 font-semibold">Notifikasi</span>
        </h1>

        <form action="{{ route('notifikasi.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="px-5 py-2.5 rounded-full bg-white hover:bg-[#0E8A4E] text-slate-700 hover:text-white text-xs font-bold shadow-pill inline-flex items-center gap-2 transition-all">
                <span class="material-symbols-outlined text-base">done_all</span>
                <span>Tandai Semua Dibaca</span>
            </button>
        </form>
    </div>

    <div class="space-y-3.5">
        @forelse($notifikasis as $notif)
            @php
                $iconStyle = match ($notif->jenis) {
                    'peringatan' => 'bg-rose-50 text-rose-500',
                    'revisi' => 'bg-amber-50 text-amber-600',
                    'realokasi' => 'bg-blue-50 text-blue-600',
                    default => 'bg-[#E7F5EE] text-[#0E8A4E]',
                };
                $iconName = match ($notif->jenis) {
                    'peringatan' => 'warning',
                    'revisi' => 'edit_note',
                    'realokasi' => 'swap_horiz',
                    default => 'notifications',
                };
            @endphp
            <div class="fintech-card p-5 flex flex-col sm:flex-row items-stretch sm:items-start justify-between gap-3 sm:gap-4 {{ $notif->status_baca ? 'opacity-85' : 'ring-1 ring-[#0E8A4E]/15' }}">
                <div class="flex items-start gap-3 sm:gap-4 min-w-0">
                    <div class="w-11 h-11 rounded-2xl {{ $iconStyle }} flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">{{ $iconName }}</span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-extrabold text-slate-900">{{ $notif->judul }}</span>
                            @if(! $notif->status_baca)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0E8A4E] text-white text-[10px] font-bold uppercase">Baru</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">{{ $notif->pesan }}</p>
                        <span class="text-[11px] font-medium text-slate-400 block mt-2">{{ $notif->created_at->translatedFormat('d M Y, H:i') }} ({{ $notif->created_at->diffForHumans() }})</span>
                    </div>
                </div>
                @if(! $notif->status_baca)
                    <form action="{{ route('notifikasi.read', $notif) }}" method="POST" class="shrink-0 self-end sm:self-auto">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] text-[#0E8A4E] text-xs font-bold transition-colors">
                            Tandai Dibaca
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="fintech-card p-14 text-center">
                <div class="w-14 h-14 rounded-full bg-[#F3F5F7] text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <span class="material-symbols-outlined text-3xl">notifications_off</span>
                </div>
                <p class="text-sm font-semibold text-slate-400">Tidak ada notifikasi untuk akun Anda saat ini.</p>
            </div>
        @endforelse
    </div>

    {{ $notifikasis->links('layouts.partials.pagination') }}
</div>
@endsection
