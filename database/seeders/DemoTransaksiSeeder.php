<?php

namespace Database\Seeders;

use App\Models\Anggaran;
use App\Models\BuktiNota;
use App\Models\Lpj;
use App\Models\Notifikasi;
use App\Models\Ormawa;
use App\Models\Pencairan;
use App\Models\Proposal;
use App\Models\Realokasi;
use App\Models\User;
use Database\Seeders\Concerns\DitolakDiProduksi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoTransaksiSeeder extends Seeder
{
    use DitolakDiProduksi;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->tolakDiProduksi();

        $keuangan = User::where('email', 'birokeuangan@unusida.ac.id')->firstOrFail();
        $kemahasiswaan = User::where('email', 'birokemahasiswaan@unusida.ac.id')->firstOrFail();
        $dpm = User::where('email', 'dpm@unusida.ac.id')->firstOrFail();
        $userHima = User::where('email', 'himainformatika@unusida.ac.id')->firstOrFail();
        $userBemFik = User::where('email', 'bemfik@unusida.ac.id')->firstOrFail();

        $ormawas = Ormawa::all()->keyBy('nama_ormawa');
        $anggaransAktif = Anggaran::where('periode', '2026/2027')->get()->keyBy('id_ormawa');
        $anggaransArsip = Anggaran::where('periode', '2025/2026')->get()->keyBy('id_ormawa');
        $usersByOrmawa = User::whereNotNull('id_ormawa')->get()->keyBy('id_ormawa');

        // ============================================================
        // 1. DATA ARSIP PERIODE 2025/2026 (Status Anggaran = selesai)
        // ============================================================
        $kegiatanArsip2025 = [
            [
                'ormawa' => 'BEM Universitas (BEM U)',
                'judul' => 'Festival Kemerdekaan & Pekan Budaya UNUSIDA 2025',
                'tanggal' => '2025-11-18',
                'nominal_cair' => 4200000.00,
                'total_realisasi' => 4150000.00,
                'deskripsi' => 'Rangkaian pentas budaya, bazar mahasiswa, dan lomba kemahasiswaan tahun 2025.',
                'nota_nama' => 'Nota_Festival_Budaya_2025.pdf',
                'nota_ket' => 'Panggung, sound system, hadiah lomba, dan konsumsi panitia',
            ],
            [
                'ormawa' => 'BEM Universitas (BEM U)',
                'judul' => 'Muktamar & Penguatan Kepemimpinan Ormawa 2025',
                'tanggal' => '2026-02-14',
                'nominal_cair' => 3000000.00,
                'total_realisasi' => 2960000.00,
                'deskripsi' => 'Forum evaluasi program kerja dan upgrading pengurus seluruh Ormawa UNUSIDA.',
                'nota_nama' => 'Nota_Upgrading_Ormawa_2025.pdf',
                'nota_ket' => 'Konsumsi peserta, modul pelatihan, dan sertifikat',
            ],
            [
                'ormawa' => 'HIMA Teknik Informatika',
                'judul' => 'Informatics Coding Camp & Workshop Web 2025',
                'tanggal' => '2025-10-22',
                'nominal_cair' => 3200000.00,
                'total_realisasi' => 3140000.00,
                'deskripsi' => 'Pelatihan intensif pemrograman web modern untuk mahasiswa Prodi Teknik Informatika.',
                'nota_nama' => 'Nota_Coding_Camp_2025.pdf',
                'nota_ket' => 'Honor narasumber, konsumsi 90 peserta, dan merchandise',
            ],
            [
                'ormawa' => 'Futsal',
                'judul' => 'Liga Futsal Antar Fakultas UNUSIDA 2025',
                'tanggal' => '2025-12-06',
                'nominal_cair' => 3100000.00,
                'total_realisasi' => 3050000.00,
                'deskripsi' => 'Kompetisi futsal tahunan antar tim fakultas di lingkungan UNUSIDA.',
                'nota_nama' => 'Nota_Liga_Futsal_2025.pdf',
                'nota_ket' => 'Sewa lapangan futsal, wasit resmi, trofi, dan air mineral',
            ],
            [
                'ormawa' => 'BEM Fakultas Ilmu Komputer',
                'judul' => 'FIK Innovation Summit 2025',
                'tanggal' => '2026-01-25',
                'nominal_cair' => 3800000.00,
                'total_realisasi' => 3740000.00,
                'deskripsi' => 'Pameran proyek mahasiswa FIK dan seminar transformasi digital Sidoarjo.',
                'nota_nama' => 'Nota_FIK_Summit_2025.pdf',
                'nota_ket' => 'Booth pameran, banner, konsumsi, dan honor pembicara',
            ],
            [
                'ormawa' => 'KSR-PMI',
                'judul' => 'Diklat Tanggap Bencana & Donor Darah 2025',
                'tanggal' => '2025-11-30',
                'nominal_cair' => 2900000.00,
                'total_realisasi' => 2860000.00,
                'deskripsi' => 'Simulasi kebencanaan dan donor darah terbuka civitas akademika UNUSIDA.',
                'nota_nama' => 'Nota_Diklat_KSR_2025.pdf',
                'nota_ket' => 'Peralatan simulasi P3K, paket gizi pendonor, dan konsumsi',
            ],
        ];

        $seedKegiatanSelesai = function (array $list, $anggaranMap, string $periodeSlug) use ($ormawas, $usersByOrmawa, $userHima, $keuangan): void {
            foreach ($list as $idx => $item) {
                $ormawa = $ormawas->get($item['ormawa']);
                if (! $ormawa) {
                    continue;
                }

                $anggaran = $anggaranMap->get($ormawa->id_ormawa);
                if (! $anggaran) {
                    continue;
                }

                $pengaju = $usersByOrmawa->get($ormawa->id_ormawa) ?? $userHima;
                $ormawaSlug = Str::slug($ormawa->nama_ormawa);
                $suffix = $idx + 1;

                $proposalPath = "{$periodeSlug}/{$ormawaSlug}/proposal/proposal_{$suffix}.pdf";
                $privateLpjPath = "{$periodeSlug}/{$ormawaSlug}/lpj-nota/lpj_{$suffix}.pdf";
                $notaPath = "{$periodeSlug}/{$ormawaSlug}/lpj-nota/nota_{$suffix}.pdf";
                $publicLpjPath = "{$periodeSlug}/ringkasan-lpj/{$ormawaSlug}_lpj_{$suffix}.pdf";

                $nominalCairRp = 'Rp '.number_format((float) $item['nominal_cair'], 0, ',', '.');
                $realisasiRp = 'Rp '.number_format((float) $item['total_realisasi'], 0, ',', '.');
                $sisaKegiatanRp = 'Rp '.number_format(max(0.0, (float) $item['nominal_cair'] - (float) $item['total_realisasi']), 0, ',', '.');

                Storage::disk('local')->put($proposalPath, $this->buildReadablePdf(
                    'PROPOSAL KEGIATAN ORMAWA',
                    [
                        'Ormawa Pengaju' => $ormawa->nama_ormawa.' ('.$ormawa->jenis_ormawa.')',
                        'Periode Anggaran' => $anggaran->periode,
                        'Judul Kegiatan' => $item['judul'],
                        'Tanggal Pelaksanaan' => $item['tanggal'],
                        'Nominal Pengajuan' => $nominalCairRp,
                        'Status Dokumen' => 'Disetujui & Dicairkan',
                        'Ringkasan Kegiatan' => $item['deskripsi'],
                    ],
                    'Dokumen internal pengajuan kegiatan DanaOrmawa UNUSIDA.'
                ));

                Storage::disk('local')->put($privateLpjPath, $this->buildReadablePdf(
                    'LAPORAN PERTANGGUNGJAWABAN (LPJ) LENGKAP',
                    [
                        'Ormawa Pelaksana' => $ormawa->nama_ormawa,
                        'Periode Anggaran' => $anggaran->periode,
                        'Judul Kegiatan' => $item['judul'],
                        'Tanggal Pelaksanaan' => $item['tanggal'],
                        'Dana Dicairkan' => $nominalCairRp,
                        'Total Realisasi Aktual' => $realisasiRp,
                        'Selisih / Sisa Kegiatan' => $sisaKegiatanRp,
                        'Status Verifikasi' => 'VALID - Terverifikasi Biro Kemahasiswaan & Keuangan',
                        'Uraian Pelaksanaan' => $item['deskripsi'],
                    ],
                    'Arsip internal LPJ lengkap beserta rincian realisasi anggaran.'
                ));

                Storage::disk('local')->put($notaPath, $this->buildReadablePdf(
                    'BUKTI NOTA / KWITANSI BELANJA',
                    [
                        'Nama Berkas' => $item['nota_nama'],
                        'Ormawa' => $ormawa->nama_ormawa,
                        'Kegiatan' => $item['judul'],
                        'Periode' => $anggaran->periode,
                        'Nominal Nota' => $realisasiRp,
                        'Rincian Item Belanja' => $item['nota_ket'],
                        'Klasifikasi Akses' => 'DOKUMEN PRIVAT INTERNAL (Bukan Publik)',
                    ],
                    'Lampiran bukti transaksi belanja resmi terverifikasi Biro Keuangan.'
                ));

                Storage::disk('public')->put($publicLpjPath, $this->buildReadablePdf(
                    'RINGKASAN LPJ PUBLIK (TERVERIFIKASI)',
                    [
                        'Organisasi Mahasiswa' => $ormawa->nama_ormawa.' ('.$ormawa->jenis_ormawa.')',
                        'Periode Anggaran' => $anggaran->periode,
                        'Nama Kegiatan' => $item['judul'],
                        'Tanggal Pelaksanaan' => $item['tanggal'],
                        'Dana Dicairkan' => $nominalCairRp,
                        'Realisasi Terverifikasi' => $realisasiRp,
                        'Ringkasan Kegiatan' => $item['deskripsi'],
                        'Status Publikasi' => 'VALID - Dipublikasikan di Portal Transparansi UNUSIDA',
                    ],
                    'Ringkasan publik resmi DanaOrmawa UNUSIDA tanpa data nota internal.'
                ));

                $proposal = Proposal::create([
                    'id_ormawa' => $ormawa->id_ormawa,
                    'id_anggaran' => $anggaran->id_anggaran,
                    'judul_kegiatan' => $item['judul'],
                    'tanggal_kegiatan' => $item['tanggal'],
                    'nominal_pengajuan' => $item['nominal_cair'],
                    'deskripsi' => $item['deskripsi'],
                    'file_proposal' => $proposalPath,
                    'status_proposal' => 'selesai',
                    'id_pengaju' => $pengaju->id_user,
                ]);

                Pencairan::create([
                    'id_proposal' => $proposal->id_proposal,
                    'nominal_cair' => $item['nominal_cair'],
                    'tanggal_cair' => now()->parse($item['tanggal'])->subDays(5)->toDateString(),
                    'metode_pencairan' => 'Transfer Bank Bendahara',
                    'status_pencairan' => 'berhasil',
                    'id_verifikator' => $keuangan->id_user,
                ]);

                $lpj = Lpj::create([
                    'id_proposal' => $proposal->id_proposal,
                    'total_realisasi' => $item['total_realisasi'],
                    'file_lpj' => $privateLpjPath,
                    'file_lpj_publik' => $publicLpjPath,
                    'file_nota' => $notaPath,
                    'catatan_verifikasi' => 'Seluruh dokumen dan bukti nota telah diverifikasi valid oleh Biro Kemahasiswaan & Keuangan.',
                    'status_lpj' => 'valid',
                    'id_pengunggah' => $pengaju->id_user,
                    'tanggal_upload' => now()->parse($item['tanggal'])->addDays(10),
                ]);

                BuktiNota::create([
                    'id_lpj' => $lpj->id_lpj,
                    'nama_file' => $item['nota_nama'],
                    'file_path' => $notaPath,
                    'keterangan' => $item['nota_ket'],
                    'nominal_nota' => $item['total_realisasi'],
                ]);
            }
        };

        $seedKegiatanSelesai($kegiatanArsip2025, $anggaransArsip, '2025-2026');

        // ============================================================
        // 2. DATA PERIODE AKTIF 2026/2027
        // ============================================================
        $kegiatanSelesai = [
            // BEM Universitas (Total cair Rp 5.500.000)
            [
                'ormawa' => 'BEM Universitas (BEM U)',
                'judul' => 'Pekan Ilmiah & Festival Mahasiswa UNUSIDA 2026',
                'tanggal' => now()->subMonths(1)->subDays(18)->toDateString(),
                'nominal_cair' => 3500000.00,
                'total_realisasi' => 3450000.00,
                'deskripsi' => 'Rangkaian lomba karya tulis ilmiah, debat mahasiswa, dan gelar karya inovasi tingkat universitas.',
                'nota_nama' => 'Nota_Pekan_Ilmiah_UNUSIDA.pdf',
                'nota_ket' => 'Hadiah pemenang, honor juri, konsumsi peserta, dan perlengkapan panggung',
            ],
            [
                'ormawa' => 'BEM Universitas (BEM U)',
                'judul' => 'Seminar Nasional Kepemimpinan & Kebangsaan',
                'tanggal' => now()->subMonths(2)->subDays(12)->toDateString(),
                'nominal_cair' => 2000000.00,
                'total_realisasi' => 1970000.00,
                'deskripsi' => 'Seminar kebangsaan dan penguatan karakter kepemimpinan bagi aktivis mahasiswa UNUSIDA.',
                'nota_nama' => 'Nota_Seminar_Kebangsaan_BEMU.pdf',
                'nota_ket' => 'Konsumsi audiens, sertifikat, backdrop, dan cenderamata narasumber',
            ],
            [
                'ormawa' => 'DPM Universitas',
                'judul' => 'Kongres Mahasiswa & Sidang Pleno Pengawasan',
                'tanggal' => now()->subMonths(2)->subDays(10)->toDateString(),
                'nominal_cair' => 4200000.00,
                'total_realisasi' => 4120000.00,
                'deskripsi' => 'Sidang pleno evaluasi peraturan kemahasiswaan dan pengawasan serapan anggaran seluruh Ormawa.',
                'nota_nama' => 'Nota_Sidang_Pleno_DPM.pdf',
                'nota_ket' => 'Perlengkapan sidang, buku panduan legislasi, dan konsumsi delegasi Ormawa',
            ],
            [
                'ormawa' => 'BEM Fakultas Teknik',
                'judul' => 'Engineering Expo & Lomba Inovasi Tepat Guna',
                'tanggal' => now()->subMonths(2)->subDays(4)->toDateString(),
                'nominal_cair' => 2800000.00,
                'total_realisasi' => 2740000.00,
                'deskripsi' => 'Pameran prototipe rekayasa teknik dan kompetisi teknologi tepat guna mahasiswa Fakultas Teknik.',
                'nota_nama' => 'Nota_Engineering_Expo_FT.pdf',
                'nota_ket' => 'Sewa stan pameran, piala kejuaraan, spanduk, dan konsumsi panitia',
            ],
            [
                'ormawa' => 'BEM Fakultas Ilmu Komputer',
                'judul' => 'Latihan Keterampilan Manajemen Mahasiswa (LKMM) FIK',
                'tanggal' => now()->subMonths(2)->toDateString(),
                'nominal_cair' => 3200000.00,
                'total_realisasi' => 3150000.00,
                'deskripsi' => 'Pelatihan kepemimpinan dan tata kelola organisasi mahasiswa tingkat Fakultas Ilmu Komputer.',
                'nota_nama' => 'Nota_Pelatihan_LKMM_FIK.pdf',
                'nota_ket' => 'Konsumsi, modul pelatihan, dan sertifikat peserta LKMM',
            ],
            [
                'ormawa' => 'BEM Fakultas Ekonomi',
                'judul' => 'Bazar UMKM & Seminar Kewirausahaan Muda Sidoarjo',
                'tanggal' => now()->subMonths(1)->subDays(22)->toDateString(),
                'nominal_cair' => 2600000.00,
                'total_realisasi' => 2550000.00,
                'deskripsi' => 'Bazar produk kreatif mahasiswa dan talkshow pengembangan bisnis UMKM bersama praktisi lokal.',
                'nota_nama' => 'Nota_Bazar_UMKM_FE.pdf',
                'nota_ket' => 'Tenda bazar, sound system, honor narasumber, dan konsumsi',
            ],
            [
                'ormawa' => 'BEM Fakultas Keguruan dan Ilmu Pendidikan (FKIP)',
                'judul' => 'Pelatihan Media Pembelajaran Interaktif Mahasiswa FKIP',
                'tanggal' => now()->subMonths(1)->subDays(28)->toDateString(),
                'nominal_cair' => 1750000.00,
                'total_realisasi' => 1720000.00,
                'deskripsi' => 'Workshop pembuatan media ajar kreatif berbasis digital untuk calon pendidik muda.',
                'nota_nama' => 'Nota_Workshop_Media_FKIP.pdf',
                'nota_ket' => 'Modul workshop, konsumsi peserta, dan sertifikat pelatihan',
            ],
            [
                'ormawa' => 'BEM Fakultas Agama Islam',
                'judul' => 'Kajian Moderasi Beragama & Festival Hadrah Kampus',
                'tanggal' => now()->subMonths(2)->subDays(6)->toDateString(),
                'nominal_cair' => 2500000.00,
                'total_realisasi' => 2460000.00,
                'deskripsi' => 'Dialog keislaman rahmatan lil alamin dirangkai dengan festival seni hadrah antar mahasiswa.',
                'nota_nama' => 'Nota_Festival_Hadrah_FAI.pdf',
                'nota_ket' => 'Peralatan panggung, trofi pemenang, konsumsi, dan dokumentasi',
            ],
            [
                'ormawa' => 'HIMA Teknik Industri',
                'judul' => 'Seminar Supply Chain & Kunjungan Pabrik Manufaktur',
                'tanggal' => now()->subMonths(2)->subDays(14)->toDateString(),
                'nominal_cair' => 2000000.00,
                'total_realisasi' => 1960000.00,
                'deskripsi' => 'Kuliah tamu manajemen rantai pasok dan kunjungan lapangan ke kawasan industri Sidoarjo.',
                'nota_nama' => 'Nota_Kunjungan_Industri_TI.pdf',
                'nota_ket' => 'Sewa bus kunjungan, konsumsi peserta, dan kenang-kenangan perusahaan',
            ],
            [
                'ormawa' => 'HIMA Sistem Informasi',
                'judul' => 'Bootcamp Analisis Data & Business Intelligence',
                'tanggal' => now()->subMonths(1)->subDays(19)->toDateString(),
                'nominal_cair' => 2200000.00,
                'total_realisasi' => 2150000.00,
                'deskripsi' => 'Pelatihan praktis visualisasi data dan perancangan dashboard bisnis untuk mahasiswa SI.',
                'nota_nama' => 'Nota_Bootcamp_Data_SI.pdf',
                'nota_ket' => 'Honor mentor praktisi, konsumsi peserta, dan cetak sertifikat',
            ],
            [
                'ormawa' => 'HIMA Teknik Informatika',
                'judul' => 'Informatics Welcome Gathering 2026',
                'tanggal' => now()->subMonths(3)->toDateString(),
                'nominal_cair' => 800000.00,
                'total_realisasi' => 785000.00,
                'deskripsi' => 'Kegiatan orientasi akademik dan pengenalan organisasi mahasiswa baru Prodi Teknik Informatika.',
                'nota_nama' => 'Nota_Konsumsi_Welcome_Gathering.pdf',
                'nota_ket' => 'Konsumsi peserta 120 pax, spanduk backdrop, dan sertifikat narasumber',
            ],
            [
                'ormawa' => 'HIMA Desain Komunikasi Visual (DKV)',
                'judul' => 'Pameran Karya Desain & Workshop Ilustrasi Digital',
                'tanggal' => now()->subMonths(1)->subDays(12)->toDateString(),
                'nominal_cair' => 2400000.00,
                'total_realisasi' => 2350000.00,
                'deskripsi' => 'Eksibisi karya visual mahasiswa DKV beserta sesi bedah portofolio ilustrasi komersial.',
                'nota_nama' => 'Nota_Pameran_DKV.pdf',
                'nota_ket' => 'Cetak poster pameran, papan display, perlengkapan galeri, dan konsumsi',
            ],
            [
                'ormawa' => 'HIMA Manajemen',
                'judul' => 'Business Plan Competition Mahasiswa Sidoarjo',
                'tanggal' => now()->subMonths(2)->subDays(2)->toDateString(),
                'nominal_cair' => 2100000.00,
                'total_realisasi' => 2040000.00,
                'deskripsi' => 'Kompetisi rencana bisnis kreatif antar tim mahasiswa se-Kabupaten Sidoarjo.',
                'nota_nama' => 'Nota_BPC_Manajemen.pdf',
                'nota_ket' => 'Hadiah pembinaan juara, dewan juri, konsumsi finalis, dan publikasi',
            ],
            [
                'ormawa' => 'HIMA Akuntansi',
                'judul' => 'Pelatihan Perpajakan & Audit Dasar Mahasiswa',
                'tanggal' => now()->subMonths(1)->subDays(25)->toDateString(),
                'nominal_cair' => 1200000.00,
                'total_realisasi' => 1180000.00,
                'deskripsi' => 'Bimbingan teknis pelaporan pajak digital dan simulasi pemeriksaan laporan keuangan.',
                'nota_nama' => 'Nota_Pelatihan_Pajak_Akuntansi.pdf',
                'nota_ket' => 'Modul latihan pajak, snack box peserta, dan honor pemateri',
            ],
            [
                'ormawa' => 'HIMA PGSD',
                'judul' => 'Bakti Pendidikan & Lomba Alat Peraga Edukatif',
                'tanggal' => now()->subMonths(1)->subDays(16)->toDateString(),
                'nominal_cair' => 2300000.00,
                'total_realisasi' => 2250000.00,
                'deskripsi' => 'Pengabdian literasi di sekolah dasar mitra dan kompetisi pembuatan alat peraga kreatif.',
                'nota_nama' => 'Nota_Bakti_Pendidikan_PGSD.pdf',
                'nota_ket' => 'Bahan alat peraga, donasi buku bacaan anak, transportasi, dan konsumsi',
            ],
            [
                'ormawa' => 'KSR-PMI',
                'judul' => 'Aksi Donor Darah Kampus & Diklat Pertolongan Pertama',
                'tanggal' => now()->subMonths(2)->subDays(8)->toDateString(),
                'nominal_cair' => 2500000.00,
                'total_realisasi' => 2430000.00,
                'deskripsi' => 'Kegiatan donor darah rutin bersama PMI Sidoarjo dan pelatihan dasar pertolongan pertama.',
                'nota_nama' => 'Nota_Donor_Darah_KSR.pdf',
                'nota_ket' => 'Paket gizi pendonor, perlengkapan P3K, spanduk, dan konsumsi tim medis',
            ],
            [
                'ormawa' => 'Pramuka',
                'judul' => 'Kemah Bakti Racana & Pengabdian Desa Binaan',
                'tanggal' => now()->subMonths(2)->subDays(16)->toDateString(),
                'nominal_cair' => 2200000.00,
                'total_realisasi' => 2160000.00,
                'deskripsi' => 'Perkemahan bakti masyarakat, penanaman pohon, dan pelatihan kepramukaan bagi anggota baru.',
                'nota_nama' => 'Nota_Kemah_Bakti_Pramuka.pdf',
                'nota_ket' => 'Logistik perkemahan, bibit pohon, sewa tenda, dan konsumsi peserta',
            ],
            [
                'ormawa' => 'Futsal',
                'judul' => 'Turnamen Futsal UNUSIDA Cup Antar Pelajar & Mahasiswa',
                'tanggal' => now()->subMonths(1)->subDays(10)->toDateString(),
                'nominal_cair' => 2600000.00,
                'total_realisasi' => 2580000.00,
                'deskripsi' => 'Kompetisi futsal tahunan piala rektor yang diikuti tim kampus dan SMA/SMK se-Sidoarjo.',
                'nota_nama' => 'Nota_Turnamen_Futsal_Cup.pdf',
                'nota_ket' => 'Sewa GOR futsal, honor wasit resmi, trofi, dan perlengkapan pertandingan',
            ],
            [
                'ormawa' => 'E-Sport',
                'judul' => 'UNUSIDA Mobile Legends & Valorant Campus Cup',
                'tanggal' => now()->subMonths(1)->subDays(14)->toDateString(),
                'nominal_cair' => 2100000.00,
                'total_realisasi' => 2050000.00,
                'deskripsi' => 'Turnamen e-sport resmi tingkat kampus sebagai wadah penjaringan atlet mahasiswa.',
                'nota_nama' => 'Nota_Campus_Cup_Esport.pdf',
                'nota_ket' => 'Hadiah pemenang, perangkat siaran langsung, internet khusus, dan konsumsi panitia',
            ],
            [
                'ormawa' => 'PADUSIDA',
                'judul' => 'Konser Paduan Suara & Pelatihan Vokal Tahunan',
                'tanggal' => now()->subMonths(2)->subDays(19)->toDateString(),
                'nominal_cair' => 1600000.00,
                'total_realisasi' => 1560000.00,
                'deskripsi' => 'Pentas paduan suara mahasiswa UNUSIDA beserta klinik teknik vokal bersama pelatih profesional.',
                'nota_nama' => 'Nota_Konser_PADUSIDA.pdf',
                'nota_ket' => 'Honor pelatih vokal, partitur musik, kostum tampil, dan konsumsi',
            ],
            [
                'ormawa' => 'Semita Tari',
                'judul' => 'Festival Seni & Tari Tradisional Nusantara',
                'tanggal' => now()->subMonths(4)->toDateString(),
                'nominal_cair' => 1000000.00,
                'total_realisasi' => 980000.00,
                'deskripsi' => 'Pementasan tari daerah dan apresiasi seni budaya tradisional di lingkungan kampus.',
                'nota_nama' => 'Nota_Sewa_Kostum_SemitaTari.pdf',
                'nota_ket' => 'Sewa kostum tari, tata rias, dan perlengkapan panggung',
            ],
            [
                'ormawa' => 'MAPANUSIDA',
                'judul' => 'Aksi Penanaman Mangrove Pesisir Sidoarjo',
                'tanggal' => now()->subMonths(4)->subDays(5)->toDateString(),
                'nominal_cair' => 800000.00,
                'total_realisasi' => 780000.00,
                'deskripsi' => 'Kegiatan pelestarian pesisir berupa penanaman 500 bibit mangrove bersama komunitas lingkungan.',
                'nota_nama' => 'Nota_Bibit_Mangrove_MAPANUSIDA.pdf',
                'nota_ket' => 'Pembelian bibit mangrove, transportasi lokal, dan konsumsi relawan',
            ],
        ];

        $seedKegiatanSelesai($kegiatanSelesai, $anggaransAktif, '2026-2027');

        // Contoh workflow berjalan untuk HIMA Teknik Informatika (Periode 2026/2027)
        $himaTi = $ormawas->get('HIMA Teknik Informatika');
        $angHimaTi = $anggaransAktif->get($himaTi->id_ormawa);
        $bemFik = $ormawas->get('BEM Fakultas Ilmu Komputer');
        $angBemFik = $anggaransAktif->get($bemFik->id_ormawa);
        $semitaTari = $ormawas->get('Semita Tari');
        $angSemita = $anggaransAktif->get($semitaTari->id_ormawa);

        $himaSlug = Str::slug($himaTi->nama_ormawa);
        $bemFikSlug = Str::slug($bemFik->nama_ormawa);

        $sampleHimaProp = "2026-2027/{$himaSlug}/proposal/sample_proposal.pdf";
        $sampleHimaLpj = "2026-2027/{$himaSlug}/lpj-nota/lpj_ai_seminar.pdf";
        $sampleHimaNota1 = "2026-2027/{$himaSlug}/lpj-nota/nota_honor_ai.pdf";
        $sampleHimaNota2 = "2026-2027/{$himaSlug}/lpj-nota/nota_snack_ai.pdf";
        $sampleBemFikProp = "2026-2027/{$bemFikSlug}/proposal/sample_proposal.pdf";

        Storage::disk('local')->put($sampleHimaProp, $this->buildReadablePdf(
            'PROPOSAL KEGIATAN ORMAWA',
            [
                'Ormawa Pengaju' => 'HIMA Teknik Informatika (HIMA)',
                'Periode Anggaran' => '2026/2027',
                'Dokumen' => 'Proposal Kegiatan & Rencana Anggaran Biaya (RAB)',
                'Pengaju' => $userHima->nama,
                'Keterangan' => 'Dokumen proposal resmi yang diajukan melalui DanaOrmawa UNUSIDA untuk ditinjau Biro Kemahasiswaan dan dicairkan Biro Keuangan.',
            ],
            'Berkas proposal tersimpan pada storage privat terproteksi.'
        ));
        Storage::disk('local')->put($sampleHimaLpj, $this->buildReadablePdf(
            'LAPORAN PERTANGGUNGJAWABAN (LPJ) KEGIATAN',
            [
                'Ormawa Pelaksana' => 'HIMA Teknik Informatika',
                'Periode Anggaran' => '2026/2027',
                'Judul Kegiatan' => 'Seminar Karir & AI for Industry',
                'Dana Dicairkan' => 'Rp 700.000',
                'Total Realisasi' => 'Rp 690.000',
                'Status LPJ' => 'Menunggu Verifikasi Biro Kemahasiswaan & Keuangan',
            ],
            'LPJ dalam antrean verifikasi. Ringkasan akan terbit publik setelah disahkan Valid.'
        ));
        Storage::disk('local')->put($sampleHimaNota1, $this->buildReadablePdf(
            'BUKTI NOTA / KWITANSI BELANJA',
            [
                'Nama Berkas' => 'Nota_Honor_Narasumber_AI.pdf',
                'Ormawa' => 'HIMA Teknik Informatika',
                'Kegiatan' => 'Seminar Karir & AI for Industry',
                'Keterangan Item' => 'Honorarium 2 pembicara industri',
                'Nominal Nota' => 'Rp 450.000',
            ],
            'Bukti nota privat internal untuk pemeriksaan Biro Keuangan.'
        ));
        Storage::disk('local')->put($sampleHimaNota2, $this->buildReadablePdf(
            'BUKTI NOTA / KWITANSI BELANJA',
            [
                'Nama Berkas' => 'Nota_Snack_Seminar_AI.pdf',
                'Ormawa' => 'HIMA Teknik Informatika',
                'Kegiatan' => 'Seminar Karir & AI for Industry',
                'Keterangan Item' => 'Snack box peserta seminar',
                'Nominal Nota' => 'Rp 240.000',
            ],
            'Bukti nota privat internal untuk pemeriksaan Biro Keuangan.'
        ));
        Storage::disk('local')->put($sampleBemFikProp, $this->buildReadablePdf(
            'PROPOSAL KEGIATAN ORMAWA',
            [
                'Ormawa Pengaju' => 'BEM Fakultas Ilmu Komputer (BEM Fakultas)',
                'Periode Anggaran' => '2026/2027',
                'Judul Kegiatan' => 'Computing & Innovation Expo 2026',
                'Nominal Pengajuan' => 'Rp 1.200.000',
                'Status' => 'Disetujui Kemahasiswaan - Menunggu Pencairan Biro Keuangan',
                'Deskripsi' => 'Pameran proyek inovasi teknologi mahasiswa lintas prodi Fakultas Ilmu Komputer.',
            ],
            'Berkas proposal siap dicairkan oleh Biro Keuangan UNUSIDA.'
        ));

        // HIMA Teknik Informatika - Proposal Dicairkan + LPJ Menunggu Verifikasi (Rp 700.000)
        $p2 = Proposal::create([
            'id_ormawa' => $himaTi->id_ormawa,
            'id_anggaran' => $angHimaTi->id_anggaran,
            'judul_kegiatan' => 'Seminar Karir & AI for Industry',
            'tanggal_kegiatan' => now()->subDays(20)->toDateString(),
            'nominal_pengajuan' => 700000.00,
            'deskripsi' => 'Seminar kesiapan karir teknologi kecerdasan buatan bersama praktisi industri nasional.',
            'file_proposal' => $sampleHimaProp,
            'status_proposal' => 'dicairkan',
            'id_pengaju' => $userHima->id_user,
        ]);

        Pencairan::create([
            'id_proposal' => $p2->id_proposal,
            'nominal_cair' => 700000.00,
            'tanggal_cair' => now()->subDays(25)->toDateString(),
            'metode_pencairan' => 'Transfer Bank Bendahara',
            'status_pencairan' => 'berhasil',
            'id_verifikator' => $keuangan->id_user,
        ]);

        $lpj2 = Lpj::create([
            'id_proposal' => $p2->id_proposal,
            'total_realisasi' => 690000.00,
            'file_lpj' => $sampleHimaLpj,
            'file_lpj_publik' => null,
            'file_nota' => $sampleHimaNota1,
            'status_lpj' => 'diajukan',
            'id_pengunggah' => $userHima->id_user,
            'tanggal_upload' => now()->subDays(3),
        ]);

        BuktiNota::create([
            'id_lpj' => $lpj2->id_lpj,
            'nama_file' => 'Nota_Honor_Narasumber_AI.pdf',
            'file_path' => $sampleHimaNota1,
            'keterangan' => 'Honorarium 2 pembicara industri',
            'nominal_nota' => 450000.00,
        ]);
        BuktiNota::create([
            'id_lpj' => $lpj2->id_lpj,
            'nama_file' => 'Nota_Snack_Seminar_AI.pdf',
            'file_path' => $sampleHimaNota2,
            'keterangan' => 'Snack box peserta seminar',
            'nominal_nota' => 240000.00,
        ]);

        // HIMA Teknik Informatika - Proposal Revisi (Rp 1.200.000)
        Proposal::create([
            'id_ormawa' => $himaTi->id_ormawa,
            'id_anggaran' => $angHimaTi->id_anggaran,
            'judul_kegiatan' => 'Kunjungan Industri Tech Valley',
            'tanggal_kegiatan' => now()->addDays(25)->toDateString(),
            'nominal_pengajuan' => 1200000.00,
            'deskripsi' => 'Kunjungan pembelajaran langsung mahasiswa semester 4 ke perusahaan teknologi dan inkubator startup.',
            'file_proposal' => $sampleHimaProp,
            'catatan_revisi' => 'RAB konsumsi melebihi plafon harian SBU. Mohon sesuaikan rincian biaya transportasi dan lampirkan surat balasan perusahaan tujuan.',
            'status_proposal' => 'revisi',
            'id_pengaju' => $userHima->id_user,
        ]);

        // HIMA Teknik Informatika - Proposal Diajukan (Menunggu Review Kemahasiswaan) (Rp 800.000)
        Proposal::create([
            'id_ormawa' => $himaTi->id_ormawa,
            'id_anggaran' => $angHimaTi->id_anggaran,
            'judul_kegiatan' => 'Workshop UI/UX Design Sprint',
            'tanggal_kegiatan' => now()->addDays(18)->toDateString(),
            'nominal_pengajuan' => 800000.00,
            'deskripsi' => 'Pelatihan intensif perancangan antarmuka produk digital bagi 60 mahasiswa lintas angkatan.',
            'file_proposal' => $sampleHimaProp,
            'status_proposal' => 'diajukan',
            'id_pengaju' => $userHima->id_user,
        ]);

        // BEM Fakultas Ilmu Komputer - Proposal Disetujui (Menunggu Pencairan)
        Proposal::create([
            'id_ormawa' => $bemFik->id_ormawa,
            'id_anggaran' => $angBemFik->id_anggaran,
            'judul_kegiatan' => 'Computing & Innovation Expo 2026',
            'tanggal_kegiatan' => now()->addDays(20)->toDateString(),
            'nominal_pengajuan' => 1200000.00,
            'deskripsi' => 'Pameran proyek inovasi teknologi mahasiswa lintas prodi Fakultas Ilmu Komputer.',
            'file_proposal' => $sampleBemFikProp,
            'status_proposal' => 'disetujui',
            'id_pengaju' => $userBemFik->id_user,
        ]);

        // Data Realokasi Anggaran (Dana Beku Semita Tari)
        Realokasi::create([
            'id_anggaran_asal' => $angSemita->id_anggaran,
            'id_anggaran_tujuan' => $angHimaTi->id_anggaran,
            'nominal_realokasi' => 1000000.00,
            'alasan' => 'Dukungan penyelenggaraan TechFest & Hackathon Nasional 2026 mengingat potensi prestasi HIMA Teknik Informatika.',
            'catatan_validator' => 'Disetujui sesuai berita acara evaluasi semester berjalan.',
            'status_realokasi' => 'disetujui',
            'id_pembuat' => $dpm->id_user,
            'id_validator' => $kemahasiswaan->id_user,
        ]);

        Realokasi::create([
            'id_anggaran_asal' => $angSemita->id_anggaran,
            'id_anggaran_tujuan' => $angBemFik->id_anggaran,
            'nominal_realokasi' => 500000.00,
            'alasan' => 'Tambahan anggaran pameran inovasi Computing Expo BEM Fakultas Ilmu Komputer dengan capaian serapan di atas 60%.',
            'status_realokasi' => 'draf',
            'id_pembuat' => $dpm->id_user,
        ]);

        // Notifikasi Demo untuk semua role
        Notifikasi::create([
            'id_user' => $userHima->id_user,
            'judul' => 'Peringatan Evaluasi Bulan ke-5',
            'pesan' => 'Serapan anggaran HIMA Teknik Informatika saat ini 37.5% (< 50%). Segera realisasikan kegiatan sebelum pembekuan otomatis di bulan ke-6.',
            'jenis' => 'peringatan',
            'status_baca' => false,
        ]);
        Notifikasi::create([
            'id_user' => $userHima->id_user,
            'judul' => 'Catatan Revisi Proposal Ditambahkan',
            'pesan' => 'Proposal "Kunjungan Industri Tech Valley" memerlukan penyesuaian RAB konsumsi dan transportasi dari Biro Kemahasiswaan.',
            'jenis' => 'revisi',
            'status_baca' => false,
        ]);
        Notifikasi::create([
            'id_user' => $userHima->id_user,
            'judul' => 'Dana Cair ke Rekening Bendahara',
            'pesan' => 'Pencairan Rp 700.000 untuk kegiatan "Seminar Karir & AI for Industry" telah diverifikasi Biro Keuangan.',
            'jenis' => 'persetujuan',
            'status_baca' => true,
        ]);
        Notifikasi::create([
            'id_user' => $dpm->id_user,
            'judul' => 'Anggaran Semita Tari & MAPANUSIDA Dibekukan',
            'pesan' => 'Sisa saldo milik UKM Semita Tari (Rp 3.000.000) dan MAPANUSIDA (Rp 3.200.000) dibekukan otomatis pada evaluasi bulan ke-6. Silakan susun draf realokasi.',
            'jenis' => 'realokasi',
            'status_baca' => false,
        ]);
        Notifikasi::create([
            'id_user' => $kemahasiswaan->id_user,
            'judul' => 'Proposal Baru Menunggu Verifikasi',
            'pesan' => 'HIMA Teknik Informatika mengajukan proposal "Workshop UI/UX Design Sprint" senilai Rp 800.000.',
            'jenis' => 'persetujuan',
            'status_baca' => false,
        ]);
        Notifikasi::create([
            'id_user' => $keuangan->id_user,
            'judul' => 'Proposal Disetujui Siap Dicairkan',
            'pesan' => 'Proposal "Computing & Innovation Expo 2026" milik BEM Fakultas Ilmu Komputer (Rp 1.200.000) menunggu pencatatan pencairan dana.',
            'jenis' => 'persetujuan',
            'status_baca' => false,
        ]);
    }

    /**
     * Menghasilkan dokumen PDF 1.4 valid berisi teks informatif agar pratinjau demo tampil rapi.
     *
     * @param  array<string, string>  $fields
     */
    private function buildReadablePdf(string $documentTitle, array $fields, string $footerNote): string
    {
        $escape = static function (string $text): string {
            $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? $text;
            $ascii = preg_replace('/\s+/', ' ', trim($ascii)) ?? '';

            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        $commands = [];

        // Emerald header banner (#0E8A4E)
        $commands[] = '0.055 0.541 0.306 rg';
        $commands[] = '0 712 612 80 re f';

        // Header text (white)
        $commands[] = '1 1 1 rg';
        $commands[] = 'BT /F2 14 Tf 48 758 Td (DANAORMAWA UNUSIDA) Tj ET';
        $commands[] = 'BT /F1 9.5 Tf 48 740 Td (Universitas Nahdlatul Ulama Sidoarjo - Sistem Informasi Keuangan Ormawa) Tj ET';

        // Document title section
        $commands[] = '0.059 0.090 0.165 rg';
        $commands[] = 'BT /F2 15 Tf 48 672 Td ('.$escape($documentTitle).') Tj ET';

        // Accent divider line
        $commands[] = '0.055 0.541 0.306 RG 1.5 w 48 660 m 564 660 l S';

        // Structured key-value content rows
        $y = 630;
        foreach ($fields as $label => $value) {
            if ($y < 110) {
                break;
            }

            $commands[] = '0.392 0.455 0.545 rg';
            $commands[] = 'BT /F2 9 Tf 48 '.$y.' Td ('.$escape(strtoupper($label)).') Tj ET';
            $y -= 15;

            $wrappedLines = explode("\n", wordwrap($value, 82, "\n", true));
            $commands[] = '0.059 0.090 0.165 rg';
            foreach ($wrappedLines as $line) {
                if ($y < 95) {
                    break;
                }
                $commands[] = 'BT /F1 11 Tf 48 '.$y.' Td ('.$escape($line).') Tj ET';
                $y -= 15;
            }

            // Subtle row separator
            $commands[] = '0.886 0.910 0.941 RG 0.6 w 48 '.($y + 5).' m 564 '.($y + 5).' l S';
            $y -= 12;
        }

        // Verification footer box
        $commands[] = '0.906 0.961 0.933 rg 48 52 516 42 re f';
        $commands[] = '0.055 0.541 0.306 rg';
        $commands[] = 'BT /F2 9.5 Tf 62 76 Td (DOKUMEN DIGITAL TERVERIFIKASI SISTEM - DANAORMAWA UNUSIDA) Tj ET';
        $commands[] = '0.278 0.333 0.412 rg';
        $commands[] = 'BT /F1 8.5 Tf 62 61 Td ('.$escape($footerNote).') Tj ET';

        $stream = implode("\n", $commands);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            6 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
