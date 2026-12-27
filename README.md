# Sistem Monitoring Akademi Tari

Aplikasi web terpadu berbasis **Laravel 13** untuk mengelola operasional akademi tari secara *end-to-end* — mulai dari Landing Page & pendaftaran mandiri siswa, verifikasi pendaftaran dengan proteksi kuota, penjadwalan kelas dengan deteksi bentrok ruangan/guru, hingga pemantauan perkembangan dan penilaian kemampuan tari.

---

## Teknologi Utama

- **Backend:** PHP 8.3+ / Laravel 13
- **Frontend:** Blade Components, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 8, Alpine.js
- **Database:** MySQL 8.0+ (pengembangan/produksi) & SQLite `:memory:` (automated testing)
- **Pengujian & Kualitas:** Pest 5, Laravel Pint, `Model::preventLazyLoading()` aktif di non-produksi

---

## Panduan Instalasi & Setup Lokal

### 1. Prasyarat
- PHP `>= 8.3` beserta ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo`
- Composer `>= 2.x`
- Node.js `>= 20` & npm
- MySQL `>= 8.0`

### 2. Langkah Setup
```bash
# 1. Masuk ke direktori proyek
cd sistem-monitoring-tari

# 2. Install dependensi PHP & JS, salin .env, dan generate APP_KEY
composer setup
```

### 3. Konfigurasi Database MySQL
1. Buat database MySQL bernama `sistem_monitoring_tari`.
2. Sesuaikan koneksi database di `.env` jika diperlukan:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistem_monitoring_tari
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi, seeder data awal + demo, dan symlink storage:
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

### 4. Menjalankan Aplikasi
```bash
# Menjalankan server Laravel + Vite dev server bersamaan
composer dev
```
Atau jalankan build produksi:
```bash
npm run build
php artisan serve
```
Aplikasi dapat diakses di `http://127.0.0.1:8000`.

---

## Akun Demo (Environment Lokal)

Setelah menjalankan `php artisan migrate:fresh --seed`, akun berikut tersedia untuk pengujian (semua password: **`password`**):

| Role | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Superadmin** | `admin@akademitari.test` | `password` | Akses penuh seluruh modul manajemen, verifikasi, laporan, & pengaturan |
| **Guru 1** | `guru1@akademitari.test` | `password` | Sari Wulandari — Ballet Klasik & Tari Anak |
| **Guru 2** | `guru2@akademitari.test` | `password` | Dimas Pratama — Hip-Hop & Street Dance |
| **Guru 3** | `guru3@akademitari.test` | `password` | Lestari Handayani — Tari Kontemporer & Tradisional |
| **Siswa 1–8** | `siswa1@akademitari.test` s.d. `siswa8@akademitari.test` | `password` | Contoh akun siswa dengan campuran status pendaftaran & penilaian |

> **Catatan Produksi:** Segera ganti password akun Superadmin sebelum deploy ke produksi. `DemoDataSeeder` hanya berjalan otomatis ketika `APP_ENV=local`.

---

## Ringkasan Fitur per Role

### 1. Publik (Guest)
- Landing Page editorial dengan kategori program (`Kids`, `Teen`, `Adult`), katalog kelas terbuka, profil pengajar, dan kontak akademi.
- Registrasi mandiri akun Siswa (`/register`) dan halaman Login multi-role (`/login`).

### 2. Siswa (`/student/*`)
- **Dashboard:** KPI kelas aktif, pendaftaran menunggu, evaluasi diterima, jadwal terdekat, status pendaftaran, dan evaluasi terbaru.
- **Daftar Kelas & Detail Kelas:** Filter kategori, pencarian kelas/guru, sisa kuota, jadwal studio, serta modal pengajuan pendaftaran.
- **Status Pendaftaran:** Pantau status `Menunggu`, `Disetujui`, `Ditolak` (lengkap dengan alasan penolakan & opsi daftar ulang).
- **Kelas Saya & Jadwal Tari:** Daftar kelas aktif dan jadwal mingguan terkelompok per hari (`Senin`–`Minggu`).
- **Nilai dan Evaluasi:** Rata-rata nilai, predikat otomatis (`A`/`B`/`C`/`D`), riwayat penilaian, dan detail catatan evaluasi.
- **Profil Saya:** Kelola biodata, foto profil, dan ubah password.

### 3. Guru (`/teacher/*`)
- **Dashboard:** KPI kelas diampu, total siswa aktif, sesi mingguan, jadwal mengajar terdekat, dan rasio kapasitas kelas.
- **Kelas Saya & Detail Kelas:** Daftar kelas yang ditugaskan beserta jadwal dan siswa `Approved` (terisolasi per guru via Policy).
- **Jadwal Mengajar & Daftar Siswa:** Filter hari/periode/kelas dan pencarian siswa.
- **Penilaian Siswa:** Evaluasi perkembangan & input skor nilai dengan *live preview* predikat (mengikuti izin global & per guru).
- **Profil Saya:** Kelola spesialisasi, bio, foto profil, dan ubah password.

### 4. Superadmin (`/admin/*`)
- **Dashboard:** 4 KPI utama, antrean 5 verifikasi pendaftaran terbaru (aksi langsung via modal), dan kapasitas per kategori.
- **Master Data:** Manajemen Siswa (termasuk detail histori), Manajemen Guru (termasuk reset password & toggle izin nilai), Manajemen Kategori, Manajemen Kelas (proteksi kapasitas & bentrok guru), dan Manajemen Jadwal (deteksi bentrok ruangan & guru otomatis).
- **Manajemen Pendaftaran:** Verifikasi `Setujui` (dengan `lockForUpdate` proteksi kuota) dan `Tolak` (wajib alasan + melepas `active_lock_key` untuk daftar ulang).
- **Manajemen Nilai:** Tambah nilai, koreksi nilai (`updated_by` audit trail), detail, dan hapus.
- **Laporan:** 5 tab rekapitulasi (*Data Siswa*, *Data Guru*, *Kelas & Pendaftaran*, *Jadwal Pembelajaran*, *Nilai & Evaluasi*), cetak bersih (`@media print`), dan **Export CSV** (BOM UTF-8).
- **Pengaturan Sistem:** Identitas akademi & upload logo, periode aktif, serta saklar kebijakan *Izinkan Guru Menginput Nilai* dan *Buka Registrasi Siswa Publik*.

---

## Pengujian & Formatting

```bash
# Menjalankan seluruh suite test Pest (SQLite :memory:)
php artisan test

# Memeriksa/merapikan standar kode Laravel Pint
vendor/bin/pint
```

---

## Dokumentasi Proyek

Seluruh dokumen perencanaan dan arsitektur tersimpan di folder `docs/`:
- [`docs/summary.md`](docs/summary.md) — Ringkasan aktor, flow, dan daftar menu awal
- [`docs/prd.md`](docs/prd.md) — Product Requirements Document & alur bisnis end-to-end
- [`docs/design.md`](docs/design.md) — Spesifikasi UI/UX, design tokens, layout, dan aturan modal
- [`docs/database.md`](docs/database.md) — Arsitektur database, ERD, relasi, indexing, dan strategi konkurensi
- [`docs/task.md`](docs/task.md) — Rencana eksekusi per fase & progres implementasi
