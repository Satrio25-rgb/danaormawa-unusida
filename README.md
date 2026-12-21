<div align="center">

# 💸 DanaOrmawa UNUSIDA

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

## 📖 Tentang Proyek

**DanaOrmawa UNUSIDA** adalah aplikasi web untuk mengelola keuangan dan menampilkan transparansi anggaran **32 organisasi mahasiswa (Ormawa)** di Universitas Nahdlatul Ulama Sidoarjo dengan total pagu tahunan **Rp155.500.000**.

Sistem ini dibuat untuk menjawab masalah yang umum terjadi pada tata kelola keuangan Ormawa: realisasi anggaran yang kurang transparan, verifikasi manual, pemantauan serapan yang terlambat, dan arsip lintas periode yang tercecer.

### Empat mekanisme utama

| # | Mekanisme | Keterangan |
|---|-----------|------------|
| 1 | **Evaluasi serapan otomatis** | Peringatan dini pada **bulan ke-5**, anggaran dengan serapan **< 50%** otomatis **dibekukan** pada **bulan ke-6** |
| 2 | **Aturan benturan kepentingan** | DPM (pengawas) dan BEM U **tidak boleh menerima** dana realokasi dari anggaran beku |
| 3 | **Integritas saldo** | Pencairan dan realokasi berjalan dalam transaksi atomik `DB::transaction()` + `lockForUpdate()` |
| 4 | **Arsip terpisah per periode** | Berkas disimpan per periode akademik dan Ormawa di *private disk*; periode yang sudah ditutup dikunci *read-only* |

> **Rumus serapan anggaran:** `(pagu − saldo tersedia) ÷ pagu × 100%`. Bulan ke-5 dan ke-6 dihitung sejak tanggal mulai tiap periode anggaran.

---

## ✨ Fitur

- 🌐 **Portal Transparansi Publik** (tanpa login): donut chart serapan, filter kategori (Semua, BEM, DPM, HIMA, UKM), dan ringkasan LPJ yang sudah tervalidasi
- 🔐 **Autentikasi domain institusi** `@unusida.ac.id`, registrasi mandiri dinonaktifkan
- 👥 **RBAC** dengan 4 peran internal + 1 peran publik
- 📝 **Alur proposal → pencairan → LPJ** dengan banyak foto nota per LPJ
- ⏰ **Task Scheduler harian** `php artisan anggaran:evaluasi`
- 🔄 **Realokasi dana beku** dengan draf DPM, verifikasi Biro Kemahasiswaan, dan eksekusi atomik
- 🔔 **Notifikasi** status proposal, LPJ, peringatan dini, dan pembekuan
- 🗂️ **Penyimpanan berkas terisolasi** per periode dan per Ormawa, diakses lewat controller terotorisasi
- 🎨 **UI *Soft Minimalist Fintech*** dengan Bento Grid dan satu navigasi atas, dirancang untuk pengguna non-IT

---

## 🏗️ Arsitektur Sistem

Monolit terstruktur Laravel (**MVC + Service Layer**). Setiap request ke rute internal melewati autentikasi domain email dan middleware RBAC sebelum menyentuh database atau penyimpanan berkas. Rute portal publik dilayani tanpa login.

<p align="center">
  <img src="docs/images/fig1-arsitektur-sistem.png" alt="Arsitektur sistem DanaOrmawa" width="85%">
  <br><sub><b>Gambar 1. Arsitektur sistem dengan pola MVC dan Service Layer</b></sub>
</p>

**Service Layer** memisahkan logika keuangan dari controller: `AnggaranService`, `ProposalService`, `PencairanService`, `RealokasiService`, ditambah layanan LPJ dan notifikasi. Dengan begitu, scheduler dan aksi pengguna bekerja pada data yang sama melalui lapisan yang sama.

---

## ⚙️ Evaluasi Serapan Otomatis & Realokasi Dana Beku

Setiap hari Laravel Task Scheduler menjalankan `php artisan anggaran:evaluasi`. Anggaran yang dibekukan dapat direalokasi oleh DPM setelah disetujui Biro Kemahasiswaan.

