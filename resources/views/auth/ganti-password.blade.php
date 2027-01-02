<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => 'Ganti Password - DanaOrmawa UNUSIDA'])
</head>
<body class="bg-canvas text-slate-900 min-h-screen flex items-center justify-center p-4">
    <main class="w-full max-w-md bg-white rounded-3xl shadow-card-hover p-8 space-y-5">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Ganti password dulu</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Password akun <strong class="[overflow-wrap:anywhere]">{{ auth()->user()->email }}</strong> masih password sementara. Buat password baru untuk melanjutkan.</p>
        </div>

        <x-alert />

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @foreach (['current_password' => 'Password Sementara', 'password' => 'Password Baru', 'password_confirmation' => 'Konfirmasi Password Baru'] as $nama => $label)
                <div>
                    <label for="{{ $nama }}" class="text-[11px] font-bold text-slate-500 block mb-1.5">{{ $label }}</label>
                    <input id="{{ $nama }}" type="password" name="{{ $nama }}" required @if($nama !== 'current_password') minlength="6" @endif
                           class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-sm focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                    @if($errors->passwordUpdate->has($nama))
                        <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $errors->passwordUpdate->first($nama) }}</p>
                    @endif
                </div>
            @endforeach
            <button type="submit" class="w-full h-12 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-sm font-bold">Simpan password baru</button>
        </form>

        <form action="{{ route('logout') }}" method="POST" class="text-center">
            @csrf
            <button type="submit" class="text-xs font-bold text-slate-500 hover:text-slate-900">Keluar</button>
        </form>
    </main>
</body>
</html>
