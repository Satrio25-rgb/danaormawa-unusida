@extends('layouts.app', ['title' => 'Manajemen Pengguna - DanaOrmawa UNUSIDA', 'pageTitle' => 'Manajemen Pengguna'])

@section('content')
<div class="flex flex-col gap-6">
    <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
        Manajemen <span class="text-slate-400 font-semibold">Pengguna</span>
    </h1>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Tambah Pengguna --}}
        <div class="lg:col-span-4 fintech-card p-6 space-y-5">
            <h2 class="text-base font-extrabold text-slate-900">Tambah Pengguna Baru</h2>

            <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="create_nama" class="text-[11px] font-bold text-slate-500 block mb-1.5">Nama Lengkap</label>
                    <input id="create_nama" name="nama" value="{{ old('nama') }}" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                </div>
                <div>
                    <label for="create_email" class="text-[11px] font-bold text-slate-500 block mb-1.5">Email Kampus (@unusida.ac.id)</label>
                    <input id="create_email" type="email" name="email" value="{{ old('email') }}" required placeholder="nama@unusida.ac.id" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                    @error('email')
                        <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="create_password" class="text-[11px] font-bold text-slate-500 block mb-1.5">Password</label>
                    <input id="create_password" type="password" name="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                </div>
                <div>
                    <label for="create_role" class="text-[11px] font-bold text-slate-500 block mb-1.5">Role</label>
                    <select id="create_role" name="role" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                        <option value="ormawa" @selected(old('role') === 'ormawa')>Ormawa</option>
                        <option value="dpm" @selected(old('role') === 'dpm')>DPM</option>
                        <option value="kemahasiswaan" @selected(old('role') === 'kemahasiswaan')>Biro Kemahasiswaan</option>
                        <option value="keuangan" @selected(old('role') === 'keuangan')>Biro Keuangan</option>
                    </select>
                </div>
                <div>
                    <label for="create_ormawa" class="text-[11px] font-bold text-slate-500 block mb-1.5">Ormawa (wajib untuk role Ormawa)</label>
                    <select id="create_ormawa" name="id_ormawa" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                        <option value="">-- Tidak Terikat Ormawa --</option>
                        @foreach($ormawas as $orm)
                            <option value="{{ $orm->id_ormawa }}" @selected((int) old('id_ormawa') === (int) $orm->id_ormawa)>{{ $orm->nama_ormawa }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="w-full py-3 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald transition-all">
                    Simpan Pengguna
                </button>
            </form>
        </div>

        {{-- Daftar Pengguna --}}
        <div class="lg:col-span-8 fintech-card p-6">
            <div class="flex items-center justify-between pb-4 mb-2 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Daftar Akun Kampus</h2>
                <span class="px-3 py-1 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-xs font-bold">{{ $users->total() }} Akun</span>
            </div>

            <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2 py-3">
                <input type="text" name="cari" value="{{ $cari }}" aria-label="Cari pengguna" placeholder="Cari nama, email, atau Ormawa"
                       class="flex-1 min-w-0 px-4 py-2.5 rounded-full bg-[#F3F5F7] text-sm focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] text-white text-xs font-bold">Cari</button>
                @if ($cari !== '')
                    <a href="{{ route('users.index') }}" class="px-3 py-2.5 text-xs font-bold text-slate-500">Hapus</a>
                @endif
            </form>

            <div class="overflow-x-auto -mx-2 px-2">
                <table class="tabel-kartu w-full text-left border-separate border-spacing-y-1.5">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="pb-2 pl-3">Pengguna &amp; Email</th>
                            <th class="pb-2 px-3">Role &amp; Ormawa</th>
                            <th class="pb-2 pr-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        @forelse($users as $u)
                            <tr class="hover:bg-[#F7F9FA] transition-colors">
                                <td class="py-3.5 pl-3 pr-3 rounded-l-2xl">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-[#E7F5EE] text-[#0E8A4E] text-xs font-extrabold flex items-center justify-center shrink-0">
                                            {{ $u->initials }}
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-900 block">{{ $u->nama }}</span>
                                            <span class="text-xs font-mono text-slate-500 block [overflow-wrap:anywhere]">{{ $u->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Role &amp; Ormawa" class="py-3.5 px-3">
                                    <span class="inline-block px-3 py-1 rounded-full bg-[#F3F5F7] text-slate-700 text-[11px] font-bold uppercase whitespace-nowrap">{{ $u->role }}</span>
                                    @unless($u->status_aktif)
                                        <span class="inline-block px-3 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold">Nonaktif</span>
                                    @endunless
                                    @if($u->ormawa && $u->ormawa->nama_ormawa !== $u->nama)
                                        <span class="block mt-1 text-xs font-medium text-slate-600">{{ $u->ormawa->nama_ormawa }}</span>
                                    @endif
                                </td>
                                <td data-aksi class="py-3.5 pr-3 pl-3 text-right rounded-r-2xl whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            data-action="{{ route('users.update', $u) }}"
                                            data-nama="{{ $u->nama }}"
                                            data-email="{{ $u->email }}"
                                            data-role="{{ $u->role }}"
                                            data-ormawa="{{ $u->id_ormawa ?? '' }}"
                                            onclick="openEditUserModal(this)"
                                            class="px-3.5 py-1.5 rounded-full bg-[#F3F5F7] hover:bg-[#0E8A4E] text-slate-700 hover:text-white text-xs font-bold transition-colors"
                                        >
                                            Edit
                                        </button>
                                        @unless($u->is(auth()->user()))
                                            <form action="{{ route('users.reset-password', $u) }}" method="POST"
                                                  data-confirm="Reset password untuk akun {{ $u->email }}? Password sementara baru akan dibuat untuk estafet kepengurusan.">
                                                @csrf
                                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-amber-50 hover:bg-amber-500 text-amber-700 hover:text-white text-xs font-bold transition-colors">
                                                    Reset Password
                                                </button>
                                            </form>
                                            <form action="{{ route('users.status', $u) }}" method="POST"
                                                  data-confirm="{{ $u->status_aktif ? 'Nonaktifkan akun '.$u->email.'? Pengguna langsung dikeluarkan dan tidak bisa masuk sampai diaktifkan kembali.' : 'Aktifkan kembali akun '.$u->email.'?' }}">
                                                @csrf
                                                <input type="hidden" name="status_aktif" value="{{ $u->status_aktif ? 0 : 1 }}">
                                                <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ $u->status_aktif ? 'bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white' : 'bg-[#E7F5EE] hover:bg-[#0E8A4E] text-[#0E8A4E] hover:text-white' }}">
                                                    {{ $u->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-10 text-center text-sm text-slate-400">Tidak ada akun yang cocok dengan pencarian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $users->links('layouts.partials.pagination') }}
        </div>
    </div>
</div>

{{-- Modal Edit Pengguna --}}
<div id="edit-user-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" onclick="if(event.target === this) closeEditUserModal()">
    <div class="bg-white rounded-3xl shadow-card-hover w-full max-w-md p-6 space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900">Edit Pengguna</h3>
            <button type="button" onclick="closeEditUserModal()" class="w-8 h-8 rounded-full bg-[#F3F5F7] hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <form id="edit-user-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_nama" class="text-[11px] font-bold text-slate-500 block mb-1.5">Nama Lengkap</label>
                <input id="edit_nama" name="nama" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
            </div>
            <div>
                <label for="edit_email" class="text-[11px] font-bold text-slate-500 block mb-1.5">Email Kampus (@unusida.ac.id)</label>
                <input id="edit_email" type="email" name="email" required placeholder="nama@unusida.ac.id" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
            </div>
            <div>
                <label for="edit_password" class="text-[11px] font-bold text-slate-500 block mb-1.5">Password Baru (Opsional)</label>
                <input id="edit_password" type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
            </div>
            <div>
                <label for="edit_role" class="text-[11px] font-bold text-slate-500 block mb-1.5">Role</label>
                <select id="edit_role" name="role" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                    <option value="ormawa">Ormawa</option>
                    <option value="dpm">DPM</option>
                    <option value="kemahasiswaan">Biro Kemahasiswaan</option>
                    <option value="keuangan">Biro Keuangan</option>
                </select>
            </div>
            <div>
                <label for="edit_ormawa" class="text-[11px] font-bold text-slate-500 block mb-1.5">Ormawa (wajib untuk role Ormawa)</label>
                <select id="edit_ormawa" name="id_ormawa" class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                    <option value="">-- Tidak Terikat Ormawa --</option>
                    @foreach($ormawas as $orm)
                        <option value="{{ $orm->id_ormawa }}">{{ $orm->nama_ormawa }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditUserModal()" class="px-4 py-2.5 rounded-full bg-[#F3F5F7] text-slate-700 text-xs font-bold">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditUserModal(btn) {
    const modal = document.getElementById('edit-user-modal');
    const form = document.getElementById('edit-user-form');
    if (!modal || !form) return;

    form.action = btn.dataset.action;
    document.getElementById('edit_nama').value = btn.dataset.nama || '';
    document.getElementById('edit_email').value = btn.dataset.email || '';
    document.getElementById('edit_password').value = '';
    document.getElementById('edit_role').value = btn.dataset.role || 'ormawa';
    document.getElementById('edit_ormawa').value = btn.dataset.ormawa || '';
    wajibkanOrmawa('edit');
    modal.classList.remove('hidden');
}

// Pilihan Ormawa hanya wajib bila role-nya Ormawa.
function wajibkanOrmawa(form) {
    const role = document.getElementById(form + '_role');
    const ormawa = document.getElementById(form + '_ormawa');
    if (role && ormawa) ormawa.required = role.value === 'ormawa';
}

['create', 'edit'].forEach((form) => {
    document.getElementById(form + '_role')?.addEventListener('change', () => wajibkanOrmawa(form));
    wajibkanOrmawa(form);
});

function closeEditUserModal() {
    document.getElementById('edit-user-modal')?.classList.add('hidden');
}
</script>
@endpush
