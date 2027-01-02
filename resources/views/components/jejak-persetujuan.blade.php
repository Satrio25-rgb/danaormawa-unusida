@props(['jejak'])

@if($jejak->isNotEmpty())
    <div class="space-y-2.5">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Jejak Persetujuan</span>
        <ol class="space-y-2">
            @foreach($jejak as $item)
                <li class="p-3 rounded-2xl bg-[#F8FAFB] text-xs text-slate-600 space-y-0.5">
                    <div class="font-bold text-slate-900">
                        {{ $item->jenis === 'lpj' ? 'LPJ' : 'Proposal' }}:
                        {{ ['disetujui' => 'Disetujui', 'revisi' => 'Diminta revisi', 'ditolak' => 'Ditolak', 'valid' => 'Disahkan valid', 'dibatalkan' => 'Dibatalkan pengaju'][$item->keputusan] ?? $item->keputusan }}
                    </div>
                    <div>{{ $item->nama_verifikator }} ({{ ucfirst($item->peran_verifikator) }}) &bull; {{ $item->created_at->translatedFormat('d M Y H:i') }}</div>
                    @if($item->catatan)
                        <div class="break-words">Catatan: {{ $item->catatan }}</div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
@endif
