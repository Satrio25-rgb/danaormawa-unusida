@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-3 py-3 text-xs font-bold" aria-label="Navigasi halaman">
    @if ($paginator->onFirstPage())
        <span class="px-4 py-2 rounded-full text-slate-300">Sebelumnya</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-4 py-2 rounded-full bg-white text-slate-700 shadow-pill hover:text-[#0E8A4E]">Sebelumnya</a>
    @endif

    <span class="text-slate-500">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-4 py-2 rounded-full bg-white text-slate-700 shadow-pill hover:text-[#0E8A4E]">Berikutnya</a>
    @else
        <span class="px-4 py-2 rounded-full text-slate-300">Berikutnya</span>
    @endif
</nav>
@endif
