@props(['pageTitle' => 'DanaOrmawa UNUSIDA'])

@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadNotifikasiCount() : 0;
    $roleLabel = match ($user?->role) {
        'keuangan' => 'Biro Keuangan',
        'kemahasiswaan' => 'Biro Kemahasiswaan',
        'dpm' => 'Komisi Keuangan DPM',
        default => $user?->ormawa?->nama_ormawa ?? 'Ormawa',
    };

    $canVerify = $user && $user->hasRole('kemahasiswaan', 'keuangan');
    $canRealokasi = $user && $user->hasRole('dpm', 'kemahasiswaan', 'keuangan');
@endphp

<header class="sticky top-4 z-40 px-3 sm:px-4 md:px-6">
    <div class="max-w-7xl mx-auto h-16 bg-white/95 backdrop-blur-xl rounded-full shadow-pill px-2.5 sm:px-4 md:px-6 flex items-center justify-between gap-2 sm:gap-4">
        {{-- Left: Mobile Menu Button + Logo --}}
        <div class="flex items-center gap-1.5 sm:gap-2.5 min-w-0">
            <button type="button" onclick="toggleMobileNav()" class="lg:hidden shrink-0 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#F3F5F7] hover:bg-slate-200/70 text-slate-700 flex items-center justify-center transition-colors" aria-label="Buka menu navigasi">
                <span class="material-symbols-outlined text-xl">menu</span>
            </button>

            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0 group">
                <div class="hidden min-[400px]:flex shrink-0 w-10 h-10 rounded-2xl bg-gradient-to-br from-[#0E8A4E] to-[#085E34] text-white items-center justify-center shadow-emerald transition-transform group-hover:scale-105">
                    <span class="material-symbols-outlined text-[21px]">account_balance</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[17px] font-extrabold tracking-tight text-slate-900 leading-none truncate">DanaOrmawa</span>
                        <span class="hidden sm:inline-block px-1.5 py-0.5 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[10px] font-bold tracking-wide">UNUSIDA</span>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 leading-tight mt-0.5 hidden sm:block max-w-[170px] truncate">{{ $roleLabel }}</span>
                </div>
            </a>
        </div>

        {{-- Center: Top Pill Navigation Container --}}
        <nav class="hidden lg:flex items-center gap-1 bg-[#F3F5F7] p-1.5 rounded-full" aria-label="Navigasi Utama">
            <a href="{{ route('dashboard') }}"
               class="px-4 py-2 rounded-full text-[13px] transition-all {{ request()->routeIs('dashboard') ? 'bg-white text-slate-900 font-bold shadow-sm' : 'text-slate-500 font-medium hover:text-slate-900' }}">
                Beranda
            </a>

            <a href="{{ route('proposal.index') }}"
               class="px-4 py-2 rounded-full text-[13px] transition-all {{ request()->routeIs('proposal.*') ? 'bg-white text-slate-900 font-bold shadow-sm' : 'text-slate-500 font-medium hover:text-slate-900' }}">
                Proposal
            </a>

            @if($canVerify)
                <a href="{{ route('verifikasi.index', ['tab' => $user->hasRole('keuangan') ? 'pencairan' : 'proposal']) }}"
                   class="px-4 py-2 rounded-full text-[13px] transition-all {{ request()->routeIs('verifikasi.*') ? 'bg-white text-slate-900 font-bold shadow-sm' : 'text-slate-500 font-medium hover:text-slate-900' }}">
                    {{ $user->hasRole('keuangan') ? 'Pencairan' : 'Verifikasi' }}
                </a>
            @endif

            <a href="{{ route('anggaran.index') }}"
               class="px-4 py-2 rounded-full text-[13px] transition-all {{ request()->routeIs('anggaran.*') ? 'bg-white text-slate-900 font-bold shadow-sm' : 'text-slate-500 font-medium hover:text-slate-900' }}">
                Anggaran
            </a>

            <a href="{{ route('lpj.index') }}"
               class="px-4 py-2 rounded-full text-[13px] transition-all {{ request()->routeIs('lpj.*') ? 'bg-white text-slate-900 font-bold shadow-sm' : 'text-slate-500 font-medium hover:text-slate-900' }}">
                LPJ &amp; Nota
            </a>

            @if($canRealokasi)
                <a href="{{ route('realokasi.index') }}"
                   class="px-4 py-2 rounded-full text-[13px] transition-all {{ request()->routeIs('realokasi.*') ? 'bg-white text-slate-900 font-bold shadow-sm' : 'text-slate-500 font-medium hover:text-slate-900' }}">
                    Realokasi
                </a>
            @else
                <a href="{{ route('public.transparansi') }}"
                   class="px-4 py-2 rounded-full text-[13px] transition-all text-slate-500 font-medium hover:text-slate-900">
                    Transparansi
                </a>
            @endif
        </nav>

        {{-- Right: Search, Notification Bell, Profile Dropdown --}}
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <button type="button" onclick="toggleQuickSearch()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#F3F5F7] hover:bg-slate-200/70 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-colors" title="Pencarian Cepat">
                <span class="material-symbols-outlined text-[20px]">search</span>
            </button>

            <a href="{{ route('notifikasi.index') }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#F3F5F7] hover:bg-slate-200/70 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-colors relative" title="Notifikasi">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                @if($unreadCount > 0)
                    <span class="absolute top-2 right-2.5 w-2.5 h-2.5 rounded-full bg-[#0E8A4E] ring-2 ring-white"></span>
                @endif
            </a>

            <div class="relative">
                <button type="button" onclick="toggleProfileMenu()" class="flex items-center gap-2 pl-1 pr-1 xl:pr-2.5 py-1 rounded-full bg-[#F3F5F7] hover:bg-slate-200/70 transition-colors">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#0E8A4E] to-[#075931] text-white text-xs font-bold flex items-center justify-center shadow-sm">
                        {{ $user?->initials ?? 'US' }}
                    </div>
                    <span class="hidden xl:inline text-xs font-bold text-slate-800 max-w-[110px] truncate">{{ $user?->nama }}</span>
                    <span class="hidden xl:inline-flex text-slate-400"><span class="material-symbols-outlined text-base">expand_more</span></span>
                </button>

                <div id="profile-dropdown" class="hidden absolute right-0 mt-3 w-64 bg-white rounded-3xl shadow-card-hover p-2 z-50 ring-1 ring-slate-900/[0.05]">
                    <div class="px-3.5 py-3 border-b border-slate-100">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $user?->nama }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $roleLabel }}</p>
                    </div>
                    <div class="py-1.5 space-y-0.5">
                        <button type="button" onclick="openChangePasswordModal()" class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-2xl text-xs font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-slate-900 transition-colors">
                            <span class="material-symbols-outlined text-lg text-slate-500">key</span>
                            <span>Ubah Password</span>
                        </button>
                        <a href="{{ route('public.transparansi') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-2xl text-xs font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-slate-900 transition-colors">
                            <span class="material-symbols-outlined text-lg text-[#0E8A4E]">public</span>
                            <span>Transparansi Publik</span>
                        </a>
                        @if($user && $user->hasRole('keuangan'))
                            <a href="{{ route('users.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-2xl text-xs font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-slate-900 transition-colors">
                                <span class="material-symbols-outlined text-lg text-slate-500">manage_accounts</span>
                                <span>Manajemen Pengguna</span>
                            </a>
                        @endif
                    </div>
                    <div class="pt-1 border-t border-slate-100">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-2xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                                <span class="material-symbols-outlined text-lg">logout</span>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile Navigation Dropdown (Replacing Sidebar Drawer) --}}
    <div id="mobile-nav-menu" class="hidden lg:hidden max-w-7xl mx-auto mt-2.5 bg-white rounded-3xl shadow-card-hover p-3 ring-1 ring-slate-900/[0.05]">
        <nav class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
            <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#0E8A4E] text-white' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                Beranda
            </a>
            <a href="{{ route('proposal.index') }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-colors {{ request()->routeIs('proposal.*') ? 'bg-[#0E8A4E] text-white' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                Proposal
            </a>
            @if($canVerify)
                <a href="{{ route('verifikasi.index', ['tab' => $user->hasRole('keuangan') ? 'pencairan' : 'proposal']) }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-colors {{ request()->routeIs('verifikasi.*') ? 'bg-[#0E8A4E] text-white' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                    {{ $user->hasRole('keuangan') ? 'Pencairan' : 'Verifikasi' }}
                </a>
            @endif
            <a href="{{ route('anggaran.index') }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-colors {{ request()->routeIs('anggaran.*') ? 'bg-[#0E8A4E] text-white' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                Anggaran
            </a>
            <a href="{{ route('lpj.index') }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-colors {{ request()->routeIs('lpj.*') ? 'bg-[#0E8A4E] text-white' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                LPJ &amp; Nota
            </a>
            @if($canRealokasi)
                <a href="{{ route('realokasi.index') }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-colors {{ request()->routeIs('realokasi.*') ? 'bg-[#0E8A4E] text-white' : 'text-slate-600 hover:bg-[#F3F5F7]' }}">
                    Realokasi
                </a>
            @endif
            <a href="{{ route('public.transparansi') }}" class="px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 hover:bg-[#F3F5F7] transition-colors">
                Transparansi
            </a>
        </nav>
    </div>
