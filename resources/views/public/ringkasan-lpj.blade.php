<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => 'Ringkasan LPJ - '.$proposal->judul_kegiatan])
</head>
<body class="bg-canvas text-slate-900 antialiased min-h-screen p-4 sm:p-8">
    <main class="max-w-2xl mx-auto bg-white rounded-3xl p-6 sm:p-8 space-y-6 shadow-xs">
        <div class="space-y-2">
            <span class="inline-block px-2.5 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold">LPJ Terverifikasi</span>
            <h1 class="text-xl font-extrabold">{{ $proposal->judul_kegiatan }}</h1>
            <p class="text-xs text-slate-500">{{ $proposal->ormawa->nama_ormawa }} · Periode {{ $proposal->anggaran->periode }}</p>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-[#F3F5F7] p-4">
                <dt class="text-[11px] text-slate-500">Tanggal Pelaksanaan</dt>
                <dd class="text-sm font-extrabold">{{ $proposal->tanggal_kegiatan->translatedFormat('d F Y') }}</dd>
            </div>
            <div class="rounded-2xl bg-[#F3F5F7] p-4">
                <dt class="text-[11px] text-slate-500">Dana Dicairkan</dt>
                <dd class="text-sm font-extrabold tabular-nums">Rp {{ number_format((float) ($proposal->pencairan?->nominal_cair ?? 0), 0, ',', '.') }}</dd>
            </div>
            <div class="rounded-2xl bg-[#F3F5F7] p-4">
                <dt class="text-[11px] text-slate-500">Realisasi Terverifikasi</dt>
                <dd class="text-sm font-extrabold tabular-nums">Rp {{ number_format((float) $lpj->total_realisasi, 0, ',', '.') }}</dd>
            </div>
        </dl>

        @if($proposal->deskripsi)
            <div class="space-y-1">
                <h2 class="text-sm font-extrabold">Ringkasan Kegiatan</h2>
                <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $proposal->deskripsi }}</p>
            </div>
        @endif

        <a href="{{ route('public.transparansi') }}" class="inline-block text-xs font-bold text-[#0E8A4E]">&larr; Kembali ke Portal Transparansi</a>
    </main>
</body>
</html>
