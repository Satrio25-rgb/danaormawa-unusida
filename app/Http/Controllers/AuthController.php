<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginThrottleService $loginThrottle
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $normalizedEmail = strtolower(trim($request->string('email')->toString()));
        $request->merge(['email' => $normalizedEmail]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'regex:/^[^@]+@([a-zA-Z0-9-]+\.)?unusida\.ac\.id$/i'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Gunakan email resmi kampus berdomain unusida.ac.id',
            'password.required' => 'Password wajib diisi.',
        ]);

        $credentials = [
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
        ];

        $this->loginThrottle->ensureNotLocked($request, $credentials['email']);

        if (Auth::attemptWhen($credentials, fn (User $user): bool => $user->status_aktif, $request->boolean('remember'))) {
            $this->loginThrottle->clear($request, $credentials['email']);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, '.Auth::user()->nama.'!');
        }

        $this->loginThrottle->recordFailure($request, $credentials['email']);

        // Status akun hanya diberitahukan kepada yang memang tahu passwordnya.
        $pesan = Auth::validate($credentials)
            ? 'Akun Anda dinonaktifkan. Hubungi Biro Keuangan.'
            : 'Email resmi kampus atau password tidak sesuai.';

        return back()
            ->withErrors(['email' => $pesan])
            ->onlyInput('email');
    }

    public function showForcedPassword(Request $request): View|RedirectResponse
    {
        return $request->user()->wajib_ganti_password
            ? view('auth.ganti-password')
            : redirect()->route('dashboard');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $wajibGanti = $request->user()->wajib_ganti_password;

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
            'wajib_ganti_password' => false,
        ])->save();

        // Cabut sesi & token "ingat saya" di perangkat lain; sesi yang sedang dipakai tetap valid.
        Auth::logoutOtherDevices($validated['password']);

        return ($wajibGanti ? redirect()->route('dashboard') : back())
            ->with('success', 'Password akun berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.transparansi')
            ->with('success', 'Anda telah keluar dari sistem.');
    }
}