</header>

{{-- Quick Search Modal --}}
<div id="quick-search-modal" class="hidden fixed inset-0 z-50 bg-slate-900/25 backdrop-blur-xs flex items-start justify-center pt-24 px-4" onclick="if(event.target === this) toggleQuickSearch()">
    <div class="w-full max-w-lg bg-white rounded-3xl shadow-card-hover p-5">
        <form action="{{ $canVerify ? route('verifikasi.index') : route('public.transparansi') }}" method="GET" class="flex items-center gap-3 bg-[#F3F5F7] rounded-full px-4 py-2.5">
            <span class="material-symbols-outlined text-slate-400">search</span>
            <input id="quick-search-input" name="q" type="text" placeholder="Cari kegiatan, proposal, atau Ormawa..." class="w-full bg-transparent text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none"/>
            <button type="submit" class="px-4 py-1.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold transition-colors shrink-0">Cari</button>
        </form>
        <div class="mt-3 flex flex-wrap items-center gap-2 px-1">
            <a href="{{ route('proposal.index') }}" class="px-3 py-1 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-medium text-slate-600 transition-colors">Proposal</a>
            <a href="{{ route('lpj.index') }}" class="px-3 py-1 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-medium text-slate-600 transition-colors">LPJ &amp; Nota</a>
            <a href="{{ route('anggaran.index') }}" class="px-3 py-1 rounded-full bg-[#F3F5F7] hover:bg-[#E7F5EE] hover:text-[#0E8A4E] text-xs font-medium text-slate-600 transition-colors">Anggaran</a>
        </div>
    </div>
