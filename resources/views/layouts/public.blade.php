<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('layouts.partials.head', ['title' => $title ?? 'DanaOrmawa UNUSIDA - Portal Transparansi Dana Ormawa'])
</head>
<body class="bg-canvas text-slate-900 antialiased min-h-screen flex flex-col">
    {{-- Top Floating Navigation Bar --}}
    <header class="sticky top-4 z-40 px-3 sm:px-4 md:px-6">
        <div class="max-w-7xl mx-auto h-16 bg-white/95 backdrop-blur-xl rounded-full shadow-pill px-2.5 sm:px-4 md:px-6 flex items-center justify-between gap-2 sm:gap-4">
            {{-- Left: Logo --}}
            <a href="{{ route('public.transparansi') }}" class="flex items-center gap-2.5 shrink-0 group">
                <div class="hidden min-[340px]:flex w-10 h-10 rounded-2xl bg-gradient-to-br from-[#0E8A4E] to-[#085E34] text-white items-center justify-center shadow-emerald transition-transform group-hover:scale-105">
                    <span class="material-symbols-outlined text-[21px]">account_balance</span>
                </div>
                <div class="flex flex-col">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[17px] font-extrabold tracking-tight text-slate-900 leading-none">DanaOrmawa</span>
                        <span class="hidden sm:inline-block px-2 py-0.5 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[10px] font-bold tracking-wide">UNUSIDA</span>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 leading-tight mt-0.5 hidden sm:block">Portal Transparansi Publik</span>
                </div>
            </a>

            {{-- Center: Clean Section Navigation with Dynamic Active Pill --}}
            <nav id="public-top-nav" class="hidden md:flex items-center gap-1 bg-[#F3F5F7] p-1.5 rounded-full" aria-label="Navigasi Halaman">
                <a href="#ringkasan-dana" data-nav-target="ringkasan-dana" class="public-nav-link px-4 py-2 rounded-full bg-white text-slate-900 font-bold text-[13px] shadow-sm transition-all">
                    Ringkasan Dana
                </a>
                <a href="#daftar-ormawa" data-nav-target="daftar-ormawa" class="public-nav-link px-4 py-2 rounded-full text-slate-500 hover:text-slate-900 font-medium text-[13px] transition-all">
                    Daftar 32 Ormawa
                </a>
            </nav>

            {{-- Right: Quick Search Focus + Login Internal --}}
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <button type="button" onclick="focusOrmawaSearch()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#F3F5F7] hover:bg-slate-200/70 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-colors" title="Cari nama Ormawa">
                    <span class="material-symbols-outlined text-[20px]">search</span>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald transition-all">
                        <span class="material-symbols-outlined text-base">grid_view</span>
                        <span>Workspace</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald transition-all">
                        <span class="material-symbols-outlined text-base">login</span>
                        <span>Login<span class="hidden sm:inline"> Pengurus</span></span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 pt-7 pb-14 px-4 md:px-6">
        <div class="w-full max-w-7xl mx-auto">
            <x-alert />
            @yield('content')
        </div>
    </main>

    {{-- Clean Footer --}}
    <footer class="px-4 md:px-6 pb-8">
        <div class="max-w-7xl mx-auto bg-white rounded-3xl shadow-card p-8 md:p-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-8 border-b border-slate-100">
                <div class="md:col-span-5 space-y-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-2xl bg-[#0E8A4E] text-white flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg">account_balance</span>
                        </div>
                        <span class="text-base font-extrabold text-slate-900">DanaOrmawa <span class="text-[#0E8A4E]">UNUSIDA</span></span>
                    </div>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-md">
                        Laman keterbukaan resmi dana Organisasi Kemahasiswaan Universitas Nahdlatul Ulama Sidoarjo (UNUSIDA) agar seluruh mahasiswa dapat memantau penggunaan anggaran secara jujur dan mudah dipahami.
                    </p>
                </div>

                <div class="md:col-span-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Standar Pagu Tahunan</h4>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li class="flex items-center justify-between"><span>BEM Universitas</span><strong class="text-slate-900 tabular-nums">Rp 13.749.310</strong></li>
                        <li class="flex items-center justify-between"><span>DPM Universitas</span><strong class="text-slate-900 tabular-nums">Rp 9.614.565</strong></li>
                        <li class="flex items-center justify-between"><span>BEM Fakultas</span><strong class="text-slate-900 tabular-nums">Rp 5.971.200</strong></li>
                        <li class="flex items-center justify-between"><span>HIMA &amp; UKM</span><strong class="text-slate-900 tabular-nums">Rp 4.091.205</strong></li>
                    </ul>
                </div>

                <div class="md:col-span-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Aturan Keterbukaan &amp; Evaluasi</h4>
                    <p class="text-xs text-slate-500 leading-relaxed mb-3">
                        Setiap Ormawa wajib menyerap minimal <strong>50% dana dalam 6 bulan</strong>. Ringkasan LPJ yang sudah diperiksa Biro Kemahasiswaan &amp; Keuangan ditampilkan terbuka untuk mahasiswa.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <span class="px-3 py-1 rounded-full bg-[#F3F5F7] text-[11px] font-semibold text-slate-600">Biro Kemahasiswaan</span>
                        <span class="px-3 py-1 rounded-full bg-[#F3F5F7] text-[11px] font-semibold text-slate-600">Biro Keuangan</span>
                        <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[11px] font-semibold text-[#0E8A4E]">DPM UNUSIDA</span>
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <span>&copy; {{ date('Y') }} DanaOrmawa UNUSIDA &mdash; Universitas Nahdlatul Ulama Sidoarjo.</span>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] font-semibold">
                    <span class="w-2 h-2 rounded-full bg-[#0E8A4E]"></span>
                    <span>Data Terbuka Mahasiswa</span>
                </div>
            </div>
        </div>
    </footer>

    <script>
        function focusOrmawaSearch() {
            const input = document.getElementById('ormawa-search-input');
            if (!input) return;
            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => input.focus(), 300);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const navLinks = Array.from(document.querySelectorAll('#public-top-nav .public-nav-link'));
            if (!navLinks.length) return;

            const activeClasses = ['bg-white', 'text-slate-900', 'font-bold', 'shadow-sm'];
            const inactiveClasses = ['text-slate-500', 'hover:text-slate-900', 'font-medium'];

            let clickLockUntil = 0;

            function setActiveNav(targetId) {
                navLinks.forEach((link) => {
                    const isActive = link.dataset.navTarget === targetId;
                    if (isActive) {
                        link.classList.remove(...inactiveClasses);
                        link.classList.add(...activeClasses);
                        link.setAttribute('aria-current', 'page');
                    } else {
                        link.classList.remove(...activeClasses);
                        link.classList.add(...inactiveClasses);
                        link.removeAttribute('aria-current');
                    }
                });
            }

            // 1. Click handler: pindahkan pil aktif seketika saat diklik
            navLinks.forEach((link) => {
                link.addEventListener('click', () => {
                    const targetId = link.dataset.navTarget;
                    if (!targetId) return;
                    clickLockUntil = Date.now() + 700;
                    setActiveNav(targetId);
                });
            });

            // 2. IntersectionObserver + guard posisi atas halaman saat scroll
            const ringkasanSection = document.getElementById('ringkasan-dana');
            const daftarSection = document.getElementById('daftar-ormawa');

            if (ringkasanSection && daftarSection && 'IntersectionObserver' in window) {
                const observer = new IntersectionObserver(
                    (entries) => {
                        if (Date.now() < clickLockUntil) return;

                        if (window.scrollY < 100) {
                            setActiveNav('ringkasan-dana');
                            return;
                        }

                        entries.forEach((entry) => {
                            if (entry.target.id === 'daftar-ormawa') {
                                if (entry.isIntersecting) {
                                    setActiveNav('daftar-ormawa');
                                } else if (entry.boundingClientRect.top > 180) {
                                    setActiveNav('ringkasan-dana');
                                }
                            }
                        });
                    },
                    {
                        root: null,
                        rootMargin: '-120px 0px -55% 0px',
                        threshold: [0, 0.1],
                    }
                );

                observer.observe(ringkasanSection);
                observer.observe(daftarSection);

                window.addEventListener('scroll', () => {
                    if (Date.now() < clickLockUntil) return;

                    const daftarTop = daftarSection.getBoundingClientRect().top;
                    if (window.scrollY < 100 || daftarTop > 180) {
                        setActiveNav('ringkasan-dana');
                    } else {
                        setActiveNav('daftar-ormawa');
                    }
                }, { passive: true });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
