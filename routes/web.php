<?php

use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EksporAnggaranController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LpjController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RealokasiController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

// Laman Transparansi Publik (Tanpa Login)
Route::get('/', [PublicController::class, 'index'])->name('public.transparansi');
Route::get('/transparansi/lpj/{lpj}', [FileController::class, 'lpjPublik'])->name('public.lpj.file');

// Autentikasi
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::put('/password', [AuthController::class, 'updatePassword'])->middleware('auth')->name('password.update');

Route::get('/password/wajib-ganti', [AuthController::class, 'showForcedPassword'])->middleware('auth')->name('password.wajib');

// Area Internal (Wajib Login + RBAC)
Route::middleware(['auth', 'password.wajib', 'role:ormawa,dpm,kemahasiswaan,keuangan'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Data Anggaran & Manajemen Periode
    Route::get('/anggaran/ekspor/excel', [EksporAnggaranController::class, 'excel'])->name('anggaran.ekspor.excel');
    Route::get('/anggaran/ekspor/cetak', [EksporAnggaranController::class, 'cetak'])->name('anggaran.ekspor.cetak');
    Route::get('/anggaran', [AnggaranController::class, 'index'])->name('anggaran.index');
    Route::post('/anggaran/generate', [AnggaranController::class, 'generatePagu'])
        ->middleware('role:keuangan')
        ->name('anggaran.generate');
    Route::post('/anggaran/tutup-periode', [AnggaranController::class, 'closePeriode'])
        ->middleware('role:keuangan')
        ->name('anggaran.close-periode');
    Route::post('/ormawa', [AnggaranController::class, 'storeOrmawa'])
        ->middleware('role:keuangan')
        ->name('ormawa.store');
    Route::put('/ormawa/{ormawa}', [AnggaranController::class, 'updateOrmawa'])
        ->middleware('role:keuangan')
        ->name('ormawa.update');
    Route::post('/ormawa/{ormawa}/status', [AnggaranController::class, 'ubahStatusOrmawa'])
        ->middleware('role:keuangan')
        ->name('ormawa.status');

    // Proposal Kegiatan
    Route::get('/proposal', [ProposalController::class, 'index'])->name('proposal.index');
    Route::get('/proposal/buat', [ProposalController::class, 'create'])
        ->middleware('role:ormawa,dpm')
        ->name('proposal.create');
    Route::post('/proposal', [ProposalController::class, 'store'])
        ->middleware('role:ormawa,dpm')
        ->name('proposal.store');
    Route::get('/proposal/{proposal}/revisi', [ProposalController::class, 'edit'])
        ->middleware('role:ormawa,dpm')
        ->name('proposal.edit');
    Route::put('/proposal/{proposal}', [ProposalController::class, 'update'])
        ->middleware('role:ormawa,dpm')
        ->name('proposal.update');
    Route::post('/proposal/{proposal}/batal', [ProposalController::class, 'cancel'])
        ->middleware('role:ormawa,dpm')
        ->name('proposal.cancel');

    // LPJ & Bukti Nota
    Route::get('/lpj', [LpjController::class, 'index'])->name('lpj.index');
    Route::get('/lpj/upload/{proposal}', [LpjController::class, 'create'])
        ->middleware('role:ormawa,dpm')
        ->name('lpj.create');
    Route::post('/lpj/upload/{proposal}', [LpjController::class, 'store'])
        ->middleware('role:ormawa,dpm')
        ->name('lpj.store');

    Route::post('/lpj/{lpj}/setoran', [LpjController::class, 'catatSetoran'])
        ->middleware('role:keuangan')
        ->name('lpj.setoran');

    // File Private Terproteksi Policy
    Route::get('/files/proposal/{proposal}', [FileController::class, 'proposal'])->name('files.proposal');
    Route::get('/files/lpj/{lpj}', [FileController::class, 'lpjPrivate'])->name('files.lpj');
    Route::get('/files/nota/{buktiNota}', [FileController::class, 'buktiNota'])->name('files.nota');

    // Dashboard Verifikasi (Khusus Biro Kemahasiswaan & Biro Keuangan)
    Route::middleware('role:kemahasiswaan,keuangan')->group(function (): void {
        Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
        Route::post('/verifikasi/proposal/{proposal}', [VerifikasiController::class, 'prosesProposal'])
            ->middleware('role:kemahasiswaan')
            ->name('verifikasi.proposal');
        Route::post('/verifikasi/pencairan/{proposal}', [VerifikasiController::class, 'prosesPencairan'])
            ->middleware('role:keuangan')
            ->name('verifikasi.pencairan');
        Route::post('/verifikasi/pencairan/{proposal}/batal', [VerifikasiController::class, 'batalkanPencairan'])
            ->middleware('role:keuangan')
            ->name('verifikasi.pencairan.batal');
        Route::post('/verifikasi/lpj/{lpj}', [VerifikasiController::class, 'prosesLpj'])
            ->name('verifikasi.lpj');
    });

    // Realokasi Anggaran Dana Beku (DPM, Kemahasiswaan, dan Tembusan Keuangan)
    Route::middleware('role:dpm,kemahasiswaan,keuangan')->group(function (): void {
        Route::get('/realokasi', [RealokasiController::class, 'index'])->name('realokasi.index');
        Route::post('/realokasi', [RealokasiController::class, 'store'])
            ->middleware('role:dpm')
            ->name('realokasi.store');
        Route::put('/realokasi/{realokasi}', [RealokasiController::class, 'update'])
            ->middleware('role:dpm')
            ->name('realokasi.update');
        Route::post('/realokasi/{realokasi}/validasi', [RealokasiController::class, 'validasi'])
            ->middleware('role:kemahasiswaan')
            ->name('realokasi.validasi');
        Route::post('/realokasi/{realokasi}/eksekusi', [RealokasiController::class, 'eksekusi'])
            ->middleware('role:dpm')
            ->name('realokasi.eksekusi');
    });

    // Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'markRead'])->name('notifikasi.read');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('notifikasi.read-all');

    // Manajemen Pengguna (Khusus Biro Keuangan / Admin Master)
    Route::middleware('role:keuangan')->group(function (): void {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{user}/status', [UserManagementController::class, 'ubahStatus'])->name('users.status');
    });
});
