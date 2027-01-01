@props(['riwayat'])

@if($riwayat->isNotEmpty())
    <div class="space-y-2.5">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Riwayat Pembatalan Pencairan</span>
        <ol class="space-y-2">
            @foreach($riwayat as $item)
                <li class="p-3 rounded-2xl bg-amber-50 text-xs text-amber-800 space-y-0.5">
                    <div class="font-bold">Rp {{ number_format((float) $item->nominal_cair, 0, ',', '.') }} &bull; {{ $item->metode_pencairan }} &bull; {{ $item->tanggal_cair->translatedFormat('d M Y') }}</div>
                    <div>Dicatat {{ $item->nama_verifikator }}, dibatalkan {{ $item->nama_pembatal }} pada {{ $item->created_at->translatedFormat('d M Y H:i') }}</div>
                    <div class="break-words">Alasan: {{ $item->alasan }}</div>
                </li>
            @endforeach
        </ol>
    </div>
@endif