</div>

{{-- Modal Ubah Password (Estafet Kepengurusan) --}}
<div id="change-password-modal" class="{{ $errors->passwordUpdate->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" onclick="if(event.target === this) closeChangePasswordModal()">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-card-hover p-6 space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900">Ubah Password Akun</h3>
            <button type="button" onclick="closeChangePasswordModal()" class="w-8 h-8 rounded-full bg-[#F3F5F7] hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="text-[11px] font-bold text-slate-500 block mb-1.5">Password Lama</label>
                <input id="current_password" type="password" name="current_password" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                @if($errors->passwordUpdate->has('current_password'))
                    <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $errors->passwordUpdate->first('current_password') }}</p>
                @endif
            </div>
            <div>
                <label for="new_password" class="text-[11px] font-bold text-slate-500 block mb-1.5">Password Baru</label>
                <input id="new_password" type="password" name="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                @if($errors->passwordUpdate->has('password'))
                    <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $errors->passwordUpdate->first('password') }}</p>
                @endif
            </div>
            <div>
                <label for="new_password_confirmation" class="text-[11px] font-bold text-slate-500 block mb-1.5">Konfirmasi Password Baru</label>
                <input id="new_password_confirmation" type="password" name="password_confirmation" required minlength="6" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeChangePasswordModal()" class="px-4 py-2.5 rounded-full bg-[#F3F5F7] text-slate-700 text-xs font-bold">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald">Simpan Password</button>
            </div>
        </form>
    </div>
</div>
