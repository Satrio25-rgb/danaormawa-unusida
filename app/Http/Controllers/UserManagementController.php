<?php

namespace App\Http\Controllers;

use App\Models\Ormawa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim($request->string('cari')->toString());

        $users = User::with('ormawa')
            ->when($cari !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('nama', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")
                ->orWhereHas('ormawa', fn ($o) => $o->where('nama_ormawa', 'like', "%{$cari}%"))))
            ->orderBy('role')->orderBy('nama')->orderBy('id_user')
            ->paginate(50)
            ->withQueryString();
        $ormawas = Ormawa::orderBy('nama_ormawa')->get();

        return view('users.index', [
            'users' => $users,
            'ormawas' => $ormawas,
            'cari' => $cari,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim($request->string('email')->toString())),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'regex:/^[^@]+@([a-zA-Z0-9-]+\.)?unusida\.ac\.id$/i', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:ormawa,dpm,kemahasiswaan,keuangan'],
            'id_ormawa' => ['nullable', 'required_if:role,ormawa', 'integer', 'exists:ormawa,id_ormawa'],
        ], [
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Gunakan email resmi kampus berdomain unusida.ac.id',
            'email.unique' => 'Email kampus tersebut sudah terdaftar.',
            'id_ormawa.required_if' => 'Pilih Ormawa untuk akun berperan Ormawa.',
        ]);

        $usernameBase = Str::slug(Str::before($validated['email'], '@'), '_');
        $username = $usernameBase;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = $usernameBase.'_'.$counter++;
        }

        $created = User::create([
            'nama' => $validated['nama'],
            'username' => $username,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'id_ormawa' => in_array($validated['role'], ['ormawa', 'dpm'], true) ? ($validated['id_ormawa'] ?? null) : null,
        ]);

        Log::info('admin.user.created', [
            'actor_id' => $request->user()->id_user,
            'target_id' => $created->id_user,
            'target_email' => $created->email,
            'role' => $created->role,
            'id_ormawa' => $created->id_ormawa,
        ]);

        return back()->with('success', 'Akun pengguna baru berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim($request->string('email')->toString())),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                'regex:/^[^@]+@([a-zA-Z0-9-]+\.)?unusida\.ac\.id$/i',
                Rule::unique('users', 'email')->ignore($user->id_user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:ormawa,dpm,kemahasiswaan,keuangan'],
            'id_ormawa' => ['nullable', 'required_if:role,ormawa', 'integer', 'exists:ormawa,id_ormawa'],
        ], [
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Gunakan email resmi kampus berdomain unusida.ac.id',
            'email.unique' => 'Email kampus tersebut sudah digunakan akun lain.',
            'id_ormawa.required_if' => 'Pilih Ormawa untuk akun berperan Ormawa.',
        ]);

        // Cegah kehilangan akses admin: akun Biro Keuangan terakhir tidak boleh diubah ke peran lain.
        if ($user->role === 'keuangan' && $user->status_aktif && $validated['role'] !== 'keuangan') {
            $adaKeuanganLain = User::where('role', 'keuangan')
                ->where('status_aktif', true)
                ->where('id_user', '!=', $user->id_user)
                ->exists();

            if (! $adaKeuanganLain) {
                throw ValidationException::withMessages([
                    'role' => 'Peran akun Biro Keuangan terakhir tidak dapat diubah. Buat atau tetapkan akun Biro Keuangan lain terlebih dahulu.',
                ]);
            }
        }

        $roleSebelumnya = $user->role;

        $payload = [
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'id_ormawa' => in_array($validated['role'], ['ormawa', 'dpm'], true) ? ($validated['id_ormawa'] ?? null) : null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
            // Putar token "ingat saya" agar cookie lama di semua perangkat tidak berlaku lagi.
            $payload['remember_token'] = Str::random(60);
            // Password yang dipasangkan orang lain bersifat sementara.
            $payload['wajib_ganti_password'] = ! $user->is($request->user());
        }

        $user->forceFill($payload)->save();

        $diubah = array_values(array_diff(
            array_keys($user->getChanges()),
            ['password', 'remember_token', 'wajib_ganti_password', 'updated_at']
        ));

        Log::info('admin.user.updated', [
            'actor_id' => $request->user()->id_user,
            'target_id' => $user->id_user,
            'target_email' => $user->email,
            'changed_fields' => $diubah,
            'role_from' => $roleSebelumnya,
            'role_to' => $user->role,
            'password_changed' => array_key_exists('password', $payload),
        ]);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        // Reset akun sendiri memutus sesi sebelum password sementara sempat terbaca.
        if ($user->is($request->user())) {
            return back()->with('error', 'Gunakan menu Ubah Password untuk akun Anda sendiri.');
        }

        $tempPassword = 'Unusida-'.Str::upper(Str::random(6));

        $user->forceFill([
            'password' => Hash::make($tempPassword),
            'remember_token' => Str::random(60),
            'wajib_ganti_password' => true,
        ])->save();

        // Password sementara sengaja TIDAK ikut dicatat di log.
        Log::info('admin.user.password_reset', [
            'actor_id' => $request->user()->id_user,
            'target_id' => $user->id_user,
            'target_email' => $user->email,
        ]);

        return back()->with(
            'success',
            sprintf(
                'Password akun %s (%s) berhasil direset. Password sementara: %s — segera salin dan serahkan ke pengurus baru.',
                $user->nama,
                $user->email,
                $tempPassword
            )
        );
    }

    public function ubahStatus(Request $request, User $user): RedirectResponse
    {
        // Status tujuan dikirim eksplisit agar kirim ganda tidak membalikkan status.
        $aktif = (bool) $request->validate(['status_aktif' => ['required', 'boolean']])['status_aktif'];

        // Sekaligus menjamin selalu ada minimal satu akun Biro Keuangan yang aktif.
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->forceFill([
            'status_aktif' => $aktif,
            'remember_token' => Str::random(60),
        ])->save();

        Log::info('admin.user.status', [
            'actor_id' => $request->user()->id_user,
            'target_id' => $user->id_user,
            'target_email' => $user->email,
            'status_aktif' => $aktif,
        ]);

        return back()->with('success', 'Akun '.$user->email.($aktif ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }
}