<p align="center">
  <img src="docs/images/fig2-evaluasi-realokasi.png" alt="Flowchart evaluasi serapan dan realokasi dana beku" width="85%">
  <br><sub><b>Gambar 2. Evaluasi serapan anggaran otomatis dan logika realokasi dana beku</b></sub>
</p>

---

## 👥 Aktor & Hak Akses

### Use Case Diagram

<p align="center">
  <img src="docs/images/fig3-use-case.png" alt="Use case diagram DanaOrmawa" width="85%">
  <br><sub><b>Gambar 3. Use case diagram</b></sub>
</p>

### Matriks Hak Akses (RBAC)

| Fungsi | Ormawa | DPM | Biro Kemahasiswaan | Biro Keuangan | Publik |
|--------|:------:|:---:|:------------------:|:-------------:|:------:|
| Melihat portal transparansi publik | ✅ | ✅ | ✅ | ✅ | ✅ |
| Melihat dashboard sendiri & notifikasi | ✅ | ✅ | ✅ | ✅ | – |
| Mengajukan proposal (unit sendiri) | ✅ | ✅ | – | – | – |
| Mengunggah LPJ & nota (unit sendiri) | ✅ | ✅ | – | – | – |
| Verifikasi proposal & LPJ (setujui, revisi, tolak) | – | – | ✅ | – | – |
| Mengeksekusi pencairan dana | – | – | – | ✅ | – |
| Kelola akun & buka/tutup periode anggaran | – | – | – | ✅ | – |
| Menyusun draf realokasi dana beku | – | ✅ | – | – | – |
| Verifikasi & setujui draf realokasi | – | – | ✅ | – | – |
| Mengeksekusi realokasi yang disetujui | – | ✅ | – | – | – |
| Menerima dana realokasi | ✅ | – | – | – | – |

> DPM berperan ganda: sebagai organisasi dengan pagu sendiri dan sebagai pengawas realokasi. Penerima dana realokasi **tidak boleh** DPM maupun BEM U.

---

## 🔁 Alur Kerja End-to-End

Diagram berikut menunjukkan alur lengkap lintas lima pihak (Ormawa, Sistem, Biro Kemahasiswaan, Biro Keuangan, DPM) dalam tiga fase:

1. **Pengajuan, verifikasi, dan pencairan proposal**: sistem memvalidasi status anggaran dan kecukupan saldo, Biro Kemahasiswaan menyetujui/merevisi/menolak, lalu Biro Keuangan mencairkan dengan pemotongan saldo atomik.
2. **Pengumpulan dan verifikasi LPJ**: Ormawa mengunggah LPJ dengan banyak nota, Biro Kemahasiswaan memverifikasi, lalu ringkasan yang valid dipublikasikan ke *Public Disk*.
3. **Evaluasi serapan otomatis dan realokasi dana beku**: berjalan paralel lewat scheduler harian (lihat Gambar 2).

<p align="center">
  <img src="docs/images/fig5-activity-diagram.png" alt="Activity diagram alur proposal, pencairan, LPJ, dan realokasi" width="85%">
  <br><sub><b>Gambar 5. Activity diagram alur proposal, pencairan, LPJ, dan realokasi anggaran</b></sub>
</p>

---

## 🗄️ Desain Basis Data

MySQL dengan **10 tabel inti** yang dihubungkan foreign key. Tabel `bukti_nota` dipisahkan dari `lpj` (relasi one-to-many) agar satu laporan bisa memuat banyak nota untuk keperluan audit lintas periode.

<p align="center">
  <img src="docs/images/fig4-erd.png" alt="ERD DanaOrmawa" width="85%">
  <br><sub><b>Gambar 4. Entity Relationship Diagram (kolom created_at dan updated_at tidak ditampilkan)</b></sub>
</p>

> File sumber ERD juga tersedia di repositori: [`erd-danaormawa.mmd`](erd-danaormawa.mmd) dan [`erd-danaormawa.dbml`](erd-danaormawa.dbml).

---

## 💰 Struktur Pagu Anggaran (Periode 2026/2027)

