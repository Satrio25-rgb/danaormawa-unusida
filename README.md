<div align="center">

# DanaOrmawa UNUSIDA

**Sistem Informasi Pengelolaan dan Transparansi Keuangan Organisasi Mahasiswa**
berbasis Laravel dengan evaluasi serapan anggaran otomatis.

![Laravel](https://img.shields.io/badge/Laravel-MVC%20%2B%20Service%20Layer-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-10%20tabel-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-UI-06B6D4?logo=tailwindcss&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-Donut%20Chart-FF6384?logo=chartdotjs&logoColor=white)
![Black Box Test](https://img.shields.io/badge/Black%20Box%20Test-12%2F12%20lulus-brightgreen)

</div>

---

Aplikasi web untuk mengelola keuangan organisasi mahasiswa (Ormawa) di Universitas Nahdlatul Ulama Sidoarjo dan menampilkan serapan anggarannya ke publik. Dibangun dengan Laravel.

Aplikasi ini mencakup 32 Ormawa dengan total pagu tahunan Rp155.500.000. Kami membuatnya karena pengelolaan dana Ormawa sering bermasalah: realisasi sulit dilihat, verifikasi masih manual, serapan baru ketahuan rendah setelah terlambat, dan arsip antarperiode mudah hilang.

## Fitur

- Portal transparansi publik (tanpa login): grafik serapan, filter kategori, dan ringkasan LPJ yang sudah divalidasi.
- Login hanya untuk email `@unusida.ac.id`. Registrasi mandiri dimatikan.
- Empat peran internal (Ormawa, DPM, Biro Kemahasiswaan, Biro Keuangan) dengan hak akses berbeda, ditambah akses publik.
- Alur proposal, pencairan, dan LPJ. Satu LPJ bisa memuat banyak foto nota.
- Evaluasi serapan otomatis lewat scheduler harian (`php artisan anggaran:evaluasi`).
- Realokasi dana dari anggaran yang dibekukan: DPM menyusun draf, Biro Kemahasiswaan menyetujui, lalu DPM mengeksekusi.
- Notifikasi untuk status proposal, LPJ, peringatan dini, dan pembekuan.
- Berkas disimpan terpisah per periode dan per Ormawa. Periode yang sudah ditutup bersifat read-only.

## Arsitektur

Aplikasi berbentuk monolit Laravel dengan pola MVC dan Service Layer. Logika keuangan ada di service (`AnggaranService`, `ProposalService`, `PencairanService`, `RealokasiService`, `LpjService`, `NotifikasiService`), sehingga scheduler dan aksi pengguna memakai jalur yang sama ke data.

![Arsitektur sistem DanaOrmawa](docs/images/diagram-arsitektur-danaormawa.png)

## Alur sistem dan hak akses

Pengunjung tanpa login langsung ke portal publik. Pengguna internal masuk dengan email kampus, lalu diarahkan sesuai perannya.

![Alur akses dan peran pengguna](docs/images/System%20Flowchart.png)

## Evaluasi anggaran dan realokasi

Serapan dihitung dengan rumus `(pagu - saldo tersedia) / pagu x 100%`, dihitung sejak tanggal mulai periode anggaran.

- Bulan ke-5: Ormawa mendapat peringatan dini.
- Bulan ke-6: anggaran dengan serapan di bawah 50% otomatis dibekukan.
- Dana beku bisa direalokasi, tetapi DPM dan BEM Universitas tidak boleh menjadi penerima, untuk menghindari benturan kepentingan.
- Pencairan dan realokasi berjalan dalam `DB::transaction()` dengan `lockForUpdate()` supaya saldo tidak ganda atau salah hitung.

![Alur evaluasi serapan dan realokasi dana beku](docs/images/Process%20Flowchart.png)

## Basis data

MySQL, dengan tabel `bukti_nota` dipisah dari `lpj` (satu LPJ, banyak nota) agar mudah diaudit lintas periode.

![ERD DanaOrmawa](docs/images/erd-danaormawa.png)

## Teknologi

PHP 8.2+, Laravel (MVC dengan Service Layer), MySQL, Blade, Tailwind CSS, Chart.js, Vite. Pengujian memakai PHPUnit.

## Instalasi

Kebutuhan: PHP 8.2+, Composer, MySQL, Node.js dan npm. Di Windows kami memakai Laragon.

```bash
git clone https://github.com/Satrio25-rgb/danaormawa-unusida.git
cd danaormawa-unusida

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=danaormawa
DB_USERNAME=root
DB_PASSWORD=
```

Lalu jalankan:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build        # atau: npm run dev
php artisan serve
```

### Scheduler

Untuk mencoba evaluasi serapan secara manual:

```bash
php artisan anggaran:evaluasi
```

Di server, daftarkan cron berikut agar evaluasi jalan setiap hari:

```cron
* * * * * cd /path/ke/danaormawa-unusida && php artisan schedule:run >> /dev/null 2>&1
```

## Pengujian

```bash
php artisan test
```

Tes ada di `tests/Feature/KeuanganOrmawaFlowTest.php` dan mencakup login domain kampus, validasi proposal, siklus persetujuan sampai LPJ, perintah `anggaran:evaluasi` (bulan ke-5 dan ke-6), penguncian periode yang sudah selesai, aturan penerima realokasi, serta isolasi akses antarperan.

Yang belum diuji:

- permintaan bersamaan untuk menguji row-level locking (sebaiknya diuji di MySQL, bukan SQLite in-memory)
- kinerja di bawah beban produksi
- kegunaan antarmuka bagi pengguna non-IT

## Keterbatasan

- Akun dibuat per unit atau biro, jadi aksi belum bisa dilacak ke individu pengurus. Audit log perlu ada sebelum dipakai di produksi.
- DPM menyusun sekaligus mengeksekusi realokasi sambil memegang pagu sendiri. Pemisahan kedua peran ini bisa dipertimbangkan.
- Ambang 50%, bulan evaluasi, dan nilai pagu mengikuti aturan UNUSIDA. Dasar regulasinya perlu didokumentasikan bila dipakai di institusi lain.
- Baru dicoba di satu institusi.

Rencana berikutnya: audit log, UAT dengan pihak kampus, ekspor PDF rekap serapan, dan SSO dengan sistem akademik.

## Tim

Program Studi Informatika, Fakultas Ilmu Komputer, Universitas Nahdlatul Ulama Sidoarjo.

M. Satrio Rohmatullah, M. Ganis Saputra, Ahmad Sabiq Maftukhillah, Dhini Rizqa Hafizhah, dan Habib Ali D.

## Sitasi

Rohmatullah, M.S., Saputra, M.G., Maftukhillah, A.S., Hafizhah, D.R. and Habib Ali D. (2025) 'Design and Implementation of a Transparent Financial Management System for Student Organizations', *Journal of Informatics, Game Engineering, and Networking (JIGEN)*, 1(1).

- Portal transparansi publik (tanpa login): grafik serapan, filter kategori, dan ringkasan LPJ yang sudah divalidasi.
- Login hanya untuk email `@unusida.ac.id`. Registrasi mandiri dimatikan.
- Empat peran internal (Ormawa, DPM, Biro Kemahasiswaan, Biro Keuangan) dengan hak akses berbeda, ditambah akses publik.
- Alur proposal, pencairan, dan LPJ. Satu LPJ bisa memuat banyak foto nota.
- Evaluasi serapan otomatis lewat scheduler harian (`php artisan anggaran:evaluasi`).
- Realokasi dana dari anggaran yang dibekukan: DPM menyusun draf, Biro Kemahasiswaan menyetujui, lalu DPM mengeksekusi.
- Notifikasi untuk status proposal, LPJ, peringatan dini, dan pembekuan.
- Berkas disimpan terpisah per periode dan per Ormawa. Periode yang sudah ditutup bersifat read-only.

## Arsitektur

Aplikasi berbentuk monolit Laravel dengan pola MVC dan Service Layer. Logika keuangan ada di service (`AnggaranService`, `ProposalService`, `PencairanService`, `RealokasiService`, serta layanan LPJ dan notifikasi), sehingga scheduler dan aksi pengguna memakai jalur yang sama ke data.

![Arsitektur sistem DanaOrmawa](docs/images/fig1-arsitektur-sistem.png)
*Gambar 1. Arsitektur sistem dengan pola MVC dan Service Layer*

## Evaluasi anggaran dan realokasi

Serapan dihitung dengan rumus `(pagu - saldo tersedia) / pagu x 100%`, dihitung sejak tanggal mulai periode anggaran.

- Bulan ke-5: Ormawa mendapat peringatan dini.
- Bulan ke-6: anggaran dengan serapan di bawah 50% otomatis dibekukan.
- Dana beku bisa direalokasi, tetapi DPM dan BEM Universitas tidak boleh menjadi penerima, untuk menghindari benturan kepentingan.
- Pencairan dan realokasi berjalan dalam `DB::transaction()` dengan `lockForUpdate()` supaya saldo tidak ganda atau salah hitung.

![Flowchart evaluasi serapan dan realokasi dana beku](docs/images/fig2-evaluasi-realokasi.png)
*Gambar 2. Evaluasi serapan otomatis dan logika realokasi dana beku*

## Aktor dan alur kerja

![Use case diagram DanaOrmawa](docs/images/fig3-use-case.png)
*Gambar 3. Use case diagram*

## Basis data

MySQL dengan 10 tabel inti. Tabel `bukti_nota` dipisah dari `lpj` (satu LPJ, banyak nota) agar mudah diaudit lintas periode. File sumber ERD tersedia dalam format [Mermaid](erd-danaormawa.mmd) dan [DBML](erd-danaormawa.dbml).

![ERD DanaOrmawa](docs/images/fig4-erd.png)
*Gambar 4. Entity Relationship Diagram (kolom created_at dan updated_at tidak ditampilkan)*

![Activity diagram alur proposal, pencairan, LPJ, dan realokasi](docs/images/fig5-activity-diagram.png)
*Gambar 5. Activity diagram alur proposal, pencairan, LPJ, dan realokasi anggaran*

## Antarmuka

Pada setiap gambar di bawah, (a) adalah wireframe dan (b) adalah halaman yang sudah diimplementasikan.

![Portal Transparansi Publik](docs/images/fig6-portal-transparansi-publik.png)
*Gambar 6. Portal Transparansi Publik*

![Dashboard Ormawa](docs/images/fig7-dashboard-ormawa.png)
*Gambar 7. Dashboard Ormawa*

![Verifikasi dan Pencairan](docs/images/fig8-verifikasi-pencairan.png)
*Gambar 8. Verifikasi dan Pencairan (Biro Kemahasiswaan)*

![Realokasi Dana Beku](docs/images/fig9-realokasi-dana-beku.png)
*Gambar 9. Realokasi Dana Beku (DPM)*

## Teknologi

PHP 8.2+, Laravel (MVC dengan Service Layer), MySQL, Blade, Tailwind CSS, Chart.js, Vite. Pengujian memakai PHPUnit.

## Instalasi

Kebutuhan: PHP 8.2+, Composer, MySQL, Node.js dan npm. Di Windows kami memakai Laragon.

```bash
git clone https://github.com/Satrio25-rgb/danaormawa-unusida.git
cd danaormawa-unusida

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=danaormawa
DB_USERNAME=root
DB_PASSWORD=
```

Lalu jalankan:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build        # atau: npm run dev
php artisan serve
```

### Scheduler

Untuk mencoba evaluasi serapan secara manual:

```bash
php artisan anggaran:evaluasi
```

Di server, daftarkan cron berikut agar evaluasi jalan setiap hari:

```cron
* * * * * cd /path/ke/danaormawa-unusida && php artisan schedule:run >> /dev/null 2>&1
```

## Pengujian

```bash
php artisan test
```

Ada 12 skenario black box (BB01 sampai BB12) yang semuanya lulus. Skenario ini mencakup login domain kampus, proposal melebihi saldo, persetujuan dan pencairan, unggah LPJ, portal publik, serta aturan penerima realokasi.

Yang belum diuji:

- perintah `anggaran:evaluasi` (peringatan bulan ke-5 dan pembekuan bulan ke-6)
- penguncian read-only pada periode yang sudah ditutup
- otorisasi unduh berkas privat antar-Ormawa
- pembatasan akses antarperan di luar BB10
- permintaan bersamaan untuk menguji row-level locking (sebaiknya diuji di MySQL, bukan SQLite in-memory)

Klaim untuk bagian-bagian itu saat ini bertumpu pada desain dan implementasi, belum pada bukti pengujian.

## Keterbatasan

- Akun dibuat per unit atau biro, jadi aksi belum bisa dilacak ke individu pengurus. Audit log perlu ada sebelum dipakai di produksi.
- DPM menyusun sekaligus mengeksekusi realokasi sambil memegang pagu sendiri. Pemisahan kedua peran ini bisa dipertimbangkan.
- Ambang 50%, bulan evaluasi, dan nilai pagu mengikuti aturan UNUSIDA. Dasar regulasinya perlu didokumentasikan bila dipakai di institusi lain.
- Baru dicoba di satu institusi dan belum diuji di bawah beban produksi. Kegunaan antarmuka bagi pengguna non-IT juga belum dievaluasi.

Rencana berikutnya: tes untuk poin yang belum tercakup di atas (BB13 sampai BB19), audit log, UAT dengan pihak kampus, ekspor PDF rekap serapan, dan SSO dengan sistem akademik.

## Dokumentasi tambahan

- [Diagram arsitektur (SVG)](diagram-arsitektur-danaormawa.svg)
- [Product Requirements Document](prd_sistem_informasi_keuangan_ormawa.txt)

## Tim

Program Studi Informatika, Fakultas Ilmu Komputer, Universitas Nahdlatul Ulama Sidoarjo.

M. Satrio Rohmatullah, M. Ganis Saputra, Ahmad Sabiq Maftukhillah, Dhini Rizqa Hafizhah, dan Habib Ali D.

## Sitasi

Rohmatullah, M.S., Saputra, M.G., Maftukhillah, A.S., Hafizhah, D.R. and Habib Ali D. (2025) 'Design and Implementation of a Transparent Financial Management System for Student Organizations', *Journal of Informatics, Game Engineering, and Networking (JIGEN)*, 1(1).

</div>
