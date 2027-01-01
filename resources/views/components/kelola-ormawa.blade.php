@props(['ormawas'])

<div class="fintech-card p-6 space-y-4">
    <h2 class="text-base font-extrabold text-slate-900">Kelola Ormawa</h2>
    <div class="overflow-x-auto -mx-2 px-2">
        <table class="tabel-kartu w-full text-left border-separate border-spacing-y-1.5">
            <thead>
                <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    <th class="pb-2 pl-3">Nama Ormawa</th>
                    <th class="pb-2 px-3">Jenis</th>
                    <th class="pb-2 px-3">Status</th>
                    <th class="pb-2 pr-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                @foreach($ormawas as $ormawa)
                    <tr class="hover:bg-[#F7F9FA] transition-colors">
                        <td class="py-3 pl-3 pr-3 rounded-l-2xl font-bold text-slate-900">{{ $ormawa->nama_ormawa }}</td>
                        <td data-label="Jenis" class="py-3 px-3 text-xs font-medium text-slate-600 whitespace-nowrap">{{ $ormawa->jenis_ormawa }}</td>
                        <td data-label="Status" class="py-3 px-3 text-xs font-bold whitespace-nowrap {{ $ormawa->status_aktif ? 'text-[#0E8A4E]' : 'text-slate-400' }}">
                            {{ $ormawa->status_aktif ? 'Aktif' : 'Nonaktif' }}
                        </td>
                        <td data-aksi class="py-3 pr-3 pl-3 text-right rounded-r-2xl whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        data-action="{{ route('ormawa.update', $ormawa) }}"
                                        data-nama="{{ $ormawa->nama_ormawa }}"
                                        data-jenis="{{ $ormawa->jenis_ormawa }}"
                                        onclick="openEditOrmawaModal(this)"
                                        class="px-3.5 py-1.5 rounded-full bg-[#F3F5F7] hover:bg-[#0E8A4E] text-slate-700 hover:text-white text-xs font-bold transition-colors">
                                    Edit
                                </button>
                                <form action="{{ route('ormawa.status', $ormawa) }}" method="POST"
                                      data-confirm="{{ $ormawa->status_aktif
                                          ? 'Nonaktifkan '.$ormawa->nama_ormawa.'? Ormawa ini tidak akan mendapat pagu baru dan tidak bisa menjadi tujuan realokasi. Anggaran yang sedang berjalan dan akun penggunanya tidak berubah.'
                                          : 'Aktifkan kembali '.$ormawa->nama_ormawa.'?' }}">
                                    @csrf
                                    <input type="hidden" name="status_aktif" value="{{ $ormawa->status_aktif ? 0 : 1 }}"/>
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ $ormawa->status_aktif ? 'bg-rose-50 hover:bg-rose-100 text-rose-600' : 'bg-[#E7F5EE] hover:bg-[#d5ecdf] text-[#0E8A4E]' }}">
                                        {{ $ormawa->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div id="edit-ormawa-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" onclick="if(event.target === this) closeEditOrmawaModal()">
    <div class="bg-white rounded-3xl shadow-card-hover w-full max-w-md p-6 space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900">Edit Ormawa</h3>
            <button type="button" onclick="closeEditOrmawaModal()" aria-label="Tutup" class="w-8 h-8 rounded-full bg-[#F3F5F7] hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <form id="edit-ormawa-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_nama_ormawa" class="text-[11px] font-bold text-slate-500 block mb-1.5">Nama Ormawa</label>
                <input id="edit_nama_ormawa" name="nama_ormawa" maxlength="150" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
            </div>
            <div>
                <label for="edit_jenis_ormawa" class="text-[11px] font-bold text-slate-500 block mb-1.5">Jenis Ormawa</label>
                <select id="edit_jenis_ormawa" name="jenis_ormawa" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                    @foreach($ormawas->pluck('jenis_ormawa')->merge(\App\Models\Ormawa::JENIS)->unique() as $jenis)
                        <option value="{{ $jenis }}">{{ $jenis }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1.5">Pagu yang sudah ada tidak berubah. Jenis baru dipakai saat pagu periode berikutnya dibuat dan dalam aturan realokasi.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditOrmawaModal()" class="px-4 py-2.5 rounded-full bg-[#F3F5F7] text-slate-700 text-xs font-bold">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openEditOrmawaModal(btn) {
    const modal = document.getElementById('edit-ormawa-modal');
    document.getElementById('edit-ormawa-form').action = btn.dataset.action;
    document.getElementById('edit_nama_ormawa').value = btn.dataset.nama;
    document.getElementById('edit_jenis_ormawa').value = btn.dataset.jenis;
    modal.classList.remove('hidden');
}

function closeEditOrmawaModal() {
    document.getElementById('edit-ormawa-modal').classList.add('hidden');
}
</script>
@endpush
