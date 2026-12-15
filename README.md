# DanaOrmawa UNUSIDA

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=flat&logo=tailwindcss&logoColor=white)

Sistem Informasi Pengelolaan dan Transparansi Keuangan Organisasi Mahasiswa (**DanaOrmawa UNUSIDA**) adalah aplikasi web berbasis Laravel (pola **MVC + Service Layer**) yang dirancang untuk mengelola, memverifikasi, mengevaluasi, dan mempublikasikan realisasi subsidi dana bagi **32 Organisasi Mahasiswa** di Universitas Nahdlatul Ulama Sidoarjo dengan total pagu tahunan sebesar **Rp 155.500.000**.

Proyek ini dikembangkan sebagai luaran mata kuliah **Manajemen Proyek Teknologi Informasi (MPTI)**, Program Studi Teknik Informatika, Fakultas Ilmu Komputer — Universitas Nahdlatul Ulama Sidoarjo.

---

## Fitur Utama

- **Autentikasi Domain Kampus & RBAC:** Login khusus menggunakan email resmi institusi (`@unusida.ac.id`) tanpa registrasi mandiri, dengan isolasi hak akses untuk 4 peran internal (**Ormawa**, **Biro Kemahasiswaan**, **Biro Keuangan**, **DPM**) serta 1 **Laman Transparansi Publik** tanpa login.
- **Alur Proposal, Pencairan Atomik & Multi-Nota LPJ:** Validasi saldo otomatis saat pengajuan proposal, verifikasi berjenjang (ACC/Revisi/Tolak), pencairan dana atomik menggunakan `DB::transaction()` dan `lockForUpdate()`, serta unggah LPJ beserta banyak bukti nota (`bukti_nota`).
- **Evaluasi Serapan Otomatis (`Task Scheduler`):** Perintah terjadwal `php artisan anggaran:evaluasi` mengirim notifikasi peringatan dini pada **bulan ke-5** dan membekukan anggaran secara otomatis pada **bulan ke-6** jika serapan di bawah **50%**.
- **Realokasi Dana Beku Anti-Konflik Kepentingan:** DPM dapat menyusun draf realokasi dana beku ke Ormawa lain dengan penguncian sistem yang menolak **DPM** dan **BEM Universitas** sebagai penerima.
- **Isolasi Berkas & Arsip Lintas Periode:** Pemisahan *Private Disk* (proposal, LPJ lengkap, bukti nota) dan *Public Disk* (ringkasan LPJ tervalidasi) berdasarkan *slug* periode, lengkap dengan mode arsip *read-only* untuk periode yang telah ditutup.
- **Antarmuka Ramah Pengguna Non-IT:** Tata letak *Bento Grid* minimalis dengan grafik donat serapan anggaran (*Chart.js*).

---

## Struktur Alokasi Pagu Anggaran (Periode 2026/2027)

| Kategori Organisasi | Jumlah Unit | Pagu per Unit | Total Pagu Kategori |
| :--- | :---: | :---: | :---: |
| BEM Universitas (BEM U) | 1 | Rp 13.749.310 | Rp 13.749.310 |
| DPM Universitas | 1 | Rp 9.614.565 | Rp 9.614.565 |
| BEM Fakultas (FT, FIK, FE, FKIP, FAI) | 5 | Rp 5.971.200 | Rp 29.856.000 |
| Himpunan Mahasiswa Program Studi (HIMA) | 12 | Rp 4.091.205 | Rp 49.094.460 |
| Unit Kegiatan Mahasiswa (UKM) | 13 | Rp 4.091.205 | Rp 53.185.665 |
| **Total** | **32** | **-** | **Rp 155.500.000** |

---

## Diagram & Arsitektur Sistem

### Arsitektur Sistem (MVC + Service Layer)
![Arsitektur Sistem DanaOrmawa UNUSIDA](docs/images/diagram-arsitektur-danaormawa.png)

### System Flowchart (Alur Keseluruhan Sistem)
![System Flowchart DanaOrmawa UNUSIDA](docs/images/System%20Flowchart.png)

### Process Flowchart (Evaluasi Otomatis & Realokasi Dana Beku)
![Process Flowchart DanaOrmawa UNUSIDA](docs/images/Process%20Flowchart.png)

### Entity Relationship Diagram (ERD)
![ERD DanaOrmawa UNUSIDA](docs/images/erd-danaormawa.png)

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.2+, Laravel (MVC + Service Layer)
- **Frontend:** Blade Template, Tailwind CSS, Chart.js
- **Database:** MySQL (10 tabel relasional: `users`, `ormawa`, `kategori_anggaran`, `anggaran`, `proposal`, `pencairan`, `lpj`, `bukti_nota`, `realokasi`, `notifikasi`)
- **Testing:** PHPUnit Feature Test (Black Box Testing BB01–BB12)

---

## Panduan Instalasi Lokal

### Prasyarat
- PHP 8.2 atau lebih baru
- Composer
- MySQL 8.0+ / MariaDB (dapat menggunakan Laragon atau XAMPP)

### Langkah Instalasi

1. **Clone repositori**
   ```bash
   git clone [https://github.com/Satrio25-rgb/danaormawa-unusida.git](https://github.com/Satrio25-rgb/danaormawa-unusida.git)
   cd danaormawa-unusida
   ```

2. **Instal dependensi PHP & salin konfigurasi lingkungan**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Konfigurasi database di `.env`**
   Buat database MySQL bernama `keuangan_ormawa`, lalu sesuaikan file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=keuangan_ormawa
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi, seeder, dan tautan penyimpanan**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Jalankan aplikasi**
   ```bash
   php artisan serve
   ```
   Akses melalui `http://127.0.0.1:8000`.

---

## Pengujian & Penjadwalan Otomatis

- **Menjalankan pengujian otomatis (Black Box BB01–BB12):**
  ```bash
  php artisan test
  ```
- **Menjalankan evaluasi serapan anggaran secara manual:**
  ```bash
  php artisan anggaran:evaluasi
  ```

---

## Tim Pengembang

**Mata Kuliah:** Manajemen Proyek Teknologi Informasi (MPTI)  
**Institusi:** Program Studi Teknik Informatika, Fakultas Ilmu Komputer — Universitas Nahdlatul Ulama Sidoarjo

- M. Satrio Rohmatullah
- M. Ganis Saputra
- Ahmad Sabiq Maftukhillah
- Dhini Rizqa Hafizhah
- Habib Ali D.
