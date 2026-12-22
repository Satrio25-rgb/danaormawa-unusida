<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => 'Masuk - DanaOrmawa UNUSIDA'])
</head>
<body class="bg-canvas text-slate-900 min-h-screen flex items-center justify-center p-4 md:p-6">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 bg-white rounded-3xl shadow-card-hover overflow-hidden">
        {{-- Left Branding Panel --}}
        <div class="lg:col-span-5 emerald-virtual-card text-white p-8 md:p-10 flex flex-col justify-between">
            <div class="relative z-10 space-y-6">
                <a href="{{ route('public.transparansi') }}" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-semibold backdrop-blur-md transition-all">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    <span>Kembali ke Portal Publik</span>
                </a>

                <div class="space-y-3 pt-4">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">account_balance</span>
                    </div>
                    <h1 class="text-3xl font-extrabold tracking-tight">DanaOrmawa <span class="text-[#B8E6CE]">UNUSIDA</span></h1>
                    <p class="text-sm text-white/80 leading-relaxed">
                        Sistem Pengelolaan &amp; Transparansi Dana Ormawa Universitas Nahdlatul Ulama Sidoarjo.
                    </p>
                </div>
            </div>

            {{-- Akun demo hanya untuk development di laptop --}}
            @env('local')
            <div class="relative z-10 pt-8 mt-8 border-t border-white/15 space-y-3">
                <span class="text-[11px] font-bold uppercase tracking-wider text-white/70 block">Akun Demo (Password: password)</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                    <button type="button" onclick="fillDemo('himainformatika@unusida.ac.id')" class="text-left p-3 rounded-2xl bg-white/10 hover:bg-white/20 backdrop-blur-xs transition-all">
                        <strong class="block font-bold truncate">himainformatika@unusida.ac.id</strong>
                        <span class="text-white/75 text-[11px]">HIMA Teknik Informatika</span>
                    </button>
                    <button type="button" onclick="fillDemo('dpm@unusida.ac.id')" class="text-left p-3 rounded-2xl bg-white/10 hover:bg-white/20 backdrop-blur-xs transition-all">
                        <strong class="block font-bold truncate">dpm@unusida.ac.id</strong>
                        <span class="text-white/75 text-[11px]">DPM Universitas</span>
                    </button>
                    <button type="button" onclick="fillDemo('birokemahasiswaan@unusida.ac.id')" class="text-left p-3 rounded-2xl bg-white/10 hover:bg-white/20 backdrop-blur-xs transition-all">
                        <strong class="block font-bold truncate">birokemahasiswaan@unusida.ac.id</strong>
                        <span class="text-white/75 text-[11px]">Biro Kemahasiswaan</span>
                    </button>
                    <button type="button" onclick="fillDemo('birokeuangan@unusida.ac.id')" class="text-left p-3 rounded-2xl bg-white/10 hover:bg-white/20 backdrop-blur-xs transition-all">
                        <strong class="block font-bold truncate">birokeuangan@unusida.ac.id</strong>
                        <span class="text-white/75 text-[11px]">Biro Keuangan</span>
                    </button>
                </div>
            </div>
            @endenv
        </div>

        {{-- Right Login Form --}}
        <div class="lg:col-span-7 p-8 md:p-12 flex flex-col justify-center">
            <div class="mb-7">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-[11px] font-bold uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0E8A4E]"></span>
                    Email Resmi Kampus
                </span>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-3 tracking-tight">Masuk ke Workspace</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Gunakan email resmi Ormawa/Biro (<strong>@unusida.ac.id</strong>) dari Tim IT Kampus.</p>
            </div>

            <x-alert />

            <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                @csrf

                <div class="space-y-2">
                    <label for="email" class="text-xs font-bold text-slate-700 block">Email Resmi Kampus</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg">mail</span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                               class="w-full h-12 pl-11 pr-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all"
                               placeholder="contoh: himainformatika@unusida.ac.id"/>
                    </div>
                    @error('email')
                        <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="password" class="text-xs font-bold text-slate-700 block">Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg">lock</span>
                        <input id="password" name="password" type="password" required
                               class="w-full h-12 pl-11 pr-4 rounded-2xl bg-[#F3F5F7] text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30 transition-all"
                               placeholder="••••••••"/>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded-md border-slate-300 text-[#0E8A4E] focus:ring-[#0E8A4E] accent-[#0E8A4E]"/>
                        <span class="text-xs font-medium text-slate-500">Ingat sesi login saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full h-12 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-sm font-bold shadow-emerald transition-all flex items-center justify-center gap-2">
                    <span>Masuk Sekarang</span>
                    <span class="material-symbols-outlined text-lg">arrow_forward</span>
                </button>
            </form>
        </div>
    </div>

    @env('local')
    <script>
        function fillDemo(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
    @endenv
</body>
</html>
