<?php

namespace App\Http\Controllers;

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

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->loginThrottle->clear($request, $credentials['email']);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, '.Auth::user()->nama.'!');
        }

        $this->loginThrottle->recordFailure($request, $credentials['email']);

        return back()
            ->withErrors(['email' => 'Email resmi kampus atau password tidak sesuai.'])
            ->onlyInput('email');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Cabut sesi & token "ingat saya" di perangkat lain; sesi yang sedang dipakai tetap valid.
        Auth::logoutOtherDevices($validated['password']);

        return back()->with('success', 'Password akun berhasil diperbarui.');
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
