@extends('layouts.app', ['title' => 'Realokasi Dana Beku - DanaOrmawa UNUSIDA', 'pageTitle' => 'Realokasi Dana'])

@section('content')
@php $user = auth()->user(); @endphp
<div class="flex flex-col gap-6">
    {{-- Header --}}
    <h1 class="text-2xl md:text-[30px] font-extrabold tracking-tight text-slate-900">
        Realokasi <span class="text-slate-400 font-semibold">Dana Beku Ormawa</span>
    </h1>

    {{-- 3 Kartu KPI Padat --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="fintech-card p-6 flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400">Total Dana Dibekukan</span>
                    <div class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1.5">Rp {{ number_format($totalDanaBeku, 0, ',', '.') }}</div>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">ac_unit</span>
                </div>
            </div>
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                <span class="text-slate-500">{{ $anggaranBeku->count() }} Ormawa</span>
                <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-600 text-[11px] font-bold">Serapan &lt;50%</span>
            </div>
        </div>

        <div class="emerald-virtual-card rounded-3xl p-6 text-white shadow-emerald flex flex-col justify-between gap-4">
            <div class="relative z-10 flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-white/80">Dana Dalam Proses</span>
                    <div class="text-2xl font-extrabold tabular-nums mt-1.5">Rp {{ number_format($danaDiplotting, 0, ',', '.') }}</div>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">check_circle</span>
                </div>
            </div>
            <div class="relative z-10 pt-3 border-t border-white/15 text-xs text-white/80">
                Draf &amp; disetujui
            </div>
        </div>

        <div class="fintech-card p-6 flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400">Belum Dialokasikan</span>
                    <div class="text-2xl font-extrabold text-amber-600 tabular-nums mt-1.5">Rp {{ number_format($sisaBelumDialokasi, 0, ',', '.') }}</div>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">savings</span>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 text-xs text-slate-500">
                Tersedia untuk realokasi
            </div>
        </div>
    </div>

    {{-- Catatan Singkat 1 Baris Ramah Pengguna --}}
    <div class="fintech-card px-5 py-3.5 flex items-center gap-3 border-l-4 border-[#0E8A4E]">
        <span class="material-symbols-outlined text-xl text-[#0E8A4E] shrink-0">info</span>
        <p class="text-xs sm:text-sm font-semibold text-slate-700">
            Catatan: DPM dan BEM Universitas tidak dapat dipilih sebagai penerima dana realokasi.
        </p>
    </div>

    {{-- 2 Column Split: Sumber Dana Beku + Form Plotting DPM --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        {{-- Left: Sumber Dana Beku --}}
        <div class="fintech-card p-6 space-y-5">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Daftar Anggaran Dibekukan</h2>
                <span class="px-3 py-1 rounded-full bg-rose-50 text-rose-600 text-xs font-bold">{{ $anggaranBeku->count() }} Beku</span>
            </div>

            <div class="space-y-4">
                @forelse($anggaranBeku as $beku)
                    <div class="rounded-2xl p-5 bg-[#F8FAFB] space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-sm font-extrabold text-slate-900 block">{{ $beku->ormawa->nama_ormawa }}</span>
                                <span class="text-xs text-slate-400">{{ $beku->ormawa->jenis_ormawa }} &bull; {{ $beku->periode }}</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-rose-50 text-rose-600 text-[11px] font-bold">
                                {{ number_format((float) $beku->computed_serapan, 1, ',', '.') }}%
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 bg-white p-3.5 rounded-2xl sm:text-center shadow-xs">
                            <div class="flex items-center justify-between gap-3 sm:block">
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Pagu Awal</span>
                                <span class="text-xs font-extrabold text-slate-800 tabular-nums">Rp {{ number_format((float) $beku->pagu_anggaran, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 sm:block">
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Terpakai</span>
                                <span class="text-xs font-extrabold text-rose-600 tabular-nums">Rp {{ number_format((float) $beku->computed_terpakai, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 sm:block">
                                <span class="text-[10px] font-bold uppercase text-[#0E8A4E] block">Sisa Beku</span>
                                <span class="text-xs font-extrabold text-[#0E8A4E] tabular-nums">Rp {{ number_format((float) $beku->saldo_tersedia, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if($beku->computed_tertahan > 0)
                            <p class="text-xs font-semibold text-amber-700">
                                Rp {{ number_format((float) $beku->computed_tertahan, 0, ',', '.') }} ditahan untuk proposal yang diajukan sebelum pembekuan.
                            </p>
                        @endif

                        @if($user->hasRole('dpm'))
                            <div class="flex justify-end">
                                <button type="button" onclick="pilihSumber(@js($beku->id_anggaran), @js($beku->ormawa->nama_ormawa), @js(max(0, (float) $beku->saldo_tersedia - $beku->computed_tertahan)))"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-xs transition-all">
                                    <span class="material-symbols-outlined text-sm">check_circle</span>
                                    <span>Pilih Sumber</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <p class="text-xs font-semibold text-slate-400">Tidak ada anggaran berstatus dibekukan.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right: Form Draf Plotting (DPM Only) --}}
        <div class="fintech-card p-6 space-y-5">
            <div class="pb-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Form Plotting Realokasi</h2>
            </div>

            @if($user->hasRole('dpm'))
                <form action="{{ route('realokasi.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div class="space-y-1.5">
                        <label for="id_anggaran_asal" class="text-xs font-bold text-slate-700 block">Anggaran Sumber <span class="text-rose-500">*</span></label>
                        <select id="id_anggaran_asal" name="id_anggaran_asal" required class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                            <option value="">-- Pilih Anggaran Sumber --</option>
                            @foreach($anggaranBeku as $beku)
                                <option value="{{ $beku->id_anggaran }}" @selected((int) old('id_anggaran_asal') === (int) $beku->id_anggaran)>
                                    {{ $beku->ormawa->nama_ormawa }} &bull; {{ $beku->periode }} (Sisa: Rp {{ number_format((float) $beku->saldo_tersedia, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="id_anggaran_tujuan" class="text-xs font-bold text-slate-700 block">Ormawa Penerima <span class="text-rose-500">*</span></label>
                        <select id="id_anggaran_tujuan" name="id_anggaran_tujuan" required class="w-full h-12 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                            <option value="">-- Pilih Ormawa Penerima --</option>
                            @foreach($eligibleTargets as $target)
                                <option value="{{ $target->id_anggaran }}" @selected((int) old('id_anggaran_tujuan') === (int) $target->id_anggaran)>
                                    {{ $target->ormawa->nama_ormawa }} &bull; {{ $target->periode }} ({{ $target->ormawa->jenis_ormawa }} &bull; {{ number_format((float) $target->computed_serapan, 1) }}%)
                                </option>
                            @endforeach
                            @foreach($lockedTargets as $locked)
                                <option disabled class="text-slate-400">
                                    &#128274; {{ $locked->ormawa->nama_ormawa }} (Tidak dapat dipilih)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="nominal_realokasi" class="text-xs font-bold text-slate-700 flex items-center justify-between">
                            <span>Nominal Realokasi (Rp) <span class="text-rose-500">*</span></span>
                            <span id="max-beku-hint" class="text-[11px] font-semibold text-[#0E8A4E]"></span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="absolute left-4 text-xs font-bold text-slate-400">Rp</span>
                            <input id="nominal_realokasi" name="nominal_realokasi" type="number" min="1" step="1" value="{{ old('nominal_realokasi') }}" required
                                   class="w-full h-12 pl-12 pr-4 rounded-2xl bg-[#F3F5F7] text-right text-sm font-bold tabular-nums focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30" placeholder="0"/>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="alasan" class="text-xs font-bold text-slate-700 block">Alasan Realokasi <span class="text-rose-500">*</span></label>
                        <textarea id="alasan" name="alasan" rows="3" required minlength="10"
                                  class="w-full p-4 rounded-2xl bg-[#F3F5F7] text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"
                                  placeholder="Tuliskan alasan singkat realokasi dana...">{{ old('alasan') }}</textarea>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" @disabled($anggaranBeku->isEmpty()) class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] disabled:opacity-50 text-white text-xs font-bold shadow-emerald transition-all">
                            <span class="material-symbols-outlined text-base">send</span>
                            <span>Ajukan Realokasi</span>
                        </button>
                    </div>
                </form>
            @else
                <div class="p-4 rounded-2xl bg-[#F3F5F7] text-xs text-slate-600">
                    @if($user->hasRole('kemahasiswaan'))
                        Validasi draf realokasi dari DPM pada tabel di bawah ini.
                    @else
                        Log realokasi dana tersedia pada tabel di bawah ini.
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Bottom Section: Riwayat & Status Validasi Realokasi --}}
    <div class="fintech-card p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
            <h2 class="text-base font-extrabold text-slate-900">Riwayat Realokasi</h2>
            <div class="grid grid-cols-3 sm:inline-flex sm:flex-wrap items-center gap-1 bg-[#F3F5F7] p-1 rounded-3xl sm:rounded-full">
                @foreach(['' => 'Semua', 'draf' => 'Menunggu', 'revisi' => 'Revisi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dieksekusi' => 'Dieksekusi'] as $k => $v)
                    <a href="{{ route('realokasi.index', $k !== '' ? ['status' => $k] : []) }}"
                       class="px-2 sm:px-3.5 py-1.5 rounded-full text-center text-xs font-bold transition-all {{ $statusFilter === $k ? 'bg-[#0E8A4E] text-white shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                        {{ $v }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto -mx-2 px-2 pt-3">
            <table class="tabel-kartu w-full text-left border-separate border-spacing-y-2">
                <thead>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="pb-2 pl-3">Sumber</th>
                        <th class="pb-2 px-3">Penerima</th>
                        <th class="pb-2 px-3">Status &amp; Alasan</th>
                        <th class="pb-2 px-3 text-right">Nominal</th>
                        <th class="pb-2 pr-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($riwayatRealokasi as $rel)
                        <tr class="hover:bg-[#F7F9FA] transition-colors">
                            <td data-label="Sumber" class="py-4 pl-3 pr-3 rounded-l-2xl">
                                <span class="font-bold text-slate-900 block">{{ $rel->anggaranAsal->ormawa->nama_ormawa }}</span>
                                <span class="text-xs text-slate-400">{{ $rel->pembuat->nama }}</span>
                            </td>
                            <td data-label="Penerima" class="py-4 px-3">
                                <span class="font-bold text-[#0E8A4E] block">{{ $rel->anggaranTujuan->ormawa->nama_ormawa }}</span>
                                <span class="text-xs text-slate-400">{{ $rel->anggaranTujuan->ormawa->jenis_ormawa }}</span>
                            </td>
                            <td data-lebar data-label="Status & alasan" class="py-4 px-3 max-w-xs">
                                <x-status-badge :status="$rel->status_realokasi" type="realokasi" variant="minimal" />
                                <p class="text-xs text-slate-600 mt-1">{{ $rel->alasan }}</p>
                                @if($rel->catatan_validator)
                                    <p class="text-xs text-amber-700 mt-0.5">Catatan: {{ $rel->catatan_validator }}</p>
                                @endif
                                @if($rel->tanggal_eksekusi)
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $rel->tanggal_eksekusi->translatedFormat('d M Y H:i') }}</p>
                                @endif
                            </td>
                            <td data-label="Nominal" class="py-4 px-3 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap">
                                Rp {{ number_format((float) $rel->nominal_realokasi, 0, ',', '.') }}
                            </td>
                            <td data-aksi class="py-4 pr-3 pl-3 text-right whitespace-nowrap rounded-r-2xl">
                                @if($user->hasRole('kemahasiswaan') && in_array($rel->status_realokasi, ['draf', 'revisi']))
                                    <form action="{{ route('realokasi.validasi', $rel) }}" method="POST" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @csrf
                                        <input type="text" name="catatan_validator" placeholder="Catatan..." class="h-9 px-3 rounded-full bg-[#F3F5F7] text-xs w-36 focus:outline-none focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                                        <button type="submit" name="keputusan" value="ditolak" class="px-3 py-2 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold">Tolak</button>
                                        <button type="submit" name="keputusan" value="revisi" class="px-3 py-2 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold">Revisi</button>
                                        @if($rel->status_realokasi === 'draf')
                                            <button type="submit" name="keputusan" value="disetujui" class="px-4 py-2 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-xs">Setujui</button>
                                        @endif
                                    </form>
                                @elseif($user->hasRole('dpm') && $rel->status_realokasi === 'revisi')
                                    <button type="button"
                                            data-action="{{ route('realokasi.update', $rel) }}"
                                            data-asal="{{ $rel->id_anggaran_asal }}"
                                            data-tujuan="{{ $rel->id_anggaran_tujuan }}"
                                            data-nominal="{{ (int) $rel->nominal_realokasi }}"
                                            data-alasan="{{ $rel->alasan }}"
                                            data-catatan="{{ $rel->catatan_validator ?? '' }}"
                                            onclick="openEditRealokasiModal(this)"
                                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition-colors">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                        <span>Perbaiki Draf</span>
                                    </button>
                                @elseif($user->hasRole('dpm') && $rel->status_realokasi === 'disetujui')
                                    <form action="{{ route('realokasi.eksekusi', $rel) }}" method="POST"
                                          data-confirm="Pindahkan dana Rp {{ number_format((float) $rel->nominal_realokasi, 0, ',', '.') }} dari {{ $rel->anggaranAsal->ormawa->nama_ormawa }} ke {{ $rel->anggaranTujuan->ormawa->nama_ormawa }}?">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald transition-all">
                                            <span class="material-symbols-outlined text-sm">bolt</span>
                                            <span>Eksekusi</span>
                                        </button>
                                    </form>
                                @elseif($rel->status_realokasi === 'dieksekusi')
                                    <span class="inline-flex items-center gap-1 text-[#0E8A4E] text-xs font-bold">
                                        <span class="material-symbols-outlined text-base">done_all</span>
                                        <span>Selesai</span>
                                    </span>
                                @elseif($rel->status_realokasi === 'ditolak')
                                    <span class="inline-flex items-center gap-1 text-rose-600 text-xs font-bold">
                                        <span class="material-symbols-outlined text-base">cancel</span>
                                        <span>Ditolak</span>
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Menunggu</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-sm text-slate-400">Belum ada riwayat realokasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($user->hasRole('dpm'))
{{-- Modal Perbaikan Draf Realokasi (Status Revisi) --}}
<div id="edit-realokasi-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" onclick="if(event.target === this) closeEditRealokasiModal()">
    <div class="bg-white rounded-3xl shadow-card-hover w-full max-w-lg p-6 space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900">Perbaiki Draf Realokasi</h3>
            <button type="button" onclick="closeEditRealokasiModal()" class="w-8 h-8 rounded-full bg-[#F3F5F7] hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <div id="edit-realokasi-catatan-box" class="hidden p-3.5 rounded-2xl bg-amber-50 text-xs text-amber-800">
            <strong class="block mb-0.5">Catatan Revisi Kemahasiswaan:</strong>
            <span id="edit-realokasi-catatan-text"></span>
        </div>

        <form id="edit-realokasi-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label for="edit_id_anggaran_asal" class="text-xs font-bold text-slate-700 block">Anggaran Sumber <span class="text-rose-500">*</span></label>
                <select id="edit_id_anggaran_asal" name="id_anggaran_asal" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                    @foreach($anggaranBeku as $beku)
                        <option value="{{ $beku->id_anggaran }}">
                            {{ $beku->ormawa->nama_ormawa }} &bull; {{ $beku->periode }} (Sisa: Rp {{ number_format((float) $beku->saldo_tersedia, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="edit_id_anggaran_tujuan" class="text-xs font-bold text-slate-700 block">Ormawa Penerima <span class="text-rose-500">*</span></label>
                <select id="edit_id_anggaran_tujuan" name="id_anggaran_tujuan" required class="w-full h-11 px-4 rounded-2xl bg-[#F3F5F7] text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30">
                    @foreach($eligibleTargets as $target)
                        <option value="{{ $target->id_anggaran }}">
                            {{ $target->ormawa->nama_ormawa }} &bull; {{ $target->periode }} ({{ $target->ormawa->jenis_ormawa }} &bull; {{ number_format((float) $target->computed_serapan, 1) }}%)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="edit_nominal_realokasi" class="text-xs font-bold text-slate-700 block">Nominal Realokasi (Rp) <span class="text-rose-500">*</span></label>
                <div class="relative flex items-center">
                    <span class="absolute left-4 text-xs font-bold text-slate-400">Rp</span>
                    <input id="edit_nominal_realokasi" name="nominal_realokasi" type="number" min="1" step="1" required
                           class="w-full h-11 pl-12 pr-4 rounded-2xl bg-[#F3F5F7] text-right text-sm font-bold tabular-nums focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"/>
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="edit_alasan" class="text-xs font-bold text-slate-700 block">Alasan Realokasi <span class="text-rose-500">*</span></label>
                <textarea id="edit_alasan" name="alasan" rows="3" required minlength="10"
                          class="w-full p-3.5 rounded-2xl bg-[#F3F5F7] text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#0E8A4E]/30"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditRealokasiModal()" class="px-4 py-2.5 rounded-full bg-[#F3F5F7] text-slate-700 text-xs font-bold">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0E8A4E] hover:bg-[#0B703F] text-white text-xs font-bold shadow-emerald inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base">send</span>
                    <span>Kirim Ulang Draf</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
function pilihSumber(idAnggaran, namaOrmawa, sisaSaldo) {
    const select = document.getElementById('id_anggaran_asal');
    const hint = document.getElementById('max-beku-hint');
    if (select) {
        select.value = idAnggaran;
    }
    if (hint) {
        hint.textContent = `Maks. Rp ${Number(sisaSaldo).toLocaleString('id-ID')}`;
    }
    document.getElementById('nominal_realokasi')?.focus();
}

function openEditRealokasiModal(btn) {
    const modal = document.getElementById('edit-realokasi-modal');
    const form = document.getElementById('edit-realokasi-form');
    if (!modal || !form) return;

    form.action = btn.dataset.action || '';
    document.getElementById('edit_id_anggaran_asal').value = btn.dataset.asal || '';
    document.getElementById('edit_id_anggaran_tujuan').value = btn.dataset.tujuan || '';
    document.getElementById('edit_nominal_realokasi').value = btn.dataset.nominal || '';
    document.getElementById('edit_alasan').value = btn.dataset.alasan || '';

    const catatanBox = document.getElementById('edit-realokasi-catatan-box');
    const catatanText = document.getElementById('edit-realokasi-catatan-text');
    const catatan = (btn.dataset.catatan || '').trim();
    if (catatanBox && catatanText) {
        if (catatan !== '') {
            catatanText.textContent = catatan;
            catatanBox.classList.remove('hidden');
        } else {
            catatanBox.classList.add('hidden');
        }
    }

    modal.classList.remove('hidden');
}

function closeEditRealokasiModal() {
    document.getElementById('edit-realokasi-modal')?.classList.add('hidden');
}
</script>
@endpush
