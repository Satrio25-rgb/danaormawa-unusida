# DanaOrmawa UNUSIDA

**Sistem Informasi Pengelolaan dan Transparansi Keuangan Organisasi Mahasiswa**

Aplikasi berbasis web untuk mengelola anggaran, proposal kegiatan, pencairan dana, laporan pertanggungjawaban (LPJ), serta transparansi penggunaan dana organisasi mahasiswa (Ormawa) di Universitas Nahdlatul Ulama Sidoarjo (UNUSIDA).

Dibangun menggunakan Laravel dengan pendekatan MVC dan Service Layer, serta dilengkapi mekanisme evaluasi serapan anggaran otomatis.

![Laravel](https://img.shields.io/badge/Laravel-MVC%20%2B%20Service%20Layer-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-12%20Tabel-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-UI-06B6D4?logo=tailwindcss&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-Visualization-FF6384?logo=chartdotjs&logoColor=white)
![Testing](https://img.shields.io/badge/Black%20Box%20Testing-12%2F12%20Lulus-brightgreen)

---

## 1. Latar Belakang

Pengelolaan keuangan organisasi mahasiswa membutuhkan sistem yang transparan, terstruktur, dan dapat dipertanggungjawabkan.

Beberapa permasalahan yang menjadi dasar pengembangan aplikasi ini antara lain:

- Realisasi penggunaan anggaran sulit dipantau secara langsung.
- Proses verifikasi proposal dan pencairan dana masih berpotensi dilakukan secara manual.
- Rendahnya serapan anggaran sering diketahui ketika periode anggaran sudah berjalan cukup lama.
- Dokumentasi laporan pertanggungjawaban dan bukti transaksi sulit dikelola antarperiode.
- Informasi penggunaan dana belum sepenuhnya dapat diakses oleh mahasiswa secara terbuka.

DanaOrmawa UNUSIDA dikembangkan sebagai solusi digital untuk membantu pengelolaan keuangan organisasi mahasiswa sekaligus menyediakan portal transparansi bagi publik.

### Cakupan Sistem

- 32 organisasi mahasiswa (Ormawa).
- Total pagu anggaran tahunan Rp155.500.000.
- Empat peran pengguna internal.
- Portal transparansi publik tanpa login.
- Evaluasi serapan anggaran secara otomatis.

---

## 2. Fitur Utama

### 2.1 Portal Transparansi Publik

Menyediakan informasi penggunaan anggaran yang dapat diakses tanpa login.

Fitur meliputi:
- Grafik serapan anggaran.
- Filter berdasarkan kategori organisasi.
- Ringkasan laporan pertanggungjawaban yang telah divalidasi.
- Informasi realisasi dan sisa anggaran.

### 2.2 Manajemen Pengguna dan Hak Akses

Sistem menggunakan autentikasi berbasis email institusi dengan domain `@unusida.ac.id`.

Terdapat empat peran internal:

| Peran | Hak Akses |
|---|---|
| Ormawa | Mengajukan proposal, melihat anggaran sendiri, dan mengunggah LPJ |
| DPM | Mengawasi serapan, menyusun dan mengeksekusi realokasi, serta mengajukan proposal dan LPJ untuk unitnya sendiri |
| Biro Kemahasiswaan | Memverifikasi proposal, LPJ, dan draf realokasi |
| Biro Keuangan | Mencatat pencairan, memverifikasi LPJ, mengelola periode anggaran, Ormawa, dan akun pengguna |

Registrasi mandiri dinonaktifkan.

Akun dikelola oleh Biro Keuangan:

- Akun dapat dinonaktifkan dan diaktifkan kembali. Akun nonaktif tidak bisa masuk, sesi yang sedang berjalan diputus, dan tidak lagi menerima notifikasi. Riwayat datanya tetap tersimpan.
- Setelah password di-reset atau diganti oleh admin, pengguna wajib membuat password baru sebelum dapat membuka halaman lain.
- Admin tidak dapat menonaktifkan atau me-reset password akunnya sendiri.

Percobaan login dibatasi: secara bawaan 5 kali gagal per email dan alamat IP, atau 20 kali gagal per alamat IP, lalu terkunci sampai jendela 5 menit berakhir.

### 2.3 Manajemen Proposal dan Pencairan Dana

Sistem mendukung proses:
- Pengajuan proposal kegiatan.
- Pemeriksaan dan persetujuan proposal.
- Pencatatan pencairan dana oleh Biro Keuangan atas proposal yang disetujui (tanpa pengajuan terpisah).
- Pembatalan pencairan yang salah input, selama LPJ belum diunggah. Saldo dikembalikan, proposal kembali menunggu pencairan, dan catatan lama disimpan di riwayat pembatalan.
- Jejak persetujuan proposal dan LPJ: keputusan, nama dan peran pemroses, waktu, serta catatan.
- Pemantauan status pencairan.

Daftar Proposal dan LPJ menampilkan periode berjalan secara bawaan. Periode lain atau semua periode dapat dipilih, setiap baris diberi label periode, dan muncul pengingat bila periode lain masih memiliki kegiatan yang belum selesai.

### 2.4 Laporan Pertanggungjawaban (LPJ)

Setiap kegiatan dapat memiliki laporan pertanggungjawaban dengan beberapa bukti nota.

Satu LPJ dapat memuat banyak nota (foto atau PDF) sehingga dokumentasi transaksi lebih terstruktur dan mudah diperiksa.

Setiap nota wajib diisi nominalnya, dan total realisasi dihitung otomatis dari jumlah nota. Bila jumlahnya melebihi dana cair, realisasi dicatat sebesar dana cair dan kelebihannya ditanggung Ormawa.

LPJ yang sedang menunggu verifikasi atau sudah valid tidak dapat diubah. Berkas baru hanya bisa dikirim bila LPJ dikembalikan untuk revisi.

LPJ memiliki tenggat 14 hari setelah tanggal kegiatan atau tanggal dana cair (dipilih yang paling akhir). Ormawa diingatkan 3 hari sebelumnya dan diberi tahu sekali bila terlambat. Halaman LPJ menampilkan tenggat, jumlah yang terlambat, dan saringannya. Angka hari dapat diubah lewat `LPJ_TENGGAT_HARI` dan `LPJ_PENGINGAT_HARI` di `.env`.

### Kelola Ormawa dan Pagu Periode

Biro Keuangan dapat menambah, mengubah, menonaktifkan, dan mengaktifkan kembali Ormawa. Ormawa nonaktif tidak mendapat pagu baru dan tidak bisa menjadi tujuan realokasi.

Pagu awal dibuat sekaligus untuk seluruh Ormawa aktif sesuai kategorinya. Bila dijalankan lagi pada periode yang masih berjalan, hanya Ormawa yang belum punya pagu yang dibuatkan (pagu susulan).

### Ekspor Rekap Serapan

Halaman Data Anggaran menyediakan **Unduh Excel** (`.xlsx`) dan **Cetak / PDF** (pilih "Save as PDF" di dialog cetak browser) untuk periode yang sedang dipilih. Akun Ormawa hanya mendapat rekap organisasinya sendiri.

### 2.5 Evaluasi Serapan Anggaran Otomatis

Evaluasi dilakukan berdasarkan persentase penyerapan anggaran.

Rumus perhitungan:

`Serapan = (Total Dana Dicairkan / Pagu Awal) x 100%`

Dana yang masih diajukan belum dihitung, dan dana yang dipindahkan lewat realokasi tidak dianggap sebagai serapan.

Mekanisme evaluasi:

- Bulan ke-5: sistem memberikan peringatan dini kepada Ormawa dengan serapan di bawah 50%.
- Bulan ke-6: anggaran dengan serapan di bawah 50% otomatis dibekukan.
- Dana yang dibekukan dapat diproses untuk realokasi sesuai mekanisme persetujuan.

Evaluasi dijalankan melalui perintah Artisan:

```bash
php artisan anggaran:evaluasi
```

### 2.6 Realokasi Dana Beku

Sistem menyediakan mekanisme realokasi dana dari anggaran yang dibekukan.

Alur realokasi:

1. DPM menyusun draf realokasi.
2. Biro Kemahasiswaan melakukan persetujuan.
3. DPM mengeksekusi realokasi.
4. Sistem memperbarui alokasi anggaran.

DPM dan BEM Universitas tidak diperbolehkan menjadi penerima realokasi untuk menghindari benturan kepentingan.

### 2.7 Notifikasi Sistem

Notifikasi diberikan untuk beberapa kondisi:

- Perubahan status proposal.
- Status laporan pertanggungjawaban.
- Peringatan dini serapan anggaran.
- Pembekuan anggaran.

### 2.8 Pengarsipan Dokumen

Dokumen disimpan berdasarkan periode anggaran dan organisasi mahasiswa.

Periode yang telah ditutup bersifat read-only untuk menjaga konsistensi arsip. Saat periode ditutup, proposal yang belum cair dibatalkan dan realokasi yang belum dieksekusi ditolak. LPJ untuk dana yang sudah cair tetap bisa diselesaikan.

Nama periode baru harus berupa dua tahun berurutan (misalnya 2027/2028) dan tanggalnya tidak boleh menimpa periode yang masih berjalan. Tanggal pencairan tidak boleh di masa depan atau sebelum proposal disetujui. LPJ baru dapat dikirim mulai tanggal kegiatan.

Tanggal kegiatan proposal harus berada dalam masa anggaran. Bila realisasi LPJ lebih kecil dari dana cair, Biro Keuangan mencatat penerimaan setoran sisa dana; catatan ini tidak mengubah saldo maupun serapan.

---

## 3. Arsitektur Sistem

Aplikasi menggunakan arsitektur monolitik Laravel dengan pola MVC (Model-View-Controller) dan Service Layer.

Logika bisnis dipisahkan ke dalam beberapa service:

- `AnggaranService`
- `ProposalService`
- `PencairanService`
- `RealokasiService`
- `LpjService`
- `NotifikasiService`
- `RekapAnggaranService`
- `LoginThrottleService`

Pemisahan ini memungkinkan proses yang dijalankan melalui scheduler maupun aksi pengguna menggunakan jalur logika bisnis yang sama.

### Gambar 1. Arsitektur Sistem

![Arsitektur Sistem DanaOrmawa](docs/images/fig1-arsitektur-sistem.png)

---

## 4. Evaluasi Anggaran dan Realokasi

Evaluasi serapan anggaran dilakukan berdasarkan waktu berjalan dalam periode anggaran.

### Gambar 2. Evaluasi Serapan dan Realokasi

![Evaluasi Serapan dan Realokasi](docs/images/fig2-evaluasi-realokasi.png)

Mekanisme utama:

- Peringatan dini pada bulan ke-5 untuk serapan di bawah 50%.
- Pembekuan anggaran dengan serapan di bawah 50% pada bulan ke-6.
- Realokasi dana beku melalui proses persetujuan.
- Pencegahan penerima realokasi yang memiliki potensi benturan kepentingan.

Proses pencairan dan realokasi menggunakan:

- `DB::transaction()`
- `lockForUpdate()`

Penggunaan transaksi database dan penguncian baris bertujuan menjaga konsistensi saldo serta mencegah perhitungan ganda ketika terjadi transaksi bersamaan.

---

## 5. Aktor dan Alur Kerja Sistem

Sistem memiliki empat aktor internal dan satu jenis akses publik.

Pengunjung tanpa login dapat mengakses portal transparansi, sedangkan pengguna internal harus masuk menggunakan akun institusi.

Selama dana belum cair, pengaju dapat membatalkan proposalnya dengan menyertakan alasan. Saldo yang tertahan oleh proposal tersebut dapat diajukan kembali.

Proposal, LPJ, dan draf realokasi yang dikembalikan untuk revisi harus dikirim ulang sebelum dapat disetujui atau disahkan.

### Gambar 3. Use Case Diagram

![Use Case Diagram DanaOrmawa](docs/images/fig3-use-case.png)

---

## 6. Basis Data

Sistem memiliki 12 tabel utama (belum termasuk tabel bawaan Laravel). Data dapat disimpan di SQLite (lokal) atau MySQL (produksi).

Selain data transaksi, tabel `jejak_persetujuan` mencatat riwayat keputusan verifikasi proposal dan LPJ, sedangkan `pembatalan_pencairan` mencatat pencairan yang dibatalkan.

Tabel `bukti_nota` dipisahkan dari tabel `lpj` untuk mendukung relasi satu laporan pertanggungjawaban dengan banyak bukti nota.

Pemisahan ini membantu pengelolaan dokumentasi transaksi dan audit antarperiode.

### Gambar 4. Entity Relationship Diagram

![Entity Relationship Diagram DanaOrmawa](docs/images/fig4-erd.png)

---

## 7. Activity Diagram

Activity diagram menggambarkan proses bisnis utama aplikasi, mulai dari pengajuan proposal, proses pencairan, penyampaian LPJ, hingga realokasi anggaran.

### Gambar 5. Activity Diagram

![Activity Diagram DanaOrmawa](docs/images/fig5-activity-diagram.png)

---

## 8. Antarmuka Aplikasi

Bagian ini menampilkan beberapa antarmuka utama aplikasi DanaOrmawa UNUSIDA.

### Gambar 6. Portal Transparansi Publik

Menampilkan informasi penggunaan anggaran yang dapat diakses oleh publik.

![Portal Transparansi Publik](docs/images/fig6-portal-transparansi-publik.png)

### Gambar 7. Dashboard Ormawa

Menampilkan informasi anggaran dan aktivitas organisasi mahasiswa.

![Dashboard Ormawa](docs/images/fig7-dashboard-ormawa.png)

### Gambar 8. Verifikasi dan Pencairan

Menampilkan halaman verifikasi dan pencairan. Proposal diverifikasi oleh Biro Kemahasiswaan, sedangkan pencairan dicatat oleh Biro Keuangan.

![Verifikasi dan Pencairan](docs/images/fig8-verifikasi-pencairan.png)

### Gambar 9. Realokasi Dana Beku

Menampilkan antarmuka pengelolaan realokasi dana oleh DPM.

![Realokasi Dana Beku](docs/images/fig9-realokasi-dana-beku.png)

---

## 9. Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP 8.3+ | Bahasa pemrograman backend |
| Laravel | Framework aplikasi |
| SQLite / MySQL | Basis data (SQLite untuk lokal, MySQL untuk produksi) |
| Blade | Template engine |
| Tailwind CSS | Styling antarmuka |
| Chart.js | Visualisasi data |
| Vite | Asset bundling |
| PHPUnit | Pengujian aplikasi |

---

## 10. Instalasi dan Konfigurasi

### Versi Portable (Windows 64-bit, paling mudah)

Tidak perlu XAMPP, Laragon, PHP, Composer, atau Node.js.

1. Unduh [DanaOrmawa-windows-portable.zip](https://github.com/Satrio25-rgb/danaormawa-unusida/releases/latest/download/DanaOrmawa-windows-portable.zip).
2. Ekstrak seluruh isi ZIP.
3. Klik dua kali `mulai.bat`, lalu browser membuka `http://127.0.0.1:8000`.

Jika muncul peringatan SmartScreen, pilih **More info** lalu **Run anyway**. Versi ini berisi data demo dan hanya untuk dicoba di komputer sendiri.

Bagian di bawah ini untuk pengembang yang menjalankan dari source code.

### Persyaratan Sistem

Pastikan perangkat telah memiliki:

- PHP 8.3 atau lebih baru.
- Composer.
- MySQL (hanya untuk produksi, tidak perlu untuk lokal).
- Node.js dan npm.
- Git.
- Ekstensi PHP GD (diperlukan untuk menjalankan tes).

Pada lingkungan Windows, Laragon dapat digunakan untuk mempermudah konfigurasi server lokal.

### Cara Cepat dari Source Code (Windows)

Setelah clone, klik dua kali `jalankan.bat`, atau jalankan dari Terminal Laragon:

```bat
jalankan.bat
```

Skrip ini memasang dependency, membuat `.env`, membuat database SQLite beserta data demo, lalu menjalankan server. Langkah manualnya ada di bawah.

### 10.1 Clone Repository

```bash
git clone https://github.com/Satrio25-rgb/danaormawa-unusida.git

cd danaormawa-unusida
```

### 10.2 Instalasi Dependency

```bash
composer install

npm install
```

### 10.3 Konfigurasi Environment

Salin file konfigurasi:

```bash
cp .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

### 10.4 Konfigurasi Database

Untuk lokal, gunakan SQLite (sudah menjadi bawaan `.env.example`). Seluruh data tersimpan di satu file, `database/database.sqlite`. Buat file kosongnya:

```bash
php -r "touch('database/database.sqlite');"
```

Untuk memakai MySQL (disarankan di produksi), buat database `keuangan_ormawa` lalu ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=keuangan_ormawa
DB_USERNAME=root
DB_PASSWORD=
```

Catatan: penguncian baris (`lockForUpdate()`) hanya berlaku di MySQL; SQLite mengabaikannya.

### 10.5 Migrasi dan Menjalankan Aplikasi

```bash
php artisan migrate --seed

php artisan storage:link

npm run build

php artisan serve
```

Untuk pengembangan frontend, gunakan:

```bash
npm run dev
```

Aplikasi dapat diakses melalui:

`http://127.0.0.1:8000`

### 10.6 Deploy ke Production

Pasang dependency dan bangun aset:

```bash
composer install --no-dev --optimize-autoloader

npm ci --ignore-scripts

npm run build

cp .env.production.example .env
```

Isi semua nilai bertanda `GANTI_...` di `.env`, lalu buat application key:

```bash
php artisan key:generate
```

Seeder demo ditolak di production, jadi **jangan** pakai `migrate --seed`. Isi hanya data kategori, lalu buat akun Biro Keuangan pertama:

```bash
php artisan migrate --force

php artisan db:seed --class=KategoriAnggaranSeeder --force

php artisan tinker
```

Di dalam Tinker (ganti password dengan password kuat):

```php
App\Models\User::create(['nama' => 'Biro Keuangan UNUSIDA', 'email' => 'birokeuangan@unusida.ac.id', 'username' => 'birokeuangan', 'password' => Illuminate\Support\Facades\Hash::make('GANTI_PASSWORD_KUAT'), 'role' => 'keuangan']);
```

Ormawa dan akun lain ditambahkan lewat aplikasi setelah login. Jika database sudah telanjur diisi data demo, ganti semua password bawaan atau mulai dari database kosong.

Terakhir, simpan cache konfigurasi:

```bash
php artisan optimize
```

---

### Batas Unggah PHP

Aplikasi menerima proposal dan bukti nota hingga 5 MB serta LPJ hingga 10 MB, sedangkan batas bawaan PHP hanya 2 MB per berkas. Atur pada `php.ini` server:

```ini
upload_max_filesize = 12M
post_max_size = 64M
```

---

## 11. Scheduler Evaluasi Anggaran

Aplikasi memakai zona waktu `Asia/Jakarta` (WIB), termasuk untuk jadwal evaluasi harian pukul 00.05.

Evaluasi anggaran dapat dijalankan secara manual:

```bash
php artisan anggaran:evaluasi
```

Untuk menjalankan scheduler secara otomatis pada server, tambahkan konfigurasi cron:

```cron
* * * * * cd /path/ke/danaormawa-unusida && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler bertugas menjalankan evaluasi sesuai jadwal yang telah ditentukan dalam aplikasi.

Pengingat tenggat LPJ berjalan harian pukul 00.10, dan dapat dijalankan manual:

```bash
php artisan lpj:ingatkan
```

---

## 12. Pengujian Sistem

Pengujian dilakukan menggunakan PHPUnit dan pendekatan Black Box Testing.

Jalankan pengujian dengan perintah:

```bash
php artisan test
```

Terdapat 12 skenario pengujian Black Box (BB01–BB12) yang dilaporkan berhasil. Selain itu, ada 203 tes otomatis PHPUnit yang seluruhnya lulus pada 3 Januari 2027 dengan SQLite.

Skenario Black Box mencakup:

- Autentikasi menggunakan domain email kampus.
- Validasi pengajuan proposal.
- Proposal melebihi saldo.
- Proses persetujuan dan pencairan.
- Unggah laporan pertanggungjawaban.
- Akses portal transparansi publik.
- Aturan penerima realokasi.
- Isolasi akses antarperan.

Tes otomatis juga mencakup:

- Peringatan serapan bulan ke-5 dan pembekuan bulan ke-6.
- Penolakan perubahan data pada periode yang sudah ditutup.
- Penolakan unduhan berkas privat milik Ormawa lain.
- Filter periode pada daftar Proposal dan LPJ.
- Penonaktifan akun dan kewajiban ganti password setelah reset.
- Tenggat LPJ, pengingat, dan saringan yang terlambat.
- Total realisasi dari jumlah nota.

### Pengujian yang Belum Dilakukan

- Pembatasan akses antarperan secara menyeluruh.
- Pengujian row-level locking pada MySQL dengan permintaan bersamaan.
- Pengujian kinerja di bawah beban produksi.
- Evaluasi kegunaan antarmuka oleh pengguna non-IT.

Klaim untuk bagian yang belum diuji masih didasarkan pada desain dan implementasi, bukan bukti hasil pengujian.

---

## 13. Keterbatasan Sistem

Beberapa keterbatasan yang masih perlu diperhatikan:

1. Akun dibuat berdasarkan unit atau biro, sehingga aktivitas belum dapat ditelusuri secara spesifik ke individu pengurus.
2. Audit log menyeluruh belum tersedia. Riwayat persetujuan, pembatalan pencairan, dan sebagian aktivitas admin sudah dicatat, tetapi perlu dilengkapi sebelum dipakai di produksi.
3. DPM memiliki kewenangan menyusun sekaligus mengeksekusi realokasi. Pemisahan kedua kewenangan dapat dipertimbangkan.
4. Ambang batas serapan 50%, bulan evaluasi, dan nilai pagu mengikuti ketentuan UNUSIDA.
5. Sistem baru diuji pada satu institusi dan belum diuji dalam skala produksi.

---

## 14. Pengembangan Selanjutnya

Rencana pengembangan berikutnya meliputi:

- Melengkapi audit log untuk pelacakan seluruh aktivitas pengguna.
- Pengujian lanjutan BB13–BB19.
- User Acceptance Testing (UAT) bersama pihak kampus.
- Integrasi Single Sign-On (SSO) dengan sistem akademik.
- Pengujian performa dan keamanan aplikasi secara lebih menyeluruh.

---

## 15. Tim Pengembang

**Program Studi Informatika**  
Fakultas Ilmu Komputer  
Universitas Nahdlatul Ulama Sidoarjo (UNUSIDA)

Anggota tim:

1. M. Satrio Rohmatullah
2. M. Ganis Saputra
3. Ahmad Sabiq Maftukhillah
4. Dhini Rizqa Hafizhah
5. Habib Ali D.

---

## 16. Sitasi

Rohmatullah, M.S., Saputra, M.G., Maftukhillah, A.S., Hafizhah, D.R. and Habib Ali D. (2025). 'Design and Implementation of a Transparent Financial Management System for Student Organizations'. *Journal of Informatics, Game Engineering, and Networking (JIGEN)*, 1(1).

---

<div align="center">

**DanaOrmawa UNUSIDA**

*Transparansi, Akuntabilitas, dan Digitalisasi Keuangan Organisasi Mahasiswa.*

Developed by Informatics Study Program  
Universitas Nahdlatul Ulama Sidoarjo

</div>
