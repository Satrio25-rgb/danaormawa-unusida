<?php

namespace Tests\Feature;

use App\Models\Anggaran;
use App\Models\KategoriAnggaran;
use App\Models\Lpj;
use App\Models\Notifikasi;
use App\Models\Ormawa;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeuanganOrmawaFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_publik_dapat_mengakses_laman_transparansi_tanpa_login(): void
    {
        $this->assertSame(32, Ormawa::count());
        $this->assertSame(34, User::count());
        $this->assertSame(64, Anggaran::count()); // 32 arsip 2025/2026 + 32 aktif 2026/2027

        $response = $this->get(route('public.transparansi'));

        $response->assertOk();
        $response->assertSee('Total Dana Kampus (32 Ormawa)');
        $response->assertSee('Dana Sudah Dipakai');
        $response->assertSee('Sisa Dana Tersedia');
        $response->assertSee('Semua (32)');
        $response->assertSee('BEM (6)');
        $response->assertSee('DPM (1)');
        $response->assertSee('HIMA (12)');
        $response->assertSee('UKM (13)');
        $response->assertSee('summaryDonutChart');
        $response->assertSee('modalOrmawaDonutChart');
        $response->assertSee('data-nav-target="ringkasan-dana"', false);
        $response->assertSee('data-nav-target="daftar-ormawa"', false);
        $response->assertSee('BEM Universitas (BEM U)');
        $response->assertSee('HIMA Teknik Informatika');
        $response->assertSee('Nahdlatus Syuhban');
        $response->assertSee('Informatics Welcome Gathering 2026');
        $response->assertSee('Aman (>=50%)');
        $response->assertSee('Perlu Percepatan (<50%)');
        $response->assertSee('Dana Dibekukan');
        $response->assertSee('Lihat Rincian Kegiatan');
        $response->assertSee('Lihat Ringkasan LPJ');
        $response->assertDontSee('kategoriBarChart');
        $response->assertDontSee('publicSparklineChart');

        // Cek akses arsip periode 2025/2026 di Laman Transparansi Publik
        $arsipResponse = $this->get(route('public.transparansi', ['periode' => '2025/2026']));
        $arsipResponse->assertOk();
        $arsipResponse->assertSee('Mode Arsip (Hanya Baca)');
        $arsipResponse->assertSee('Informatics Coding Camp & Workshop Web 2025');
        $arsipResponse->assertSee('Liga Futsal Antar Fakultas UNUSIDA 2025');
    }

    public function test_bb01_dan_bb02_login_valid_domain_kampus_dan_tanpa_register_mandiri(): void
    {
        // Tidak ada rute pendaftaran mandiri
        $this->get('/register')->assertNotFound();

        // Identitas akun resmi unit (tanpa nama pribadi)
        $this->assertSame('Biro Kemahasiswaan UNUSIDA', User::where('email', 'birokemahasiswaan@unusida.ac.id')->value('nama'));
        $this->assertSame('Biro Keuangan UNUSIDA', User::where('email', 'birokeuangan@unusida.ac.id')->value('nama'));
        $this->assertSame('HIMA Teknik Informatika', User::where('email', 'himainformatika@unusida.ac.id')->value('nama'));

        // Domain bukan unusida.ac.id wajib ditolak
        $wrongDomain = $this->post(route('login.submit'), [
            'email' => 'mahasiswa@gmail.com',
            'password' => 'password',
        ]);
        $wrongDomain->assertSessionHasErrors([
            'email' => 'Gunakan email resmi kampus berdomain unusida.ac.id',
        ]);
        $this->assertGuest();

        // Domain palsu mirip unusida.ac.id juga wajib ditolak
        $spoofDomain = $this->post(route('login.submit'), [
            'email' => 'mahasiswa@fakeunusida.ac.id',
            'password' => 'password',
        ]);
        $spoofDomain->assertSessionHasErrors('email');
        $this->assertGuest();

        // Password salah
        $fail = $this->post(route('login.submit'), [
            'email' => 'himainformatika@unusida.ac.id',
            'password' => 'salah-password',
        ]);
        $fail->assertSessionHasErrors('email');
        $this->assertGuest();

        // Login sukses dengan himainformatika@unusida.ac.id
        $okHima = $this->post(route('login.submit'), [
            'email' => 'himainformatika@unusida.ac.id',
            'password' => 'password',
        ]);
        $okHima->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        // Logout lalu login sukses dengan birokemahasiswaan@unusida.ac.id
        $this->post(route('logout'))->assertRedirect(route('public.transparansi'));
        $this->assertGuest();

        $okBiro = $this->post(route('login.submit'), [
            'email' => 'birokemahasiswaan@unusida.ac.id',
            'password' => 'password',
        ]);
        $okBiro->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_manajemen_pengguna_wajib_email_domain_unusida(): void
    {
        $keuangan = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();

        // Tambah user dengan email non-kampus -> ditolak
        $this->actingAs($keuangan)
            ->post(route('users.store'), [
                'nama' => 'Pengguna Luar',
                'email' => 'luar@gmail.com',
                'password' => 'password',
                'role' => 'ormawa',
                'id_ormawa' => Ormawa::value('id_ormawa'),
            ])
            ->assertSessionHasErrors([
                'email' => 'Gunakan email resmi kampus berdomain unusida.ac.id',
            ]);

        // Tambah user dengan subdomain resmi unit.unusida.ac.id -> diterima
        $this->actingAs($keuangan)
            ->post(route('users.store'), [
                'nama' => 'Admin Unit FIK',
                'email' => 'admin@fik.unusida.ac.id',
                'password' => 'password',
                'role' => 'ormawa',
                'id_ormawa' => Ormawa::value('id_ormawa'),
            ])
            ->assertSessionHasNoErrors();

        $created = User::where('email', 'admin@fik.unusida.ac.id')->firstOrFail();

        // Edit user ke email non-kampus -> ditolak
        $this->actingAs($keuangan)
            ->put(route('users.update', $created), [
                'nama' => 'Admin Unit FIK',
                'email' => 'pengurusbaru@yahoo.com',
                'role' => 'ormawa',
                'id_ormawa' => Ormawa::value('id_ormawa'),
            ])
            ->assertSessionHasErrors([
                'email' => 'Gunakan email resmi kampus berdomain unusida.ac.id',
            ]);

        // Edit user dengan email kampus valid -> berhasil
        $this->actingAs($keuangan)
            ->put(route('users.update', $created), [
                'nama' => 'Pengurus Updated',
                'email' => 'pengurusupdated@unusida.ac.id',
                'role' => 'ormawa',
                'id_ormawa' => Ormawa::value('id_ormawa'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('pengurusupdated@unusida.ac.id', $created->fresh()->email);
    }

    public function test_bb12_dan_gb06_isolasi_rbac_antar_role(): void
    {
        // Guest tidak boleh akses area internal
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('verifikasi.index'))->assertRedirect(route('login'));
        $this->get(route('realokasi.index'))->assertRedirect(route('login'));

        // Ormawa mendapat 403 di halaman Verifikasi, Realokasi, dan Users
        $ormawa = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $this->actingAs($ormawa)->get(route('verifikasi.index'))->assertForbidden();
        $this->actingAs($ormawa)->get(route('realokasi.index'))->assertForbidden();
        $this->actingAs($ormawa)->get(route('users.index'))->assertForbidden();

        // DPM mendapat 403 di halaman Verifikasi dan Users
        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $this->actingAs($dpm)->get(route('verifikasi.index'))->assertForbidden();
        $this->actingAs($dpm)->get(route('users.index'))->assertForbidden();
    }

    public function test_bb03_bb04_bb05_gb01_gb02_validasi_pengajuan_proposal(): void
    {
        $ormawaUser = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $anggaranHima = Anggaran::where('id_ormawa', $ormawaUser->id_ormawa)
            ->where('periode', '2026/2027')
            ->firstOrFail();

        // [BB05] Tanpa dokumen PDF wajib -> error validasi
        $this->actingAs($ormawaUser)
            ->post(route('proposal.store'), [
                'id_anggaran' => $anggaranHima->id_anggaran,
                'judul_kegiatan' => 'Tanpa File',
                'tanggal_kegiatan' => now()->addDays(14)->toDateString(),
                'nominal_pengajuan' => 500000,
            ])
            ->assertSessionHasErrors('file_proposal');

        // [GB02] id_anggaran invalid -> ditolak
        $this->actingAs($ormawaUser)
            ->post(route('proposal.store'), [
                'id_anggaran' => 999999,
                'judul_kegiatan' => 'Anggaran Invalid',
                'tanggal_kegiatan' => now()->addDays(14)->toDateString(),
                'nominal_pengajuan' => 500000,
                'file_proposal' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('id_anggaran');

        // [BB04] Nominal > saldo tersedia -> ditolak otomatis
        $this->actingAs($ormawaUser)
            ->post(route('proposal.store'), [
                'id_anggaran' => $anggaranHima->id_anggaran,
                'judul_kegiatan' => 'Melebihi Saldo',
                'tanggal_kegiatan' => now()->addDays(14)->toDateString(),
                'nominal_pengajuan' => (float) $anggaranHima->saldo_tersedia + 500000,
                'file_proposal' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('nominal_pengajuan');

        // Anggaran dibekukan -> ditolak otomatis
        $ukmUser = User::where('email', 'semitatari@unusida.ac.id')->firstOrFail();
        $anggaranBeku = Anggaran::where('id_ormawa', $ukmUser->id_ormawa)
            ->where('periode', '2026/2027')
            ->firstOrFail();
        $this->actingAs($ukmUser)
            ->post(route('proposal.store'), [
                'id_anggaran' => $anggaranBeku->id_anggaran,
                'judul_kegiatan' => 'Kegiatan Saat Dibekukan',
                'tanggal_kegiatan' => now()->addDays(14)->toDateString(),
                'nominal_pengajuan' => 300000,
                'file_proposal' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('id_anggaran');

        // [BB03 & GB01] Nominal <= saldo tersedia -> tersimpan di private disk sesuai periode & slug Ormawa
        $this->actingAs($ormawaUser)
            ->post(route('proposal.store'), [
                'id_anggaran' => $anggaranHima->id_anggaran,
                'judul_kegiatan' => 'Bootcamp Laravel 13 Ormawa',
                'tanggal_kegiatan' => now()->addDays(20)->toDateString(),
                'nominal_pengajuan' => 500000,
                'deskripsi' => 'Pelatihan pengembangan web.',
                'file_proposal' => UploadedFile::fake()->create('bootcamp.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('proposal.index'));

        $proposal = Proposal::where('judul_kegiatan', 'Bootcamp Laravel 13 Ormawa')->firstOrFail();
        $this->assertSame('diajukan', $proposal->status_proposal);
        $this->assertStringStartsWith('2026-2027/hima-teknik-informatika/proposal/', $proposal->file_proposal);
        Storage::disk('local')->assertExists($proposal->file_proposal);
    }

    public function test_bb06_bb07_bb08_gb03_siklus_lengkap_acc_pencairan_dan_lpj_dengan_folder_periode_dan_akses_aman(): void
    {
        $ormawaUser = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $ormawaLain = User::where('email', 'futsal@unusida.ac.id')->firstOrFail();
        $kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();
        $keuangan = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();
        $anggaran = Anggaran::where('id_ormawa', $ormawaUser->id_ormawa)
            ->where('periode', '2026/2027')
            ->firstOrFail();
        $saldoAwal = (float) $anggaran->saldo_tersedia;

        // 1. Ormawa ajukan proposal -> folder 2026-2027/hima-teknik-informatika/proposal/
        $this->actingAs($ormawaUser)->post(route('proposal.store'), [
            'id_anggaran' => $anggaran->id_anggaran,
            'judul_kegiatan' => 'Hackathon Kampus UNUSIDA',
            'tanggal_kegiatan' => now()->addDays(15)->toDateString(),
            'nominal_pengajuan' => 550000,
            'file_proposal' => UploadedFile::fake()->create('hackathon.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('proposal.index'));

        $proposal = Proposal::where('judul_kegiatan', 'Hackathon Kampus UNUSIDA')->firstOrFail();
        $this->assertStringStartsWith('2026-2027/hima-teknik-informatika/proposal/', $proposal->file_proposal);

        // 2. [BB06] Kemahasiswaan ACC proposal
        $this->actingAs($kemahasiswaan)
            ->post(route('verifikasi.proposal', $proposal), [
                'keputusan' => 'disetujui',
                'catatan_revisi' => 'Disetujui penuh.',
            ])
            ->assertRedirect(route('verifikasi.index', ['tab' => 'proposal']));

        $this->assertSame('disetujui', $proposal->fresh()->status_proposal);

        // 3. [GB03] Biro Keuangan proses pencairan atomik
        $this->actingAs($keuangan)
            ->post(route('verifikasi.pencairan', $proposal), [
                'nominal_cair' => 550000,
                'tanggal_cair' => now()->toDateString(),
                'metode_pencairan' => 'Transfer Bank Bendahara',
            ])
            ->assertRedirect(route('verifikasi.index', ['tab' => 'pencairan']));

        $this->assertSame('dicairkan', $proposal->fresh()->status_proposal);
        $this->assertEquals($saldoAwal - 550000.0, (float) $anggaran->fresh()->saldo_tersedia);

        $this->travelTo($proposal->tanggal_kegiatan);

        // 4. [BB07] Upload LPJ + multiple bukti nota -> private disk folder 2026-2027/hima-teknik-informatika/lpj-nota/
        $this->actingAs($ormawaUser)
            ->post(route('lpj.store', $proposal), [
                'file_lpj' => UploadedFile::fake()->create('lpj_hackathon.pdf', 200, 'application/pdf'),
                'bukti_nota' => [
                    UploadedFile::fake()->create('nota1.pdf', 80, 'application/pdf'),
                    UploadedFile::fake()->image('nota2.jpg'),
                ],
                'keterangan_nota' => ['Konsumsi peserta', 'Spanduk'],
                'nominal_nota' => [400000, 140000],
            ])
            ->assertRedirect(route('lpj.index'));

        $lpj = Lpj::where('id_proposal', $proposal->id_proposal)->firstOrFail();
        $nota = $lpj->buktiNotas->firstOrFail();
        $this->assertCount(2, $lpj->buktiNotas);
        $this->assertStringStartsWith('2026-2027/hima-teknik-informatika/lpj-nota/', $lpj->file_lpj);
        $this->assertStringStartsWith('2026-2027/hima-teknik-informatika/lpj-nota/', $nota->file_path);
        $this->assertNull($lpj->file_lpj_publik);
        Storage::disk('local')->assertExists($lpj->file_lpj);
        Storage::disk('local')->assertExists($nota->file_path);

        // Akses file aman sebelum LPJ valid:
        // - Guest ditolak akses private files (redirect login) & ditolak akses ringkasan publik belum valid (403)
        auth()->logout();
        $this->get(route('files.proposal', $proposal))->assertRedirect(route('login'));
        $this->get(route('files.lpj', $lpj))->assertRedirect(route('login'));
        $this->get(route('files.nota', $nota))->assertRedirect(route('login'));
        $this->get(route('public.lpj.file', $lpj))->assertForbidden();

        // - Ormawa lain (Futsal) ditolak (403) mengakses seluruh berkas private HIMA Teknik Informatika
        $this->actingAs($ormawaLain)->get(route('files.proposal', $proposal))->assertForbidden();
        $this->actingAs($ormawaLain)->get(route('files.lpj', $lpj))->assertForbidden();
        $this->actingAs($ormawaLain)->get(route('files.nota', $nota))->assertForbidden();

        // - Pemilik Ormawa, Kemahasiswaan, dan Keuangan diperbolehkan mengakses berkas private
        foreach ([$ormawaUser, $kemahasiswaan, $keuangan] as $allowedUser) {
            $this->actingAs($allowedUser)->get(route('files.proposal', $proposal))->assertOk();
            $this->actingAs($allowedUser)->get(route('files.lpj', $lpj))->assertOk();
            $this->actingAs($allowedUser)->get(route('files.nota', $nota))->assertOk();
        }

        // 5. [BB08] Kemahasiswaan kembalikan LPJ untuk revisi
        $this->actingAs($kemahasiswaan)
            ->post(route('verifikasi.lpj', $lpj), [
                'keputusan' => 'revisi',
                'catatan_verifikasi' => 'Mohon lengkapi stempel toko pada nota konsumsi.',
            ])
            ->assertRedirect(route('verifikasi.index', ['tab' => 'lpj']));

        $this->assertSame('revisi', $lpj->fresh()->status_lpj);
        $this->assertStringContainsString('stempel', $lpj->fresh()->catatan_verifikasi);

        // 6. Ormawa kirim ulang, lalu validasi -> ringkasan muncul di Transparansi Publik tanpa menyalin berkas
        $this->actingAs($ormawaUser)
            ->post(route('lpj.store', $proposal), [
                'file_lpj' => UploadedFile::fake()->create('lpj_perbaikan.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($kemahasiswaan)
            ->post(route('verifikasi.lpj', $lpj), [
                'keputusan' => 'valid',
                'catatan_verifikasi' => 'Sudah lengkap.',
            ])
            ->assertRedirect(route('verifikasi.index', ['tab' => 'lpj']));

        $lpjValid = $lpj->fresh();
        $this->assertSame('valid', $lpjValid->status_lpj);
        $this->assertSame('selesai', $proposal->fresh()->status_proposal);
        $this->assertNull($lpjValid->file_lpj_publik);
        $this->assertSame([], Storage::disk('public')->allFiles());

        auth()->logout();
        $this->get(route('public.lpj.file', $lpjValid))->assertOk();
        $this->get(route('public.transparansi'))
            ->assertOk()
            ->assertSee('Hackathon Kampus UNUSIDA');
    }

    public function test_kunci_arsip_menolak_semua_mutasi_pada_periode_selesai(): void
    {
        $ormawaUser = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();
        $keuangan = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();
        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();

        $anggaranArsip = Anggaran::where('id_ormawa', $ormawaUser->id_ormawa)
            ->where('periode', '2025/2026')
            ->firstOrFail();
        $this->assertSame('selesai', $anggaranArsip->status_anggaran);

        // 1. Pengajuan proposal baru pada periode arsip -> ditolak
        $this->actingAs($ormawaUser)
            ->post(route('proposal.store'), [
                'id_anggaran' => $anggaranArsip->id_anggaran,
                'judul_kegiatan' => 'Proposal Arsip Ilegal',
                'tanggal_kegiatan' => '2025-12-01',
                'nominal_pengajuan' => 100000,
                'file_proposal' => UploadedFile::fake()->create('arsip.pdf', 50, 'application/pdf'),
            ])
            ->assertSessionHasErrors('id_anggaran');

        // Siapkan dummy proposal/LPJ/realokasi yang terikat pada periode arsip untuk uji mutasi lain
        $proposalRevisiArsip = Proposal::create([
            'id_ormawa' => $ormawaUser->id_ormawa,
            'id_anggaran' => $anggaranArsip->id_anggaran,
            'judul_kegiatan' => 'Proposal Arsip Revisi',
            'tanggal_kegiatan' => '2025-11-10',
            'nominal_pengajuan' => 200000,
            'file_proposal' => '2025-2026/hima-teknik-informatika/proposal/proposal_1.pdf',
            'status_proposal' => 'revisi',
            'id_pengaju' => $ormawaUser->id_user,
        ]);

        $proposalDisetujuiArsip = Proposal::create([
            'id_ormawa' => $ormawaUser->id_ormawa,
            'id_anggaran' => $anggaranArsip->id_anggaran,
            'judul_kegiatan' => 'Proposal Arsip Disetujui',
            'tanggal_kegiatan' => '2025-11-12',
            'nominal_pengajuan' => 200000,
            'file_proposal' => '2025-2026/hima-teknik-informatika/proposal/proposal_1.pdf',
            'status_proposal' => 'disetujui',
            'id_pengaju' => $ormawaUser->id_user,
        ]);

        $proposalDicairkanArsip = Proposal::create([
            'id_ormawa' => $ormawaUser->id_ormawa,
            'id_anggaran' => $anggaranArsip->id_anggaran,
            'judul_kegiatan' => 'Proposal Arsip Dicairkan',
            'tanggal_kegiatan' => '2025-11-15',
            'nominal_pengajuan' => 200000,
            'file_proposal' => '2025-2026/hima-teknik-informatika/proposal/proposal_1.pdf',
            'status_proposal' => 'dicairkan',
            'id_pengaju' => $ormawaUser->id_user,
        ]);

        $lpjArsip = Lpj::create([
            'id_proposal' => $proposalDicairkanArsip->id_proposal,
            'total_realisasi' => 190000,
            'file_lpj' => '2025-2026/hima-teknik-informatika/lpj-nota/lpj_1.pdf',
            'status_lpj' => 'revisi',
            'id_pengunggah' => $ormawaUser->id_user,
            'tanggal_upload' => now(),
        ]);

        // 2. Edit/revisi proposal arsip -> ditolak (403)
        $this->actingAs($ormawaUser)
            ->put(route('proposal.update', $proposalRevisiArsip), [
                'judul_kegiatan' => 'Ubah Arsip',
                'tanggal_kegiatan' => '2025-11-10',
                'nominal_pengajuan' => 150000,
            ])
            ->assertForbidden();

        // 3. Verifikasi proposal arsip -> ditolak (403)
        $this->actingAs($kemahasiswaan)
            ->post(route('verifikasi.proposal', $proposalRevisiArsip), [
                'keputusan' => 'disetujui',
            ])
            ->assertForbidden();

        // 4. Pencairan dana arsip -> ditolak (403)
        $this->actingAs($keuangan)
            ->post(route('verifikasi.pencairan', $proposalDisetujuiArsip), [
                'nominal_cair' => 200000,
                'tanggal_cair' => '2025-11-13',
                'metode_pencairan' => 'Transfer Bank Bendahara',
            ])
            ->assertForbidden();

        // 5. Dana sudah cair, jadi LPJ tetap bisa diunggah dan diverifikasi setelah periode ditutup
        $this->actingAs($ormawaUser)
            ->post(route('lpj.store', $proposalDicairkanArsip), [
                'file_lpj' => UploadedFile::fake()->create('lpj.pdf', 100, 'application/pdf'),
                'bukti_nota' => [UploadedFile::fake()->create('n.pdf', 50, 'application/pdf')],
                'nominal_nota' => [190000],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->actingAs($kemahasiswaan)
            ->post(route('verifikasi.lpj', $lpjArsip), [
                'keputusan' => 'valid',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('selesai', $proposalDicairkanArsip->fresh()->status_proposal);
        $this->assertSame('selesai', $anggaranArsip->fresh()->status_anggaran);

        // 6. Realokasi pada anggaran arsip -> ditolak
        $anggaranArsipTujuan = Anggaran::where('periode', '2025/2026')
            ->where('id_anggaran', '!=', $anggaranArsip->id_anggaran)
            ->whereHas('ormawa', fn ($q) => $q->where('jenis_ormawa', 'UKM'))
            ->firstOrFail();

        $this->actingAs($dpm)
            ->post(route('realokasi.store'), [
                'id_anggaran_asal' => $anggaranArsip->id_anggaran,
                'id_anggaran_tujuan' => $anggaranArsipTujuan->id_anggaran,
                'nominal_realokasi' => 100000,
                'alasan' => 'Percobaan realokasi pada periode arsip.',
            ])
            ->assertSessionHasErrors('id_anggaran_asal');

        $realokasiArsip = Realokasi::create([
            'id_anggaran_asal' => $anggaranArsip->id_anggaran,
            'id_anggaran_tujuan' => $anggaranArsipTujuan->id_anggaran,
            'nominal_realokasi' => 100000,
            'alasan' => 'Realokasi arsip.',
            'status_realokasi' => 'disetujui',
            'id_pembuat' => $dpm->id_user,
            'id_validator' => $kemahasiswaan->id_user,
        ]);

        $this->actingAs($dpm)
            ->post(route('realokasi.eksekusi', $realokasiArsip))
            ->assertForbidden();

        // 7. Pemilik Ormawa tetap boleh mengunduh arsip file private miliknya di 2025/2026, & UI tampilkan Mode Arsip
        $proposalArsipAsli = Proposal::where('id_anggaran', $anggaranArsip->id_anggaran)
            ->where('status_proposal', 'selesai')
            ->firstOrFail();
        $this->actingAs($ormawaUser)->get(route('files.proposal', $proposalArsipAsli))->assertOk();
        $this->actingAs($ormawaUser)
            ->get(route('dashboard', ['periode' => '2025/2026']))
            ->assertOk()
            ->assertSee('Mode Arsip (Hanya Baca)')
            ->assertDontSee('Ajukan Proposal');
    }

    public function test_manajemen_periode_tutup_buka_dan_estafet_password(): void
    {
        $keuangan = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();
        $himaUser = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();

        // 1. Biro Keuangan menutup periode 2026/2027 -> seluruh 32 baris menjadi 'selesai'
        $this->actingAs($keuangan)
            ->post(route('anggaran.close-periode'), [
                'periode' => '2026/2027',
            ])
            ->assertSessionHas('success');

        $this->assertSame(
            32,
            Anggaran::where('periode', '2026/2027')->where('status_anggaran', 'selesai')->count()
        );

        // 2. Biro Keuangan membuka periode baru 2027/2028 -> auto generate 32 Ormawa aktif
        $this->actingAs($keuangan)
            ->post(route('anggaran.generate'), [
                'periode' => '2027/2028',
                'tanggal_mulai' => '2027-07-01',
                'tanggal_akhir' => '2028-06-30',
            ])
            ->assertSessionHas('success');

        $this->assertSame(
            32,
            Anggaran::where('periode', '2027/2028')->where('status_anggaran', 'aktif')->count()
        );
        $this->assertEquals(
            155500000.0,
            (float) Anggaran::where('periode', '2027/2028')->sum('pagu_anggaran')
        );

        // 3. Validasi anti-duplikat nama periode
        $this->actingAs($keuangan)
            ->post(route('anggaran.generate'), [
                'periode' => '2027/2028',
                'tanggal_mulai' => '2027-07-01',
                'tanggal_akhir' => '2028-06-30',
            ])
            ->assertSessionHasErrors('periode');

        // 4. Biro Keuangan mereset password akun Ormawa untuk estafet kepengurusan
        $oldHash = $himaUser->password;
        $resetResponse = $this->actingAs($keuangan)
            ->post(route('users.reset-password', $himaUser));

        $resetResponse->assertSessionHas('success');
        $this->assertStringContainsString('Unusida-', (string) session('success'));
        $this->assertNotSame($oldHash, $himaUser->fresh()->password);

        // 5. User internal mengubah password sendiri (validasi password lama + konfirmasi)
        $himaUser->update(['password' => Hash::make('password')]);

        $this->actingAs($himaUser)
            ->put(route('password.update'), [
                'current_password' => 'salah-lama',
                'password' => 'baru1234',
                'password_confirmation' => 'baru1234',
            ])
            ->assertSessionHasErrors('current_password', null, 'passwordUpdate');

        $this->actingAs($himaUser)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'Estafet2027',
                'password_confirmation' => 'Estafet2027',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Estafet2027', $himaUser->fresh()->password));
    }

    public function test_bb09_dan_bb10_artisan_command_evaluasi_bulan_5_dan_bulan_6(): void
    {
        $ormawaBaru = Ormawa::create([
            'nama_ormawa' => 'UKM Fotografi Test',
            'jenis_ormawa' => 'UKM',
            'status_aktif' => true,
        ]);

        $userUkm = User::create([
            'nama' => 'UKM Fotografi Test',
            'username' => 'ukm_foto_test',
            'email' => 'ukmfototest@unusida.ac.id',
            'password' => 'password',
            'role' => 'ormawa',
            'id_ormawa' => $ormawaBaru->id_ormawa,
        ]);

        $kategori = KategoriAnggaran::where('nama_kategori', 'HIMA & UKM')->firstOrFail();

        $anggaran = Anggaran::create([
            'id_ormawa' => $ormawaBaru->id_ormawa,
            'id_kategori' => $kategori->id_kategori,
            'periode' => '2026/2027',
            'pagu_anggaran' => 4000000.00,
            'saldo_tersedia' => 3500000.00,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_akhir' => '2026-12-31',
            'status_anggaran' => 'aktif',
        ]);

        // [BB09] Bulan ke-5: kirim notifikasi peringatan, status tetap aktif
        $this->artisan('anggaran:evaluasi', ['--date' => '2026-06-05'])
            ->assertSuccessful();

        $this->assertSame('aktif', $anggaran->fresh()->status_anggaran);
        $this->assertTrue(
            Notifikasi::where('id_user', $userUkm->id_user)
                ->where('jenis', 'peringatan')
                ->exists()
        );

        // [BB10] Bulan ke-6: bekukan anggaran & kirim notifikasi ke DPM
        $dpmUser = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $notifDpmSebelum = Notifikasi::where('id_user', $dpmUser->id_user)->count();

        $this->artisan('anggaran:evaluasi', ['--date' => '2026-07-05'])
            ->assertSuccessful();

        $this->assertSame('dibekukan', $anggaran->fresh()->status_anggaran);
        $this->assertGreaterThan(
            $notifDpmSebelum,
            Notifikasi::where('id_user', $dpmUser->id_user)->count()
        );
    }

    public function test_bb11_gb05_gb07_realokasi_larang_dpm_bem_univ_dan_cegah_double_submit(): void
    {
        $dpmUser = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();

        $anggaranBeku = Anggaran::where('periode', '2026/2027')->where('status_anggaran', 'dibekukan')->firstOrFail();
        $anggaranDpm = Anggaran::where('periode', '2026/2027')->whereHas('ormawa', fn ($q) => $q->where('jenis_ormawa', 'DPM'))->firstOrFail();
        $anggaranBemUniv = Anggaran::where('periode', '2026/2027')->whereHas('ormawa', fn ($q) => $q->where('jenis_ormawa', 'BEM Univ'))->firstOrFail();
        $anggaranHima = Anggaran::where('periode', '2026/2027')->whereHas('ormawa', fn ($q) => $q->where('nama_ormawa', 'HIMA Teknik Informatika'))->firstOrFail();

        // [GB05] DPM mencoba memilih DPM atau BEM Universitas -> WAJIB DITOLAK
        $this->actingAs($dpmUser)->post(route('realokasi.store'), [
            'id_anggaran_asal' => $anggaranBeku->id_anggaran,
            'id_anggaran_tujuan' => $anggaranDpm->id_anggaran,
            'nominal_realokasi' => 500000,
            'alasan' => 'Percobaan ilegal ke DPM.',
        ])->assertSessionHasErrors('id_anggaran_tujuan');

        $this->actingAs($dpmUser)->post(route('realokasi.store'), [
            'id_anggaran_asal' => $anggaranBeku->id_anggaran,
            'id_anggaran_tujuan' => $anggaranBemUniv->id_anggaran,
            'nominal_realokasi' => 500000,
            'alasan' => 'Percobaan ilegal ke BEM Universitas.',
        ])->assertSessionHasErrors('id_anggaran_tujuan');

        // Draf valid dari dana beku -> HIMA Teknik Informatika
        $this->actingAs($dpmUser)->post(route('realokasi.store'), [
            'id_anggaran_asal' => $anggaranBeku->id_anggaran,
            'id_anggaran_tujuan' => $anggaranHima->id_anggaran,
            'nominal_realokasi' => 750000,
            'alasan' => 'Dukungan program riset dan inovasi mahasiswa Informatika.',
        ])->assertRedirect(route('realokasi.index'));

        $realokasi = Realokasi::latest('id_realokasi')->firstOrFail();
        $this->assertSame('draf', $realokasi->status_realokasi);

        // Sebelum disetujui Kemahasiswaan -> DPM tidak boleh eksekusi (403 dari Policy)
        $this->actingAs($dpmUser)
            ->post(route('realokasi.eksekusi', $realokasi))
            ->assertForbidden();

        // Kemahasiswaan menyetujui draf realokasi
        $this->actingAs($kemahasiswaan)
            ->post(route('realokasi.validasi', $realokasi), [
                'keputusan' => 'disetujui',
                'catatan_validator' => 'Layak untuk dieksekusi.',
            ])
            ->assertRedirect(route('realokasi.index'));

        $saldoAsalSebelum = (float) $anggaranBeku->fresh()->saldo_tersedia;
        $saldoTujuanSebelum = (float) $anggaranHima->fresh()->saldo_tersedia;

        // [BB11] DPM mengeksekusi pemindahan dana secara atomik
        $this->actingAs($dpmUser)
            ->post(route('realokasi.eksekusi', $realokasi))
            ->assertRedirect(route('realokasi.index'));

        $this->assertSame('dieksekusi', $realokasi->fresh()->status_realokasi);
        $this->assertEquals($saldoAsalSebelum - 750000.0, (float) $anggaranBeku->fresh()->saldo_tersedia);
        $this->assertEquals($saldoTujuanSebelum + 750000.0, (float) $anggaranHima->fresh()->saldo_tersedia);

        // [GB07] Double-submit eksekusi realokasi yang sama -> ditolak & saldo tidak berubah dua kali
        $this->actingAs($dpmUser)
            ->post(route('realokasi.eksekusi', $realokasi))
            ->assertForbidden();

        $this->assertEquals($saldoAsalSebelum - 750000.0, (float) $anggaranBeku->fresh()->saldo_tersedia);
        $this->assertEquals($saldoTujuanSebelum + 750000.0, (float) $anggaranHima->fresh()->saldo_tersedia);
    }

    public function test_semua_halaman_utama_dapat_dirender_tanpa_error_untuk_setiap_role(): void
    {
        $ormawa = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();
        $keuangan = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();

        $this->actingAs($ormawa)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Serapan Dana Ormawa')
            ->assertSee('ormawaSerapanDonutChart')
            ->assertSee('Ringkasan Evaluasi')
            ->assertSee('Sisa Waktu Evaluasi 6 Bulan')
            ->assertSee('Notifikasi Terbaru')
            ->assertSee('max-w-7xl mx-auto')
            ->assertDontSee('app-sidebar')
            ->assertDontSee('Dana Terserap')
            ->assertDontSee('Ajukan Sekarang')
            ->assertDontSee('Total Realisasi Kampus')
            ->assertDontSee('ormawaSparklineChart')
            ->assertDontSee('ormawaCapsuleBarChart')
            ->assertDontSee('Ormawa Aktif');

        $this->actingAs($ormawa)->get(route('anggaran.index'))->assertOk();
        $this->actingAs($ormawa)->get(route('proposal.index'))->assertOk();
        $this->actingAs($ormawa)->get(route('proposal.create'))->assertOk();
        $this->actingAs($ormawa)->get(route('lpj.index'))->assertOk();
        $this->actingAs($ormawa)->get(route('notifikasi.index'))->assertOk();

        // Dashboard Internal (DPM, Kemahasiswaan, Keuangan): 1 Donut Chart Proporsi Anggaran & Mode Arsip
        foreach ([$dpm, $kemahasiswaan, $keuangan] as $execUser) {
            $this->actingAs($execUser)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Proporsi Anggaran Kampus')
                ->assertSee('adminProporsiDonutChart')
                ->assertSee('Sisa Waktu Evaluasi 6 Bulan')
                ->assertSee('Notifikasi Terbaru')
                ->assertDontSee('adminSerapanChart')
                ->assertDontSee('adminSparklineChart')
                ->assertDontSee('Realisasi Kampus')
                ->assertDontSee('Dana Terserap')
                ->assertDontSee('Ormawa Aktif')
                ->assertDontSee('Detail Pagu');

            $this->actingAs($execUser)->get(route('dashboard', ['periode' => '2025/2026']))
                ->assertOk()
                ->assertSee('Mode Arsip (Hanya Baca)');
        }

        $this->actingAs($dpm)->get(route('dashboard'))->assertSee('Kelola Realokasi');
        $this->actingAs($kemahasiswaan)->get(route('dashboard'))->assertSee('Proses Verifikasi');
        $this->actingAs($keuangan)->get(route('dashboard'))->assertSee('Proses Verifikasi');

        // Halaman Realokasi: catatan singkat tanpa istilah teknis PRD 3.4 / transaksi atomik
        $this->actingAs($dpm)->get(route('realokasi.index'))
            ->assertOk()
            ->assertSee('Catatan: DPM dan BEM Universitas tidak dapat dipilih sebagai penerima dana realokasi.')
            ->assertDontSee('PRD 3.4')
            ->assertDontSee('transaksi atomik');

        $this->actingAs($kemahasiswaan)->get(route('verifikasi.index'))->assertOk();
        $this->actingAs($kemahasiswaan)->get(route('verifikasi.index', ['tab' => 'lpj']))->assertOk();
        $this->actingAs($kemahasiswaan)->get(route('realokasi.index'))->assertOk();

        $this->actingAs($keuangan)->get(route('anggaran.index'))
            ->assertOk()
            ->assertSee('Tutup Periode')
            ->assertSee('Buka Periode Baru');
        $this->actingAs($keuangan)->get(route('verifikasi.index', ['tab' => 'pencairan']))->assertOk();
        $this->actingAs($keuangan)->get(route('users.index'))
            ->assertOk()
            ->assertSee('birokeuangan@unusida.ac.id')
            ->assertSee('Reset Password');
    }

    public function test_prioritas_tinggi_aset_offline_pdf_terbaca_akses_dpm_dan_revisi_tolak_realokasi(): void
    {
        $ormawaUser = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $ormawaLain = User::where('email', 'futsal@unusida.ac.id')->firstOrFail();
        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();

        // 1. Halaman publik bebas CDN (aset lokal Vite + Chart.js + fonts.css)
        $this->get(route('public.transparansi'))
            ->assertOk()
            ->assertSee('vendor/fonts/fonts.css')
            ->assertSee('vendor/chartjs/chart.umd.min.js')
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertDontSee('fonts.googleapis.com');

        // 2. Sample PDF seeder berisi teks dokumen nyata (bukan halaman kosong)
        $proposalDemo = Proposal::where('judul_kegiatan', 'Informatics Welcome Gathering 2026')->firstOrFail();
        $lpjDemo = $proposalDemo->lpj()->with('buktiNotas')->firstOrFail();
        $notaDemo = $lpjDemo->buktiNotas->firstOrFail();

        $proposalPdfContent = (string) Storage::disk('local')->get($proposalDemo->file_proposal);
        $this->assertStringContainsString('DANAORMAWA UNUSIDA', $proposalPdfContent);
        $this->assertStringContainsString('Informatics Welcome Gathering 2026', $proposalPdfContent);
        $this->get(route('public.lpj.file', $lpjDemo))->assertOk()->assertSee('Realisasi Terverifikasi');

        // 3. Konsistensi akses DPM: boleh baca (read-only) proposal, LPJ & bukti nota Ormawa lain; Ormawa lain tetap 403
        $this->actingAs($dpm)->get(route('files.proposal', $proposalDemo))->assertOk();
        $this->actingAs($dpm)->get(route('files.lpj', $lpjDemo))->assertOk();
        $this->actingAs($dpm)->get(route('files.nota', $notaDemo))->assertOk();
        $this->actingAs($ormawaLain)->get(route('files.proposal', $proposalDemo))->assertForbidden();
        $this->actingAs($ormawaLain)->get(route('files.nota', $notaDemo))->assertForbidden();

        // 4. Alur Revisi -> Perbaiki Draf DPM -> Validasi Tolak Realokasi
        $anggaranBeku = Anggaran::where('periode', '2026/2027')
            ->whereHas('ormawa', fn ($q) => $q->where('nama_ormawa', 'MAPANUSIDA'))
            ->firstOrFail();
        $anggaranHima = Anggaran::where('periode', '2026/2027')
            ->where('id_ormawa', $ormawaUser->id_ormawa)
            ->firstOrFail();

        // Buat draf realokasi baru
        $this->actingAs($dpm)->post(route('realokasi.store'), [
            'id_anggaran_asal' => $anggaranBeku->id_anggaran,
            'id_anggaran_tujuan' => $anggaranHima->id_anggaran,
            'nominal_realokasi' => 600000,
            'alasan' => 'Dukungan kegiatan riset mahasiswa teknik informatika.',
        ])->assertRedirect(route('realokasi.index'));

        $realokasi = Realokasi::latest('id_realokasi')->firstOrFail();

        // Kemahasiswaan kembalikan untuk revisi
        $this->actingAs($kemahasiswaan)->post(route('realokasi.validasi', $realokasi), [
            'keputusan' => 'revisi',
            'catatan_validator' => 'Mohon sesuaikan nominal menjadi Rp 500.000.',
        ])->assertRedirect(route('realokasi.index'));
        $this->assertSame('revisi', $realokasi->fresh()->status_realokasi);

        // Halaman realokasi menampilkan tombol Perbaiki Draf bagi DPM
        $this->actingAs($dpm)->get(route('realokasi.index'))
            ->assertOk()
            ->assertSee('Perbaiki Draf');

        // DPM perbaiki draf -> kembali menjadi status draf untuk divalidasi ulang
        $this->actingAs($dpm)->put(route('realokasi.update', $realokasi), [
            'id_anggaran_asal' => $anggaranBeku->id_anggaran,
            'id_anggaran_tujuan' => $anggaranHima->id_anggaran,
            'nominal_realokasi' => 500000,
            'alasan' => 'Nominal telah disesuaikan menjadi Rp 500.000 sesuai arahan Kemahasiswaan.',
        ])->assertRedirect(route('realokasi.index'));

        $this->assertSame('draf', $realokasi->fresh()->status_realokasi);
        $this->assertEquals(500000.0, (float) $realokasi->fresh()->nominal_realokasi);

        // Kemahasiswaan menolak tanpa catatan -> gagal validasi
        $this->actingAs($kemahasiswaan)->post(route('realokasi.validasi', $realokasi), [
            'keputusan' => 'ditolak',
            'catatan_validator' => '',
        ])->assertSessionHasErrors('catatan_validator');

        // Kemahasiswaan menolak dengan catatan -> status berubah menjadi ditolak & tidak bisa dieksekusi
        $this->actingAs($kemahasiswaan)->post(route('realokasi.validasi', $realokasi), [
            'keputusan' => 'ditolak',
            'catatan_validator' => 'Anggaran dialihkan ke prioritas kegiatan semester depan.',
        ])->assertRedirect(route('realokasi.index'));

        $this->assertSame('ditolak', $realokasi->fresh()->status_realokasi);
        $this->actingAs($dpm)->post(route('realokasi.eksekusi', $realokasi))->assertForbidden();

        // 5. Akurasi perhitungan dana_terpakai & serapan pasca-realokasi pada sumber beku tanpa pencairan
        $ormawaZero = Ormawa::create([
            'nama_ormawa' => 'UKM Riset Nol Serapan',
            'jenis_ormawa' => 'UKM',
            'status_aktif' => true,
        ]);
        $kat = KategoriAnggaran::where('nama_kategori', 'HIMA & UKM')->firstOrFail();
        $anggaranZeroBeku = Anggaran::create([
            'id_ormawa' => $ormawaZero->id_ormawa,
            'id_kategori' => $kat->id_kategori,
            'periode' => '2026/2027',
            'pagu_anggaran' => 4000000.00,
            'saldo_tersedia' => 4000000.00,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_akhir' => '2026-12-31',
            'status_anggaran' => 'dibekukan',
        ]);

        $this->actingAs($dpm)->post(route('realokasi.store'), [
            'id_anggaran_asal' => $anggaranZeroBeku->id_anggaran,
            'id_anggaran_tujuan' => $anggaranHima->id_anggaran,
            'nominal_realokasi' => 1500000,
            'alasan' => 'Pemindahan dana beku dari UKM yang belum menyerap anggaran.',
        ])->assertRedirect(route('realokasi.index'));

        $relZero = Realokasi::latest('id_realokasi')->firstOrFail();

        $this->actingAs($kemahasiswaan)->post(route('realokasi.validasi', $relZero), [
            'keputusan' => 'disetujui',
            'catatan_validator' => 'Disetujui.',
        ])->assertRedirect(route('realokasi.index'));

        $this->actingAs($dpm)->post(route('realokasi.eksekusi', $relZero))
            ->assertRedirect(route('realokasi.index'));

        $sumberSetelah = Anggaran::withRingkasanKeuangan()->findOrFail($anggaranZeroBeku->id_anggaran);
        $tujuanSetelah = Anggaran::withRingkasanKeuangan()->findOrFail($anggaranHima->id_anggaran);

        // Dana yang direalokasikan keluar TIDAK boleh dihitung sebagai dana terpakai Ormawa sumber
        $this->assertEquals(2500000.0, (float) $sumberSetelah->saldo_tersedia);
        $this->assertEquals(-1500000.0, $sumberSetelah->realokasi_neto);
        $this->assertEquals(2500000.0, $sumberSetelah->pagu_efektif);
        $this->assertEquals(0.0, $sumberSetelah->dana_terpakai);
        $this->assertEquals(0.0, $sumberSetelah->persentase_serapan);

        // Ormawa tujuan mencatat tambahan realokasi neto +1.500.000 & pagu efektif 5.591.205
        $this->assertEquals(1500000.0, $tujuanSetelah->realokasi_neto);
        $this->assertEquals(5591205.0, $tujuanSetelah->pagu_efektif);
    }
}
