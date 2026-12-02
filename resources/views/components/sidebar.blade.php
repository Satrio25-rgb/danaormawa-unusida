@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadNotifikasiCount() : 0;
    $roleLabel = match ($user?->role) {
        'keuangan' => 'Biro Keuangan (Admin)',
        'kemahasiswaan' => 'Biro Kemahasiswaan',
        'dpm' => 'Komisi Keuangan DPM',
        default => $user?->ormawa?->nama_ormawa ?? 'Ormawa',
    };
@endphp

{{-- Desktop Floating Slim Icon-Rail Sidebar (3 White Pill Capsules) --}}
<aside class="hidden lg:flex fixed left-5 top-24 bottom-6 w-[64px] z-30 flex-col justify-between items-center pointer-events-none">
    {{-- Capsule 1: Main Menu Icons --}}
    <div class="pointer-events-auto bg-white rounded-full p-2 shadow-pill flex flex-col items-center gap-2">
        <a href="{{ route('dashboard') }}"
           class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('dashboard') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
            <span class="material-symbols-outlined text-[21px]">grid_view</span>
            <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Beranda</span>
        </a>

        <a href="{{ route('proposal.index') }}"
           class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('proposal.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
            <span class="material-symbols-outlined text-[21px]">description</span>
            <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Proposal Kegiatan</span>
        </a>

        @if($user && $user->hasRole('kemahasiswaan', 'keuangan'))
            <a href="{{ route('verifikasi.index') }}"
               class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('verifikasi.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-[21px]">verified</span>
                <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Verifikasi &amp; Pencairan</span>
            </a>
        @endif

        @if($user && $user->hasRole('dpm', 'kemahasiswaan', 'keuangan'))
            <a href="{{ route('realokasi.index') }}"
               class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('realokasi.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-[21px]">swap_horiz</span>
                <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Realokasi Dana Beku</span>
            </a>
        @endif
    </div>

    {{-- Capsule 2: Budget, Documents, Notifications --}}
    <div class="pointer-events-auto bg-white rounded-full p-2 shadow-pill flex flex-col items-center gap-2">
        <a href="{{ route('anggaran.index') }}"
           class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('anggaran.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
            <span class="material-symbols-outlined text-[21px]">account_balance_wallet</span>
            <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Data Anggaran</span>
        </a>

        <a href="{{ route('lpj.index') }}"
           class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('lpj.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
            <span class="material-symbols-outlined text-[21px]">receipt_long</span>
            <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">LPJ &amp; Bukti Nota</span>
        </a>

        <a href="{{ route('notifikasi.index') }}"
           class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('notifikasi.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
            <span class="material-symbols-outlined text-[21px]">notifications</span>
            @if($unreadCount > 0)
                <span class="absolute top-2.5 right-2.5 w-2 h-2 rounded-full {{ request()->routeIs('notifikasi.*') ? 'bg-white' : 'bg-[#0E8A4E]' }}"></span>
            @endif
            <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Notifikasi @if($unreadCount > 0)({{ $unreadCount }})@endif</span>
        </a>

        <a href="{{ route('public.transparansi') }}"
           class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all text-slate-500 hover:bg-[#F3F5F7] hover:text-[#0E8A4E]">
            <span class="material-symbols-outlined text-[21px]">public</span>
            <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Portal Transparansi</span>
        </a>
    </div>

    {{-- Capsule 3: Settings / Users & Logout --}}
    <div class="pointer-events-auto bg-white rounded-full p-2 shadow-pill flex flex-col items-center gap-2">
        @if($user && $user->hasRole('keuangan'))
            <a href="{{ route('users.index') }}"
               class="group relative w-11 h-11 rounded-full flex items-center justify-center transition-all {{ request()->routeIs('users.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-500 hover:bg-[#F3F5F7] hover:text-slate-900' }}">
                <span class="material-symbols-outlined text-[21px]">settings</span>
                <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Manajemen Pengguna</span>
            </a>
        @endif

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="group relative w-11 h-11 rounded-full flex items-center justify-center text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-all">
                <span class="material-symbols-outlined text-[21px]">logout</span>
                <span class="pointer-events-none absolute left-full ml-3.5 px-3 py-1.5 rounded-full bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all z-50">Keluar</span>
            </button>
        </form>
    </div>
</aside>

{{-- Mobile Slide-Over Drawer --}}
<aside id="app-sidebar" class="lg:hidden fixed left-0 top-0 h-full w-72 bg-white rounded-r-3xl shadow-card-hover z-50 flex flex-col justify-between transform -translate-x-full transition-transform duration-200">
    <div class="flex flex-col overflow-y-auto p-5">
        <div class="flex items-center justify-between pb-5 mb-4 border-b border-slate-100">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-[#0E8A4E] text-white flex items-center justify-center shadow-emerald">
                    <span class="material-symbols-outlined text-xl">account_balance</span>
                </div>
                <div>
                    <span class="text-base font-extrabold text-slate-900 block leading-none">DanaOrmawa</span>
                    <span class="text-[11px] font-semibold text-[#0E8A4E]">UNU Workspace</span>
                </div>
            </a>
            <button type="button" onclick="toggleMobileSidebar()" class="w-9 h-9 rounded-full bg-[#F3F5F7] text-slate-500 flex items-center justify-center">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <nav class="space-y-1.5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                <span class="material-symbols-outlined text-xl">grid_view</span>
                <span>Beranda</span>
            </a>
            <a href="{{ route('anggaran.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('anggaran.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                <span class="material-symbols-outlined text-xl">account_balance_wallet</span>
                <span>Data Anggaran</span>
            </a>
            <a href="{{ route('proposal.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('proposal.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                <span class="material-symbols-outlined text-xl">description</span>
                <span>Proposal Kegiatan</span>
            </a>
            <a href="{{ route('lpj.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('lpj.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                <span class="material-symbols-outlined text-xl">receipt_long</span>
                <span>LPJ &amp; Nota</span>
            </a>
            @if($user && $user->hasRole('kemahasiswaan', 'keuangan'))
                <a href="{{ route('verifikasi.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('verifikasi.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                    <span class="material-symbols-outlined text-xl">verified</span>
                    <span>Verifikasi &amp; Pencairan</span>
                </a>
            @endif
            @if($user && $user->hasRole('dpm', 'kemahasiswaan', 'keuangan'))
                <a href="{{ route('realokasi.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('realokasi.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                    <span class="material-symbols-outlined text-xl">swap_horiz</span>
                    <span>Realokasi Dana</span>
                </a>
            @endif
            @if($user && $user->hasRole('keuangan'))
                <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('users.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                    <span class="material-symbols-outlined text-xl">manage_accounts</span>
                    <span>Manajemen Pengguna</span>
                </a>
            @endif
            <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-between px-4 py-3 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('notifikasi.*') ? 'bg-[#0E8A4E] text-white shadow-emerald' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                <span class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-xl">notifications</span>
                    <span>Notifikasi</span>
                </span>
                @if($unreadCount > 0)
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ request()->routeIs('notifikasi.*') ? 'bg-white text-[#0E8A4E]' : 'bg-[#0E8A4E] text-white' }}">{{ $unreadCount }}</span>
                @endif
            </a>
            <div class="pt-3 mt-3 border-t border-slate-100">
                <a href="{{ route('public.transparansi') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-[#0E8A4E]">
                    <span class="material-symbols-outlined text-xl">public</span>
                    <span>Transparansi Publik</span>
                </a>
            </div>
        </nav>
    </div>

    <div class="p-4 m-3 rounded-3xl bg-[#F3F5F7] flex items-center gap-3">
        <div class="w-10 h-10 rounded-full bg-[#0E8A4E] text-white text-xs font-bold flex items-center justify-center shrink-0">
            {{ $user?->initials ?? 'US' }}
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-bold text-slate-900 truncate">{{ $user?->nama }}</p>
            <p class="text-[11px] text-slate-500 truncate">{{ $roleLabel }}</p>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-9 h-9 rounded-full bg-white text-rose-500 hover:bg-rose-50 flex items-center justify-center shadow-xs" title="Keluar">
                <span class="material-symbols-outlined text-lg">logout</span>
            </button>
        </form>
    </div>
</aside>
