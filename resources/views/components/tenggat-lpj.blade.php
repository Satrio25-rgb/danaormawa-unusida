@props(['proposal'])

@php
    $sisaHari = $proposal->sisaHariLpj();
@endphp

@if($sisaHari !== null)
    @if($sisaHari < 0)
        <span {{ $attributes->merge(['class' => 'font-bold text-rose-600']) }}>Terlambat {{ abs($sisaHari) }} hari (tenggat {{ $proposal->tenggatLpj()->translatedFormat('d M Y') }})</span>
    @else
        <span {{ $attributes->merge(['class' => $sisaHari <= config('anggaran.pengingat_lpj_hari') ? 'font-bold text-amber-700' : 'text-slate-500']) }}>Tenggat LPJ: {{ $proposal->tenggatLpj()->translatedFormat('d M Y') }}</span>
    @endif
@endif
