@props(['jumlah', 'url'])

@if($jumlah > 0)
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 rounded-2xl bg-amber-50 text-amber-800 text-xs">
        <span><strong>{{ $jumlah }} kegiatan di periode lain</strong> masih belum selesai.</span>
        <a href="{{ $url }}" class="font-bold underline">Tampilkan semua periode</a>
    </div>
@endif
