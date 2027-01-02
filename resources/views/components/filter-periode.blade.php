@props(['action', 'periodes', 'selected', 'status' => ''])

<form action="{{ $action }}" method="GET" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    @if($status !== '')
        <input type="hidden" name="status" value="{{ $status }}">
    @endif
    <div class="inline-flex items-center gap-2 bg-white rounded-full shadow-pill pl-4 pr-3 py-2.5">
        <span class="material-symbols-outlined text-[18px] text-[#0E8A4E]">calendar_today</span>
        <select name="periode" onchange="this.form.submit()" aria-label="Pilih Periode" class="bg-transparent text-xs font-bold text-slate-700 focus:outline-none cursor-pointer pr-1">
            <option value="">Semua Periode</option>
            @foreach($periodes as $periode)
                <option value="{{ $periode }}" @selected($selected === $periode)>Periode {{ $periode }}</option>
            @endforeach
        </select>
    </div>
</form>