| No | Kategori Organisasi Mahasiswa | Unit | Pagu per Unit (Rp) | Total Pagu Kategori (Rp) |
|----|-------------------------------|:----:|-------------------:|-------------------------:|
| 1 | BEM Universitas (BEM U) | 1 | 13.749.310 | 13.749.310 |
| 2 | Dewan Perwakilan Mahasiswa (DPM) | 1 | 9.614.565 | 9.614.565 |
| 3 | BEM Fakultas (FT, FIK, FE, FKIP, FAI) | 5 | 5.971.200 | 29.856.000 |
| 4 | Himpunan Mahasiswa Program Studi (HIMA) | 12 | 4.091.205 | 49.094.460 |
| 5 | Unit Kegiatan Mahasiswa (UKM) | 13 | 4.091.205 | 53.185.665 |
| | **Total** | **32** | – | **155.500.000** |

---

## 🖥️ Antarmuka Utama

Empat halaman utama memakai navigasi, tata letak kartu, dan label status yang sama. Di setiap gambar, **(a)** adalah wireframe dan **(b)** adalah halaman yang sudah diimplementasikan.

| Halaman | Pengguna | Isi utama |
|---------|----------|-----------|
| **Portal Transparansi Publik** | Publik (tanpa login) | 3 kartu ringkasan (total dana kampus, dana terpakai + donut serapan, sisa saldo + hitung mundur evaluasi 6 bulan), daftar Ormawa dengan pencarian dan filter kategori, status **Aman / Perlu Dipercepat / Dibekukan**, bar serapan, tombol detail kegiatan |
| **Dashboard Ormawa** | Pengurus Ormawa | Bento Grid: banner peringatan target serapan 50%, kartu pagu dan saldo, donut serapan, kartu evaluasi (sisa hari, pintasan ajukan proposal dan unggah LPJ), riwayat proposal/LPJ, notifikasi terbaru |
| **Verifikasi & Pencairan** | Biro Kemahasiswaan | Tab proposal masuk, menunggu pencairan, verifikasi LPJ, dan arsip (dengan penghitung). Panel detail berisi kode, status, pengaju, nominal, cek kecukupan saldo, serapan saat ini, PDF proposal, catatan, serta aksi **Tolak / Revisi / Setujui** |
| **Realokasi Dana Beku** | DPM | Kartu ringkasan (total dana beku, dalam proses, belum dialokasikan), pemberitahuan bahwa DPM dan BEM U tidak bisa jadi penerima, daftar anggaran beku, form realokasi, riwayat dengan filter status, tombol **Eksekusi** pada entri yang disetujui |

<p align="center">
  <img src="docs/images/fig6-portal-transparansi-publik.png" alt="Gambar 6. Portal Transparansi Publik" width="85%">
  <br><sub><b>Gambar 6. Portal Transparansi Publik: (a) wireframe dan (b) halaman terimplementasi</b></sub>
</p>

<p align="center">
  <img src="docs/images/fig7-dashboard-ormawa.png" alt="Gambar 7. Dashboard Ormawa" width="85%">
  <br><sub><b>Gambar 7. Dashboard Ormawa: (a) wireframe dan (b) halaman terimplementasi</b></sub>
</p>

<p align="center">
  <img src="docs/images/fig8-verifikasi-pencairan.png" alt="Gambar 8. Antarmuka Verifikasi dan Pencairan" width="85%">
  <br><sub><b>Gambar 8. Antarmuka Verifikasi dan Pencairan: (a) wireframe dan (b) halaman terimplementasi</b></sub>
</p>

<p align="center">
  <img src="docs/images/fig9-realokasi-dana-beku.png" alt="Gambar 9. Halaman Realokasi Dana Beku" width="85%">
  <br><sub><b>Gambar 9. Halaman Realokasi Dana Beku: (a) wireframe dan (b) halaman terimplementasi</b></sub>
</p>

---

## 🛠️ Teknologi

| Komponen | Teknologi |
|----------|-----------|
| Backend | PHP 8.2+, Laravel (MVC + Service Layer) |
| Database | MySQL |
| Frontend | Blade, Tailwind CSS, Chart.js, Vite |
| Lingkungan dev | Laragon |
| Pengujian | PHPUnit (Feature Test, pendekatan Black Box) |
| Metodologi | SDLC Iterative Prototyping |

