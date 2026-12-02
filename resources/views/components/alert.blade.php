@if (session('success'))
    <div class="mb-6 rounded-3xl bg-white shadow-card p-4 pl-5 flex items-center justify-between gap-4 border-l-4 border-[#0E8A4E]" role="alert">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-[#E7F5EE] text-[#0E8A4E] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">check_circle</span>
            </div>
            <span class="text-sm font-semibold text-slate-800">{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
    </div>
@endif

@if (session('warning'))
    <div class="mb-6 rounded-3xl bg-white shadow-card p-4 pl-5 flex items-center justify-between gap-4 border-l-4 border-amber-500" role="alert">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">warning</span>
            </div>
            <span class="text-sm font-semibold text-slate-800">{{ session('warning') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
    </div>
@endif

@if (session('error'))
    <div class="mb-6 rounded-3xl bg-white shadow-card p-4 pl-5 flex items-center justify-between gap-4 border-l-4 border-rose-500" role="alert">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">error</span>
            </div>
            <span class="text-sm font-semibold text-slate-800">{{ session('error') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 rounded-3xl bg-white shadow-card p-5 border-l-4 border-rose-500" role="alert">
        <div class="flex items-center gap-3 mb-2">
            <div class="w-9 h-9 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">report</span>
            </div>
            <span class="text-sm font-bold text-slate-900">Validasi Gagal — Mohon periksa kembali input Anda:</span>
        </div>
        <ul class="list-disc list-inside space-y-1 text-xs font-medium text-rose-600 pl-12">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
