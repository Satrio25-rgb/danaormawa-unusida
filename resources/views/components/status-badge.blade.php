@props(['status', 'type' => 'proposal', 'variant' => 'soft'])

@php
    $map = [
        // Proposal
        'diajukan' => ['label' => 'Menunggu Review', 'pill' => 'bg-blue-50/90 text-blue-700', 'text' => 'text-blue-700', 'dot' => 'bg-blue-500 animate-pulse'],
        'revisi' => ['label' => 'Revisi', 'pill' => 'bg-amber-50/90 text-amber-700', 'text' => 'text-amber-700', 'dot' => 'bg-amber-500'],
        'disetujui' => ['label' => 'Disetujui', 'pill' => 'bg-[#E7F5EE] text-[#0E8A4E]', 'text' => 'text-[#0E8A4E]', 'dot' => 'bg-[#0E8A4E]'],
        'ditolak' => ['label' => 'Ditolak', 'pill' => 'bg-rose-50/90 text-rose-700', 'text' => 'text-rose-600', 'dot' => 'bg-rose-500'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'pill' => 'bg-slate-100 text-slate-600', 'text' => 'text-slate-600', 'dot' => 'bg-slate-400'],
        'dicairkan' => ['label' => 'Dana Cair', 'pill' => 'bg-emerald-50 text-emerald-700', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500'],
        'selesai' => ['label' => 'LPJ Valid', 'pill' => 'bg-[#E7F5EE] text-[#096B3B]', 'text' => 'text-[#096B3B]', 'dot' => 'bg-[#0E8A4E]'],

        // LPJ
        'valid' => ['label' => 'LPJ Valid', 'pill' => 'bg-[#E7F5EE] text-[#0E8A4E]', 'text' => 'text-[#0E8A4E]', 'dot' => 'bg-[#0E8A4E]'],

        // Anggaran
        'aktif' => ['label' => 'Aktif', 'pill' => 'bg-[#E7F5EE] text-[#0E8A4E]', 'text' => 'text-[#0E8A4E]', 'dot' => 'bg-[#0E8A4E]'],
        'dibekukan' => ['label' => 'Dibekukan', 'pill' => 'bg-rose-50 text-rose-700', 'text' => 'text-rose-600', 'dot' => 'bg-rose-500'],

        // Realokasi
        'draf' => ['label' => 'Menunggu Validasi', 'pill' => 'bg-blue-50 text-blue-700', 'text' => 'text-blue-700', 'dot' => 'bg-blue-500 animate-pulse'],
        'dieksekusi' => ['label' => 'Dieksekusi', 'pill' => 'bg-[#E7F5EE] text-[#096B3B]', 'text' => 'text-[#096B3B]', 'dot' => 'bg-[#0E8A4E]'],
    ];

    $style = $map[$status] ?? ['label' => ucfirst((string) $status), 'pill' => 'bg-slate-100 text-slate-600', 'text' => 'text-slate-600', 'dot' => 'bg-slate-400'];

    if ($type === 'realokasi' && $status === 'disetujui') {
        $style = ['label' => 'Disetujui Kemahasiswaan', 'pill' => 'bg-[#E7F5EE] text-[#0E8A4E]', 'text' => 'text-[#0E8A4E]', 'dot' => 'bg-[#0E8A4E]'];
    }
@endphp

@if($variant === 'minimal')
    <span class="inline-flex items-center gap-2 text-xs font-semibold whitespace-nowrap {{ $style['text'] }}">
        <span class="w-2 h-2 rounded-full {{ $style['dot'] }} shrink-0"></span>
        <span>{{ $style['label'] }}</span>
    </span>
@else
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $style['pill'] }}">
        <span class="w-1.5 h-1.5 rounded-full {{ $style['dot'] }} shrink-0"></span>
        <span>{{ $style['label'] }}</span>
    </span>
@endif