---

## 🚀 Instalasi

### Prasyarat

- PHP 8.2+ dan Composer
- MySQL
- Node.js dan npm
- (Disarankan) [Laragon](https://laragon.org/) di Windows

### Langkah

```bash
# 1. Clone repositori
git clone https://github.com/Satrio25-rgb/danaormawa-unusida.git
cd danaormawa-unusida

# 2. Pasang dependensi
composer install
npm install

# 3. Siapkan environment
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

```bash
# 4. Migrasi database (jalankan seeder bila tersedia untuk data awal)
php artisan migrate --seed

# 5. Tautkan storage publik
php artisan storage:link

# 6. Build aset frontend
npm run build        # produksi
# npm run dev        # pengembangan

# 7. Jalankan aplikasi
php artisan serve
```

### Menjalankan Scheduler

Evaluasi serapan berjalan lewat Laravel Task Scheduler. Untuk mencobanya secara manual:

```bash
php artisan anggaran:evaluasi
```

Di server, daftarkan cron berikut agar evaluasi berjalan otomatis setiap hari:

```cron
* * * * * cd /path/ke/danaormawa-unusida && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🔐 Keamanan

Keamanan diterapkan dalam tiga lapis:

1. **Autentikasi domain institusi.** Login dibatasi pada email unit/biro berakhiran `@unusida.ac.id` yang diterbitkan terpusat. Registrasi mandiri dimatikan, dan reset password mendukung pergantian kepengurusan tahunan.
2. **RBAC dan isolasi berkas per periode.** Otorisasi lewat middleware Laravel. Berkas dipisah per periode akademik dan Ormawa:
   - Privat (PDF proposal, dokumen LPJ, nota): `storage/app/private/{periode}/{slug-ormawa}/`, hanya diakses lewat controller terotorisasi
   - Publik (ringkasan LPJ valid): `storage/app/public/{periode}/ringkasan-lpj/`
3. **Transaksi atomik, scheduler, dan kunci periode.** Pencairan dan realokasi memakai `DB::transaction()` + `lockForUpdate()` untuk mencegah *race condition*. Periode yang sudah selesai dikunci *read-only*.

---

## 🧪 Pengujian

Pengujian otomatis memakai PHPUnit Feature Test dengan pendekatan Black Box.

```bash
php artisan test
```

### Hasil Black Box (BB01–BB12, semuanya lulus ✅)

| Kode | Skenario | Hasil yang Diharapkan |
|------|----------|-----------------------|
| BB01 | Login dengan email kampus (`@unusida.ac.id`) | Autentikasi berhasil, diarahkan ke dashboard sesuai peran |
| BB02 | Login dengan email pribadi (`@gmail.com`) atau membuka registrasi mandiri | Ditolak dengan pesan validasi domain; rute registrasi nonaktif |
| BB03 | Ormawa mengajukan proposal melebihi saldo tersedia | Ditolak dengan pemberitahuan saldo tidak cukup |
| BB04 | Ormawa mengajukan proposal pada anggaran beku | Form dan endpoint menolak pengajuan |
| BB05 | Biro Kemahasiswaan menyetujui, merevisi (dengan catatan), atau menolak proposal | Status berubah dan Ormawa menerima notifikasi |
| BB06 | Biro Keuangan mencairkan proposal yang disetujui | Pencairan tercatat; saldo berkurang secara akurat |
| BB07 | Ormawa mengunggah PDF LPJ dengan beberapa foto nota, lalu diverifikasi | Berkas tersimpan di `lpj` dan `bukti_nota`; status menjadi valid |
| BB08 | Membuka portal publik tanpa login dan memfilter kategori | 32 Ormawa tampil; filter berfungsi |
| BB09 | Membuka kartu Ormawa di portal publik | Modal menampilkan serapan, kegiatan, dan ringkasan LPJ valid |
| BB10 | Pengguna publik membuka rute internal (`/dashboard`, `/proposal`, `/realokasi`) | Akses ditolak; diarahkan ke login |
| BB11 | DPM menyusun realokasi ke DPM atau BEM U | Opsi dikunci di UI dan ditolak validasi backend |
| BB12 | Realokasi disetujui Biro Kemahasiswaan lalu dieksekusi DPM | Hanya berjalan setelah persetujuan; saldo berpindah satu kali |

### ⚠️ Cakupan yang belum diuji

Pengujian BB01–BB12 **belum mencakup**:

- perintah `anggaran:evaluasi` (peringatan bulan ke-5 dan pembekuan bulan ke-6),
- penguncian *read-only* untuk periode yang sudah ditutup,
- otorisasi unduh berkas privat antar-organisasi,
- pembatasan akses antarperan di luar BB10,
- permintaan bersamaan (konkurensi) untuk menguji *row-level locking*.

Klaim pada mekanisme tersebut saat ini bertumpu pada desain dan implementasi, belum pada bukti pengujian. Tujuh skenario tambahan (BB13–BB19) direncanakan, dan uji konkurensi sebaiknya dijalankan di **MySQL**, bukan SQLite *in-memory*, karena SQLite tidak menguji penguncian baris. Kegunaan antarmuka bagi pengguna non-IT juga belum dievaluasi.

---

## 📌 Keterbatasan & Rencana Pengembangan

**Keterbatasan**

- Akun diterbitkan per unit/biro, sehingga aksi belum bisa dilacak ke individu pengurus. *Audit logging* perlu ada sebelum dipakai di produksi.
- DPM menyusun sekaligus mengeksekusi realokasi sambil memegang pagu sendiri. Walau setiap draf disetujui Biro Kemahasiswaan dan DPM tidak bisa jadi penerima, pemisahan penyusunan dan eksekusi yang lebih ketat bisa dipertimbangkan.
- Ambang 50%, bulan evaluasi, dan nilai pagu bersifat khusus UNUSIDA; dasar regulasinya perlu didokumentasikan dan ditinjau ulang bila dipakai di institusi lain.
- Baru diuji pada satu institusi dan belum diuji di bawah beban produksi.

**Rencana pengembangan**

- [ ] Pengujian scheduler, kunci periode, akses berkas privat, dan konkurensi (BB13–BB19)
- [ ] *Audit log* aktivitas pengguna secara rinci
- [ ] User Acceptance Testing (UAT) dengan pemangku kepentingan kampus dan *load testing*
- [ ] Ekspor PDF laporan realokasi dan rekap serapan per semester dengan verifikasi QR code
- [ ] Single Sign-On (SSO) dengan sistem informasi akademik UNUSIDA

---

## 📁 Struktur Repositori

```text
danaormawa-unusida/
├── app/                                  # Model, Controller, Service Layer, Middleware
├── bootstrap/
├── config/
├── database/                             # Migrasi & seeder
├── public/
├── resources/                            # View Blade, CSS (Tailwind), JS
├── routes/
├── storage/                              # Private & public disk (per periode/Ormawa)
├── tests/                                # PHPUnit Feature Test (BB01–BB12)
├── docs/images/                          # Gambar diagram & UI (Gambar 1–9)
├── diagram-arsitektur-danaormawa.svg     # Diagram arsitektur
├── erd-danaormawa.dbml                   # ERD (DBML)
├── erd-danaormawa.mmd                    # ERD (Mermaid)
├── prd_sistem_informasi_keuangan_ormawa.txt  # Product Requirements Document
├── .env.example
├── composer.json
└── package.json
```

---

## 👨‍💻 Tim Pengembang

Program Studi Informatika, Fakultas Ilmu Komputer, Universitas Nahdlatul Ulama Sidoarjo.

- M. Satrio Rohmatullah
- M. Ganis Saputra
- Ahmad Sabiq Maftukhillah
- Dhini Rizqa Hafizhah
- Habib Ali D

## 📚 Sitasi

> Rohmatullah, M.S., Saputra, M.G., Maftukhillah, A.S., Hafizhah, D.R. and Habib Ali D. (2025) 'Design and Implementation of a Transparent Financial Management System for Student Organizations', *Journal of Informatics, Game Engineering, and Networking (JIGEN)*, 1(1).

---

<div align="center">

Dibuat untuk transparansi keuangan organisasi mahasiswa UNUSIDA 💚

</div>
