# Product Requirements Document (PRD)
# Sistem Monitoring Akademi Tari

| Atribut | Detail |
| :--- | :--- |
| **Nama Produk** | Sistem Monitoring Akademi Tari |
| **Versi Dokumen** | 1.0 (Baseline PRD) |
| **Status** | Ready for Review & Development |
| **Peran Penyusun** | Project Manager |
| **Dokumen Referensi** | `docs/summary.md` |
| **Target Stack** | Laravel 13 (PHP 8.3+), Blade / Tailwind CSS v4, Vite, Relational DB (SQLite/MySQL) |

---

## 1. Ringkasan Eksekutif

### 1.1 Latar Belakang & Tujuan Produk
**Sistem Monitoring Akademi Tari** adalah aplikasi web terintegrasi untuk mengelola seluruh siklus operasional akademi tari — mulai dari publikasi kelas, pendaftaran siswa secara mandiri, verifikasi oleh administrator, penjadwalan kelas & pengajar, hingga pemantauan perkembangan serta penilaian kemampuan tari siswa.

Sistem ini menyatukan tiga pemangku kepentingan utama dalam satu alur kerja (*end-to-end*) yang terstruktur:
1. **Siswa (Student):** Menjelajahi kelas tari berdasarkan kategori, mengajukan pendaftaran, memantau jadwal latihan, dan melihat hasil nilai serta catatan evaluasi perkembangan.
2. **Guru (Teacher):** Mengelola tanggung jawab mengajar per kelas, memantau daftar siswa aktif dan jadwal mengajar, serta memberikan evaluasi dan nilai perkembangan siswa (sesuai hak akses).
3. **Superadmin (Administrator):** Menjadi pusat kendali operasional untuk manajemen akun, master data kategori/kelas/jadwal, verifikasi pendaftaran siswa, koreksi nilai, pelaporan rekapitulasi, dan pengaturan sistem.

### 1.2 Ruang Lingkup (Scope)

**Termasuk dalam Ruang Lingkup (In-Scope — v1.0):**
- Landing Page publik informasi akademi & daftar kelas.
- Autentikasi multi-role (Registrasi khusus Siswa, Login terpadu untuk Siswa/Guru/Superadmin, Logout).
- Manajemen Kategori Kelas (`Kids`, `Teen`, `Adult` serta fleksibilitas CRUD kategori oleh Superadmin).
- Manajemen Kelas Tari, kuota kapasitas, dan penugasan Guru pengajar.
- Manajemen Jadwal Pembelajaran (hari, jam mulai–selesai, periode, ruangan) dengan deteksi bentrok.
- Alur Pendaftaran Kelas & Verifikasi (`Pending`, `Approved`, `Rejected`).
- Monitoring Kelas Saya & Jadwal (untuk Siswa dan Guru).
- Evaluasi Perkembangan & Manajemen Nilai Siswa (dengan kontrol hak akses input nilai untuk Guru).
- Dashboard ringkasan per role & Laporan rekapitulasi Superadmin.
- Pengaturan Sistem (informasi akademi & konfigurasi kebijakan sistem).

**Di Luar Ruang Lingkup v1.0 (Out-of-Scope / Pertimbangan Fase Berikutnya):**
- Payment gateway / pembayaran SPP online otomatis.
- Absensi biometrik / QR Code real-time per pertemuan.
- Aplikasi mobile native (Android/iOS) — v1.0 berupa web responsif (*mobile-friendly*).
- Notifikasi WhatsApp/SMS berbayar (v1.0 fokus pada status in-app; email opsional).

---

## 2. Aktor, Peran & Matriks Hak Akses (RBAC)

### 2.1 Definisi Aktor

| Role | Cara Mendapatkan Akun | Tujuan Utama |
| :--- | :--- | :--- |
| **Guest (Publik)** | Tanpa login | Melihat Landing Page akademi, daftar kategori/kelas publik, registrasi sebagai Siswa, atau login. |
| **Siswa (Student)** | Self-registration di website atau dibuatkan oleh Superadmin | Memilih dan mendaftar kelas tari, melihat jadwal, mengikuti pembelajaran, memantau nilai & evaluasi. |
| **Guru (Teacher)** | Akun dibuatkan oleh Superadmin | Melihat kelas yang ditugaskan, daftar siswa, jadwal mengajar, memberikan evaluasi & input nilai (jika diizinkan). |
| **Superadmin (Administrator)** | Akun default sistem (seeder) | Mengelola seluruh master data, akun, verifikasi pendaftaran, koreksi nilai, laporan, dan konfigurasi sistem. |

### 2.2 Matriks Hak Akses (Role-Based Access Control)

| Modul / Fitur | Guest | Siswa | Guru | Superadmin |
| :--- | :---: | :---: | :---: | :---: |
| Landing Page & Info Kelas Publik | View | View | View | View |
| Registrasi Akun Siswa | Create | - | - | Create (via Manajemen Siswa) |
| Login / Logout | Login | Login/Logout | Login/Logout | Login/Logout |
| Dashboard | - | Own Summary | Own Summary | Global Analytics |
| Manajemen Siswa | - | - | View (siswa di kelasnya) | Full CRUD |
| Manajemen Guru | - | - | - | Full CRUD + Set Izin Nilai |
| Manajemen Kategori (`Kids`, `Teen`, `Adult`) | View | View | View | Full CRUD |
| Manajemen Kelas & Assign Guru | View (katalog) | View (katalog & kelas saya) | View (kelas yang diampu) | Full CRUD + Assign Guru |
| Manajemen Jadwal | View (ringkas) | View (kelas diikuti) | View (jadwal mengajar) | Full CRUD |
| Pendaftaran Kelas | - | Create & View Own | - | View All + Approve/Reject |
| Evaluasi & Catatan Perkembangan | - | View Own | Create / Update (kelas diampu) | Full CRUD |
| Input / Koreksi Nilai Siswa | - | View Own | Create / Update *(Kondisional)* | Full CRUD + Koreksi |
| Laporan Rekapitulasi | - | - | - | View & Export |
| Pengaturan Sistem | - | - | - | View & Update |
| Profil Saya | - | View & Update Own | View & Update Own | View & Update Own |

> **Catatan Kebijakan Penilaian Guru *(Kondisional)*:**
> Sesuai `summary.md`, menu *Penilaian Siswa* pada Guru bersifat opsional berdasarkan hak akses. Superadmin dapat mengatur izin input nilai Guru melalui **Pengaturan Sistem** (toggle global: aktif/nonaktif) dan/atau izin spesifik pada **Manajemen Guru** (`can_input_grades`). Jika dinonaktifkan, Guru tetap dapat melihat perkembangan dan/atau daftar nilai secara *read-only*, sementara input & koreksi nilai dilakukan sepenuhnya oleh Superadmin.

---

## 3. Arsitektur Informasi & Struktur Menu

### 3.1 Area Publik (Guest)
- `/` — Landing Page (Hero Akademi, Tentang Akademi, Kategori `Kids` / `Teen` / `Adult`, Kelas Unggulan, CTA Daftar & Masuk)
- `/register` — Halaman Registrasi Siswa
- `/login` — Halaman Login Terpadu (redirect otomatis sesuai role)

### 3.2 Panel Siswa (6 Menu Utama)
1. **Dashboard** — Ringkasan kelas aktif, status pendaftaran, jadwal terdekat, nilai/evaluasi terbaru.
2. **Daftar Kelas** — Eksplorasi kelas berdasarkan kategori (`Kids`, `Teen`, `Adult`), detail kelas, tombol ajukan pendaftaran, dan tab/section riwayat status pendaftaran.
3. **Kelas Saya** — Daftar kelas yang status pendaftarannya sudah `Approved`.
4. **Jadwal Tari** — Jadwal latihan dari seluruh kelas aktif yang diikuti.
5. **Nilai dan Evaluasi** — Daftar nilai, catatan evaluasi dari guru/admin, dan perkembangan kemampuan tari.
6. **Profil Saya** — Kelola biodata pribadi & ubah password.

### 3.3 Panel Guru (6 Menu Utama)
1. **Dashboard** — Ringkasan jumlah kelas diampu, total siswa aktif, dan jadwal mengajar terdekat.
2. **Kelas Saya** — Daftar kelas yang ditugaskan oleh Superadmin beserta detail kelas & kapasitas.
3. **Jadwal Mengajar** — Jadwal mengajar berdasarkan hari, jam, ruangan, dan periode.
4. **Daftar Siswa** — Daftar seluruh siswa (`Approved`) yang tergabung di kelas yang diajar (dapat difilter per kelas).
5. **Penilaian Siswa** *(Opsional / Sesuai Hak Akses)* — Form & daftar evaluasi serta input nilai siswa per kelas.
6. **Profil Saya** — Kelola informasi profil guru & ubah password.

### 3.4 Panel Superadmin (10 Menu Utama)
1. **Dashboard** — Statistik siswa, guru, kelas, jadwal, serta antrean pendaftaran `Pending`.
2. **Manajemen Siswa** — CRUD data siswa & detail keikutsertaan kelas.
3. **Manajemen Guru** — CRUD akun guru, status akun, dan hak akses penilaian.
4. **Manajemen Kategori** — CRUD kategori kelas (`Kids`, `Teen`, `Adult`, dst.).
5. **Manajemen Kelas** — CRUD kelas tari, kuota kapasitas, dan penentuan guru pengajar.
6. **Manajemen Jadwal** — CRUD hari, jam, periode, dan ruangan pembelajaran per kelas.
7. **Manajemen Pendaftaran** — Monitoring semua pengajuan & verifikasi (`Approve` / `Reject`).
8. **Manajemen Nilai** — Lihat, tambah, ubah, dan koreksi nilai serta evaluasi seluruh siswa.
9. **Laporan** — Rekap data siswa, guru, kelas, jadwal, pendaftaran, dan nilai (filter & cetak/export).
10. **Pengaturan Sistem** — Konfigurasi profil akademi, periode aktif, dan kebijakan sistem (termasuk hak akses penilaian guru).

---

## 4. End-to-End Business Flow

Bagian ini mendefinisikan orkestrasi alur kerja lengkap lintas aktor dari awal persiapan operasional hingga siswa menerima evaluasi akhir.

### 4.1 Diagram Alur End-to-End (Master Flow)

```mermaid
flowchart TD
    subgraph F0["Fase 0: Persiapan Operasional (Superadmin)"]
        A1["Login Superadmin"] --> A2["Konfigurasi Pengaturan Sistem dan Periode Aktif"]
        A2 --> A3["Kelola Kategori: Kids, Teen, Adult"]
        A3 --> A4["Buat Akun Guru dan Atur Hak Akses Nilai"]
        A4 --> A5["Buat Kelas Tari dan Tentukan Guru Pengajar"]
        A5 --> A6["Atur Jadwal: Hari, Jam, Periode, Ruangan"]
    end

    subgraph F1["Fase 1: Akuisisi dan Pendaftaran (Guest dan Siswa)"]
        B1["Guest Buka Landing Page"] --> B2["Registrasi Akun Siswa"]
        B2 --> B3["Login Siswa ke Dashboard"]
        B3 --> B4["Pilih Kategori dan Lihat Daftar Kelas"]
        B4 --> B5["Lihat Detail Kelas: Guru, Kapasitas, Jadwal"]
        B5 --> B6{"Kuota Tersedia dan Belum Terdaftar?"}
        B6 -- "Tidak" --> B4
        B6 -- "Ya" --> B7["Ajukan Pendaftaran - Status: Pending"]
    end

    subgraph F2["Fase 2: Verifikasi Pendaftaran (Superadmin)"]
        C1["Superadmin Buka Manajemen Pendaftaran"] --> C2["Review Data Siswa dan Kapasitas Kelas"]
        C2 --> C3{"Keputusan Verifikasi"}
        C3 -- "Tolak (Reject)" --> C4["Status: Rejected + Catatan Alasan"]
        C4 --> C5["Siswa Lihat Status Rejected di Aplikasi"]
        C3 -- "Setujui (Approve)" --> C6["Status: Approved dan Slot Terisi +1"]
    end

    subgraph F3["Fase 3: Pembelajaran dan Jadwal (Siswa dan Guru)"]
        D1["Kelas Masuk ke Menu Kelas Saya Siswa"] --> D2["Jadwal Muncul di Jadwal Tari Siswa"]
        D1 --> D3["Siswa Muncul di Daftar Siswa Guru"]
        D2 --> D4["Pelaksanaan Pembelajaran Sesuai Jadwal"]
        D3 --> D4
    end

    subgraph F4["Fase 4: Evaluasi, Penilaian dan Pelaporan"]
        E1["Guru Pantau Perkembangan dan Beri Evaluasi"] --> E2{"Guru Punya Hak Akses Input Nilai?"}
        E2 -- "Ya" --> E3["Guru Input Nilai dan Catatan Evaluasi"]
        E2 -- "Tidak" --> E4["Superadmin Input Nilai di Manajemen Nilai"]
        E3 --> E5["Superadmin Dapat Review dan Koreksi Nilai"]
        E4 --> E5
        E5 --> E6["Siswa Melihat Nilai, Catatan dan Perkembangan"]
        E5 --> E7["Superadmin Akses Rekap di Menu Laporan"]
    end

    A6 --> B1
    B7 --> C1
    C6 --> D1
    D4 --> E1
```

### 4.2 Diagram Siklus Status Pendaftaran (State Machine)

```mermaid
stateDiagram-v2
    [*] --> Pending : Siswa mengajukan pendaftaran kelas
    Pending --> Approved : Superadmin menyetujui (kuota masih tersedia)
    Pending --> Rejected : Superadmin menolak (dengan alasan opsional/wajib)
    Rejected --> Pending : Siswa mengajukan pendaftaran ulang (record baru)
    Approved --> [*] : Siswa aktif mengikuti kelas dan jadwal
```

### 4.3 Diagram Interaksi Lintas Aktor (Sequence Flow Utama)

```mermaid
sequenceDiagram
    actor Guest as Calon Siswa / Siswa
    participant App as Sistem Monitoring Tari
    actor Admin as Superadmin
    actor Teacher as Guru

    Note over Admin,App: Setup Awal Operasional
    Admin->>App: Buat Kategori, Akun Guru, Kelas, dan Jadwal
    App-->>Admin: Kelas & Jadwal dipublikasikan

    Note over Guest,App: Registrasi & Pendaftaran Kelas
    Guest->>App: Buka Landing Page & Registrasi Akun
    App-->>Guest: Akun Siswa dibuat, arahkan Login
    Guest->>App: Login & Pilih Kelas -> Ajukan Pendaftaran
    App-->>Guest: Simpan pendaftaran (status = Pending)

    Note over Admin,Guest: Verifikasi Pendaftaran
    Admin->>App: Buka Manajemen Pendaftaran -> Approve
    App->>App: Validasi kapasitas kelas (terisi < kapasitas)
    App-->>Admin: Status berubah menjadi Approved
    App-->>Guest: Kelas tampil di "Kelas Saya" & "Jadwal Tari"
    App-->>Teacher: Siswa tampil di "Daftar Siswa" kelas terkait

    Note over Teacher,Guest: Pembelajaran & Penilaian
    Teacher->>App: Lihat Jadwal Mengajar & Daftar Siswa
    Teacher->>App: Input Evaluasi & Nilai (jika diizinkan)
    Admin->>App: Review / Tambah / Koreksi Nilai & Lihat Laporan
    Guest->>App: Buka "Nilai dan Evaluasi" -> Lihat hasil & catatan
```

---

## 5. Spesifikasi Fungsional Mendetail per Role

### 5.1 Modul Publik & Autentikasi

#### F-PUB-01: Landing Page
- **Deskripsi:** Halaman depan publik yang memperkenalkan akademi tari kepada calon siswa.
- **Konten Minimal:**
  - Header navigasi: Logo/Nama Akademi (diambil dari Pengaturan Sistem), link Kategori/Kelas, tombol **Masuk (Login)** dan **Daftar (Register)**.
  - Hero Section: Headline akademi, deskripsi singkat, CTA utama ("Daftar Sekarang" & "Lihat Kelas").
  - Section Kategori Kelas: Menampilkan kartu kategori **Kids**, **Teen**, dan **Adult** beserta jumlah kelas tersedia.
  - Section Daftar Kelas Unggulan: Menampilkan preview kelas (nama kelas, kategori, guru pengajar, kapasitas, ringkasan jadwal).
  - Footer: Alamat, kontak, jam operasional akademi (dari Pengaturan Sistem).
- **Acceptance Criteria:**
  - Dapat diakses tanpa login.
  - Jika pengguna sudah login, tombol Login/Register berubah menjadi tombol menuju **Dashboard** sesuai role.

#### F-PUB-02: Registrasi Siswa
- **Deskripsi:** Formulir pendaftaran akun baru khusus untuk role **Siswa**.
- **Field & Validasi:**
  1. `Nama Lengkap` — wajib, string, maks. 100 karakter.
  2. `Email` — wajib, format email valid, unik di tabel `users`.
  3. `Nomor Telepon` — wajib, format angka/telepon valid (10–15 digit).
  4. `Tanggal Lahir` — wajib, format tanggal valid, harus sebelum hari ini.
  5. `Password` — wajib, minimal 8 karakter.
  6. `Konfirmasi Password` — wajib, harus sama dengan `Password`.
- **Alur Pasca-Registrasi:**
  - Sistem membuat akun dengan role `student` dan status `active`.
  - Pengguna diarahkan ke halaman **Login** dengan pesan sukses *"Registrasi berhasil, silakan login menggunakan akun Anda"* (sesuai urutan `summary.md`: Registrasi → Login → Dashboard).

#### F-PUB-03: Login & Logout Multi-Role
- **Deskripsi:** Satu halaman login untuk semua role (`student`, `teacher`, `superadmin`).
- **Validasi & Perilaku:**
  - Input: `Email` dan `Password` (+ opsi *Remember Me*).
  - Jika kredensial salah → tampilkan pesan error generik *"Email atau password tidak sesuai"*.
  - Jika status akun `inactive` → tolak login dengan pesan *"Akun Anda sedang dinonaktifkan. Hubungi administrator."*
  - Redirect otomatis pasca-login:
    - `student` → `/student/dashboard`
    - `teacher` → `/teacher/dashboard`
    - `superadmin` → `/admin/dashboard`
  - **Logout:** Menggunakan metode `POST`, menghapus session & regenerate CSRF token, lalu redirect ke Landing Page atau Login.

---

### 5.2 Modul Siswa (Student)

Pemetaan lengkap 15 aktivitas dari `summary.md`:

#### F-STU-01: Dashboard Siswa (Step 4)
- **Informasi yang ditampilkan:**
  - Ringkasan kartu statistik: Jumlah Kelas Aktif (`Approved`), Pendaftaran Menunggu (`Pending`), Total Nilai/Evaluasi diterima.
  - Widget **Jadwal Terdekat** (jadwal pembelajaran yang akan datang dari kelas diikuti).
  - Widget **Status Pendaftaran Terbaru** (status `Pending`, `Approved`, atau `Rejected`).
  - Widget **Evaluasi/Nilai Terbaru**.

#### F-STU-02: Kategori Kelas, Daftar Kelas & Detail Kelas (Step 5, 6, 7)
- **Kategori Kelas & Daftar Kelas:**
  - Filter berdasarkan kategori: **Semua**, **Kids**, **Teen**, **Adult** (dan kategori tambahan bila ada).
  - Fitur pencarian berdasarkan nama kelas atau nama guru.
  - Setiap kartu kelas menampilkan: Nama Kelas, Badge Kategori, Nama Guru Pengajar, Sisa Kuota (`terisi / kapasitas`), Status Pendaftaran Kelas (`Dibuka` / `Penuh` / `Ditutup`), dan tombol **Lihat Detail**.
- **Detail Kelas:**
  - Menampilkan deskripsi lengkap kelas, kategori, profil singkat guru pengajar, kapasitas maksimal & jumlah siswa terdaftar saat ini, serta daftar jadwal kelas (hari, jam mulai–selesai, periode, ruangan).
  - Tombol aksi **Ajukan Pendaftaran**:
    - Aktif jika kelas berstatus `open`, kuota masih tersedia, dan siswa belum memiliki pendaftaran `Pending` atau `Approved` pada kelas tersebut.
    - Menampilkan status pengganti (misal: *"Menunggu Verifikasi"*, *"Sudah Terdaftar"*, atau *"Kuota Penuh"*) jika syarat tidak terpenuhi.

#### F-STU-03: Pendaftaran Kelas & Status Pendaftaran (Step 8, 9)
- **Proses Pengajuan:**
  - Siswa mengklik **Ajukan Pendaftaran** (dapat disertai catatan opsional siswa).
  - Sistem memvalidasi ulang di sisi server (kuota & duplikasi).
  - Sistem menyimpan pengajuan dengan status awal `Pending` dan tanggal pengajuan.
- **Halaman Status Pendaftaran:**
  - Menampilkan riwayat seluruh pengajuan kelas oleh siswa beserta badge warna:
    - `Pending` (Kuning — Menunggu Verifikasi Admin)
    - `Approved` (Hijau — Disetujui)
    - `Rejected` (Merah — Ditolak, menampilkan alasan penolakan dari Superadmin)
  - Jika berstatus `Rejected`, siswa diperbolehkan mengajukan ulang apabila kelas masih dibuka dan kuota tersedia.

#### F-STU-04: Kelas Saya (Step 10)
- Menampilkan daftar kelas di mana status pendaftaran siswa adalah `Approved`.
- Menampilkan informasi kelas, kategori, guru pengajar, ringkasan jadwal, dan tautan cepat ke **Jadwal Tari** serta **Nilai dan Evaluasi** untuk kelas tersebut.

#### F-STU-05: Jadwal Tari & Pembelajaran (Step 11, 12)
- Menampilkan seluruh jadwal aktif dari kelas-kelas yang diikuti siswa (`Approved`).
- Dikelompokkan secara jelas berdasarkan **Hari (Senin–Minggu)** atau tampilan tabel terurut, memuat: Hari, Jam Mulai–Selesai, Nama Kelas, Guru Pengajar, Ruangan, dan Periode.
- Mendukung filter per kelas atau per periode.

#### F-STU-06: Nilai dan Evaluasi (Step 13)
- Menampilkan hasil penilaian dan evaluasi perkembangan kemampuan tari siswa dari setiap kelas yang diikuti.
- Komponen yang ditampilkan per entri evaluasi:
  - Nama Kelas & Periode / Tanggal Evaluasi.
  - Komponen Nilai (misal: Nilai Akhir numerik `0–100` dan predikat/grade otomatis `A / B / C / D`, serta rincian aspek jika digunakan seperti Teknik, Ritme, Ekspresi — atau nilai utama + catatan).
  - Catatan Evaluasi & Saran Perkembangan dari Guru / Superadmin.
  - Penilai (nama Guru atau Superadmin).
- Ringkasan perkembangan (rata-rata nilai per kelas / riwayat kronologis agar siswa mudah melihat progres).

#### F-STU-07: Profil Saya (Step 14)
- Siswa dapat melihat dan memperbarui: Nama Lengkap, Nomor Telepon, Tanggal Lahir, Alamat (opsional), dan Foto Profil (opsional).
- Email ditampilkan (dapat dibuat *read-only* atau validasi unik saat diubah).
- Fitur **Ubah Password** (memerlukan konfirmasi password lama, password baru, dan konfirmasi password baru).

---

### 5.3 Modul Guru (Teacher)

Pemetaan lengkap 11 aktivitas dari `summary.md`:

#### F-TCH-01: Dashboard Guru (Step 1, 2)
- **Ringkasan yang ditampilkan:**
  - Total Kelas yang Diampu.
  - Total Siswa Aktif (`Approved`) di seluruh kelasnya.
  - Jadwal Mengajar Hari Ini / Terdekat.
  - Shortcut menuju Kelas Saya, Daftar Siswa, dan Penilaian Siswa (jika aktif).

#### F-TCH-02: Kelas Saya & Detail Kelas (Step 3, 4)
- Menampilkan hanya daftar kelas yang `teacher_id`-nya ditugaskan kepada guru yang sedang login.
- **Detail Kelas:** Menampilkan nama kelas, kategori (`Kids`/`Teen`/`Adult`), deskripsi kelas, kapasitas (`jumlah siswa approved / kapasitas maksimal`), daftar jadwal kelas tersebut, dan daftar siswa yang terdaftar.

#### F-TCH-03: Daftar Siswa (Step 5)
- Menampilkan daftar seluruh siswa yang telah `Approved` pada kelas-kelas yang diajar guru.
- Dilengkapi filter berdasarkan **Kelas** dan kolom pencarian nama siswa.
- Informasi per siswa: Nama Siswa, Kelas yang diikuti, Usia/Tanggal Lahir, Nomor Telepon, Tanggal Mulai Bergabung, serta status evaluasi terakhir.

#### F-TCH-04: Jadwal Mengajar & Pembelajaran (Step 6, 7)
- Menampilkan jadwal mengajar khusus milik guru yang sedang login berdasarkan hari (Senin–Minggu), jam mulai–selesai, kelas, kategori, ruangan, dan periode.
- Filter berdasarkan hari atau periode.

#### F-TCH-05: Evaluasi Siswa & Input Nilai (Step 8, 9 — Opsional / Kondisional)
- **Evaluasi Siswa:** Guru dapat melihat riwayat perkembangan dan memberikan catatan evaluasi perkembangan kepada siswa di kelas yang diajarnya.
- **Input Nilai (Sesuai Hak Akses):**
  - Sistem memeriksa kebijakan hak akses: `Pengaturan Sistem (allow_teacher_grading)` **DAN** izin guru (`teacher.can_input_grades`).
  - **Jika Diizinkan:** Menu **Penilaian Siswa** aktif penuh; guru dapat memilih kelas → memilih siswa → menginput/mengubah skor nilai (`0–100`), predikat/grade otomatis, periode/tanggal penilaian, dan catatan evaluasi.
  - **Jika Tidak Diizinkan:** Input skor nilai dikunci/disembunyikan (guru tetap dapat melihat riwayat nilai secara *read-only* dan/atau mengisi catatan evaluasi perkembangan sesuai konfigurasi).
- **Validasi:** Guru **hanya** bisa melihat dan menilai siswa yang berstatus `Approved` pada kelas yang diajarnya (cegah IDOR dengan Laravel Policy).

#### F-TCH-06: Profil Saya (Step 10)
- Guru dapat melihat dan memperbarui profil pribadi (Nama, Nomor Telepon, Spesialisasi Tari/Bio, Foto Profil) serta mengubah password.

---

### 5.4 Modul Superadmin (Administrator)

Pemetaan lengkap 14 aktivitas dari `summary.md`:

#### F-ADM-01: Dashboard Superadmin (Step 1, 2)
- **KPI Summary Cards:**
  - Total Siswa (aktif / keseluruhan).
  - Total Guru aktif.
  - Total Kelas Tari & tingkat keterisian kuota.
  - Total Pendaftaran berdasarkan status (`Pending`, `Approved`, `Rejected`) — highlight khusus untuk `Pending` sebagai *action item*.
- **Ringkasan Cepat:**
  - Daftar 5–10 pengajuan pendaftaran `Pending` terbaru dengan tombol cepat menuju verifikasi.
  - Ringkasan jumlah kelas per kategori (`Kids`, `Teen`, `Adult`).

#### F-ADM-02: Manajemen Siswa (Step 3)
- Tabel daftar seluruh siswa dengan pencarian (nama/email/telepon), filter status akun, dan pagination.
- **Aksi:**
  - **Tambah Siswa:** Membuat akun siswa secara manual oleh admin.
  - **Detail Siswa:** Melihat biodata lengkap, riwayat pendaftaran, kelas aktif, dan riwayat nilai/evaluasi.
  - **Edit Siswa:** Mengubah data diri, status aktif/nonaktif, atau reset password siswa.
  - **Hapus / Nonaktifkan Siswa:** Gunakan *soft delete* atau nonaktifkan jika siswa memiliki histori pendaftaran/nilai agar integritas laporan terjaga.

#### F-ADM-03: Manajemen Guru (Step 4)
- Tabel daftar seluruh guru dengan pencarian, filter status, jumlah kelas yang diampu, dan status hak akses penilaian.
- **Aksi:**
  - **Tambah Akun Guru:** Input nama, email (unik), nomor telepon, spesialisasi/bio, password awal, status aktif, dan toggle **Izinkan Input Nilai (`can_input_grades`)**.
  - **Edit Guru:** Perbarui profil, reset password, ubah status aktif/nonaktif, ubah hak akses input nilai.
  - **Hapus / Nonaktifkan Guru:** Cegah penghapusan permanen jika guru masih ditugaskan pada kelas aktif (arahkan untuk mengganti guru pengajar pada kelas terkait terlebih dahulu).

#### F-ADM-04: Manajemen Kategori (Step 5)
- Mengelola kategori kelas tari. Data default (seeder): **Kids**, **Teen**, **Adult**.
- Field: Nama Kategori, Slug, Deskripsi, Rentang Usia (opsional, misal `5–12 tahun`, `13–17 tahun`, `18+ tahun`), Status Aktif.
- Validasi: Nama kategori harus unik; kategori yang masih memiliki kelas aktif tidak boleh dihapus permanen.

#### F-ADM-05: Manajemen Kelas & Penentuan Guru (Step 6, 7)
- CRUD kelas tari dengan field:
  - Nama Kelas (misal: *Ballet Kids Pemula*, *Hip-Hop Teen*, *Contemporary Adult*).
  - Kategori (`category_id` → Kids / Teen / Adult).
  - Guru Pengajar (`teacher_id` — penentuan guru yang bertanggung jawab pada kelas).
  - Deskripsi Kelas.
  - Kapasitas Maksimal (integer ≥ 1).
  - Status Kelas (`open` / `closed` / `archived`).
- **Validasi:** Kapasitas maksimal tidak boleh diubah menjadi lebih kecil dari jumlah siswa `Approved` yang sudah terdaftar di kelas tersebut.

#### F-ADM-06: Manajemen Jadwal (Step 8)
- CRUD jadwal pembelajaran per kelas dengan field:
  - Kelas (`dance_class_id`).
  - Hari (`Senin` – `Minggu`).
  - Jam Mulai & Jam Selesai (`end_time > start_time`).
  - Periode (misal: *Semester Ganjil 2026/2027* atau *Batch Q1 2027*).
  - Ruangan (misal: *Studio A*, *Studio B*, *Hall Utama*).
- **Validasi Bentrok Otomatis (Conflict Detection):**
  - Cegah penyimpanan jika **Ruangan yang sama** sudah dipakai pada **Periode**, **Hari**, dan **irisan jam** yang sama.
  - Cegah penyimpanan jika **Guru pengajar dari kelas tersebut** sudah memiliki jadwal mengajar pada **Periode**, **Hari**, dan **irisan jam** yang sama.

#### F-ADM-07: Manajemen Pendaftaran & Verifikasi (Step 9, 10)
- Menampilkan seluruh pengajuan pendaftaran siswa dengan filter berdasarkan Status (`Pending`, `Approved`, `Rejected`), Kelas, Kategori, dan pencarian nama siswa.
- **Alur Verifikasi:**
  - **Approve (Setujui):**
    - Dijalankan dalam *database transaction* dengan pengecekan kapasitas aktual kelas (`approved_count < capacity`).
    - Jika kuota penuh → tampilkan error *"Kapasitas kelas sudah penuh, tidak dapat menyetujui pendaftaran ini."*
    - Jika tersedia → ubah status menjadi `Approved`, catat `verified_by` (ID Superadmin) dan `verified_at`.
  - **Reject (Tolak):**
    - Admin menginput alasan penolakan (misal: *"Usia belum sesuai kategori kelas"* atau *"Kuota penuh"*).
    - Ubah status menjadi `Rejected`, simpan `rejection_reason`, `verified_by`, dan `verified_at`.

#### F-ADM-08: Manajemen Nilai (Step 11)
- Melihat seluruh data nilai dan evaluasi siswa di semua kelas (dengan filter Kelas, Kategori, Periode, Guru, dan pencarian Siswa).
- **Aksi:**
  - **Tambah Nilai:** Admin dapat menginput nilai baru untuk siswa `Approved` di suatu kelas.
  - **Ubah / Koreksi Nilai:** Admin dapat mengoreksi skor nilai, predikat, maupun catatan evaluasi yang sebelumnya diinput Guru maupun Admin lain.
  - **Hapus Nilai:** Menghapus entri nilai yang salah input (dengan konfirmasi).
  - Sistem mencatat pembuat (`created_by`) dan pengoreksi terakhir (`updated_by`) beserta timestamp untuk transparansi.

#### F-ADM-09: Laporan (Step 12)
- Menyediakan tampilan rekapitulasi terstruktur untuk 5 area utama sesuai `summary.md`:
  1. **Laporan Data Siswa** (biodata, status, jumlah kelas diikuti).
  2. **Laporan Data Guru** (biodata, jumlah kelas diampu, total siswa).
  3. **Laporan Kelas & Pendaftaran** (kategori, guru, kapasitas vs terisi, statistik Pending/Approved/Rejected).
  4. **Laporan Jadwal Pembelajaran** (rekap jadwal berdasarkan periode, hari, dan ruangan).
  5. **Laporan Nilai & Evaluasi Siswa** (nilai per kelas, rata-rata kelas, perkembangan siswa).
- **Fitur Pendukung:** Filter berdasarkan Periode, Kategori, Kelas, serta tombol **Cetak (Print View)** dan **Export CSV/Excel**.

#### F-ADM-10: Pengaturan Sistem (Step 13)
- Form konfigurasi global sistem yang tersimpan di database:
  - **Informasi Akademi:** Nama Akademi, Tagline, Deskripsi Singkat, Alamat, Email Kontak, Nomor Telepon/WhatsApp, Jam Operasional, Logo Akademi.
  - **Pengaturan Operasional:** Nama Periode Aktif (default saat membuat jadwal/penilaian).
  - **Pengaturan Kebijakan:**
    - `Izinkan Guru Menginput Nilai` (Boolean On/Off — saklar global).
    - `Buka Registrasi Siswa Publik` (Boolean On/Off).

---

## 6. Aturan Bisnis & Penanganan Edge Cases

| Kode | Aturan Bisnis | Perilaku Sistem yang Diharapkan |
| :--- | :--- | :--- |
| **BR-01** | **Integritas Kuota Kelas** | Jumlah pendaftaran berstatus `Approved` pada suatu kelas tidak boleh melebihi `capacity`. Validasi dilakukan saat siswa mengajukan pendaftaran **dan** dikunci dengan transaksi DB saat Superadmin menekan `Approve`. |
| **BR-02** | **Anti-Duplikasi Pendaftaran** | Satu siswa tidak dapat memiliki lebih dari satu pendaftaran berstatus `Pending` atau `Approved` pada kelas yang sama. Jika status sebelumnya `Rejected`, siswa boleh mendaftar lagi. |
| **BR-03** | **Deteksi Bentrok Jadwal** | Jadwal baru/edit ditolak jika beririsan waktu (`start_a < end_b && end_a > start_b`) pada periode dan hari yang sama untuk ruangan yang sama **atau** guru yang sama. |
| **BR-04** | **Konversi Predikat Nilai** | Nilai numerik `0–100` otomatis dipetakan ke predikat standar (dapat ditampilkan bersama skor): `85–100 = A (Sangat Baik)`, `75–84 = B (Baik)`, `60–74 = C (Cukup)`, `< 60 = D (Perlu Bimbingan)`. |
| **BR-05** | **Kontrol Hak Akses Nilai Guru** | Guru dapat menginput/mengedit nilai hanya jika `system_settings.allow_teacher_grading == true` **dan** `teacher_profile.can_input_grades == true`. Jika salah satu `false`, aksi input/edit nilai ditolak baik di UI maupun backend (HTTP 403). |
| **BR-06** | **Isolasi Data (Data Scoping)** | Siswa hanya dapat mengakses data miliknya sendiri. Guru hanya dapat mengakses kelas, jadwal, siswa, dan nilai dari kelas yang ditugaskan kepadanya. |
| **BR-07** | **Proteksi Penghapusan Relasional** | Kategori yang memiliki kelas, Guru yang mengampu kelas aktif, dan Kelas yang memiliki siswa `Approved` tidak boleh dihapus paksa (*hard delete*); gunakan status nonaktif/arsip atau *soft delete* agar histori nilai & laporan tetap utuh. |
| **BR-08** | **Sinkronisasi Otomatis Status Approved** | Begitu pendaftaran disetujui Superadmin, siswa otomatis muncul pada **Daftar Siswa** milik Guru, kelas otomatis muncul di **Kelas Saya**, dan seluruh jadwal kelas tersebut otomatis tampil di **Jadwal Tari** Siswa tanpa input ulang. |

---

## 7. Rancangan Data Konseptual (ERD)

### 7.1 Diagram Relasi Entitas

```mermaid
erDiagram
    USERS ||--o| STUDENT_PROFILES : "has (role=student)"
    USERS ||--o| TEACHER_PROFILES : "has (role=teacher)"
    CATEGORIES ||--o{ DANCE_CLASSES : "categorizes"
    USERS ||--o{ DANCE_CLASSES : "teaches (teacher_id)"
    DANCE_CLASSES ||--o{ SCHEDULES : "has"
    USERS ||--o{ ENROLLMENTS : "submits (student_id)"
    DANCE_CLASSES ||--o{ ENROLLMENTS : "receives"
    USERS ||--o{ ENROLLMENTS : "verifies (verified_by)"
    ENROLLMENTS ||--o{ ASSESSMENTS : "evaluated_in"
    USERS ||--o{ ASSESSMENTS : "created_by / updated_by"

    USERS {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        enum role "superadmin, teacher, student"
        boolean is_active
        timestamp created_at
    }

    STUDENT_PROFILES {
        bigint id PK
        bigint user_id FK
        date date_of_birth
        text address
        string avatar_path
    }

    TEACHER_PROFILES {
        bigint id PK
        bigint user_id FK
        string specialization
        text bio
        boolean can_input_grades
        string avatar_path
    }

    CATEGORIES {
        bigint id PK
        string name UK "Kids, Teen, Adult"
        string slug UK
        string age_range
        text description
        boolean is_active
    }

    DANCE_CLASSES {
        bigint id PK
        bigint category_id FK
        bigint teacher_id FK
        string name
        text description
        int capacity
        enum status "open, closed, archived"
    }

    SCHEDULES {
        bigint id PK
        bigint dance_class_id FK
        enum day_of_week "Senin..Minggu"
        time start_time
        time end_time
        string period
        string room
    }

    ENROLLMENTS {
        bigint id PK
        bigint student_id FK
        bigint dance_class_id FK
        enum status "pending, approved, rejected"
        text student_note
        text rejection_reason
        bigint verified_by FK
        timestamp verified_at
        timestamp created_at
    }

    ASSESSMENTS {
        bigint id PK
        bigint enrollment_id FK
        string period
        date assessment_date
        decimal score "0-100 (nullable jika evaluasi saja)"
        string grade "A, B, C, D"
        text evaluation_notes
        text progress_notes
        bigint created_by FK
        bigint updated_by FK
    }

    SYSTEM_SETTINGS {
        bigint id PK
        string key UK
        text value
        timestamp updated_at
    }
```

### 7.2 Catatan Desain Relasi
- Menghubungkan `ASSESSMENTS` ke `ENROLLMENTS` (yang mengikat `student_id` + `dance_class_id` dengan status `approved`) menjamin bahwa hanya siswa yang resmi terdaftar di kelas tersebut yang bisa diberi evaluasi/nilai, sekaligus mendukung lebih dari satu sesi penilaian/periode dalam satu kelas untuk melihat perkembangan kemampuan tari dari waktu ke waktu.

---

## 8. Kebutuhan Non-Fungsional (NFR)

1. **Keamanan (Security):**
   - Password di-hash menggunakan `bcrypt`/`argon2` bawaan Laravel.
   - Proteksi CSRF aktif pada seluruh form `POST`/`PUT`/`PATCH`/`DELETE`.
   - Middleware role (`role:superadmin`, `role:teacher`, `role:student`) dan Authorization Policy di sisi server untuk mencegah akses ilegal antar role maupun antar pengguna.
   - Validasi input ketat menggunakan Laravel `FormRequest` (mencegah SQL Injection & XSS).
2. **Usabilitas & UI/UX:**
   - Tampilan responsif untuk desktop, tablet, dan mobile (Tailwind CSS v4).
   - Konsistensi visual untuk status badge (`Pending` = Amber/Kuning, `Approved` = Emerald/Hijau, `Rejected` = Rose/Merah).
   - Pesan feedback jelas (*flash message* sukses/error) dan konfirmasi dialog sebelum aksi destruktif (hapus data, reject pendaftaran, nonaktifkan akun).
   - Tabel manajemen dilengkapi pencarian, filter, dan pagination.
3. **Performa & Maintainability:**
   - Gunakan *eager loading* (`with(...)`) pada daftar kelas, jadwal, pendaftaran, dan nilai untuk menghindari *N+1 query problem*.
   - Kode mengikuti standar Laravel (`Pint`) dengan pemisahan tanggung jawab jelas (Controller, FormRequest, Policy, Service jika ada logika transaksi kompleks seperti verifikasi kuota & validasi bentrok jadwal).
4. **Pengujian (Quality Assurance):**
   - Dilengkapi Feature Test menggunakan **Pest** minimal untuk skenario kritikal:
     - Registrasi & Login redirect per role.
     - Proteksi RBAC antar role.
     - Pengajuan pendaftaran, validasi duplikat, verifikasi `Approve`/`Reject`, dan proteksi kuota penuh.
     - Validasi bentrok jadwal (ruangan & guru).
     - Kebijakan hak akses input nilai Guru (aktif vs nonaktif) & koreksi nilai Superadmin.

---

## 9. Roadmap Implementasi & Milestone (Rencana Kerja PM)

| Fase | Fokus Pekerjaan | Deliverable Utama | Kriteria Selesai (DoD) |
| :--- | :--- | :--- | :--- |
| **Fase 1: Foundation & Master Data** | Migrasi DB, Model, Seeder (Superadmin, Kategori Kids/Teen/Adult, Pengaturan default), Auth Multi-Role, Layout Panel per Role, Manajemen Kategori, Guru, Siswa, Kelas, dan Jadwal. | Superadmin bisa login dan menyiapkan seluruh master data operasional + deteksi bentrok jadwal berjalan. | Migrasi & seeder bersih; CRUD master data lulus uji fungsional & validasi. |
| **Fase 2: Akuisisi & Pendaftaran End-to-End** | Landing Page publik, Registrasi Siswa, Katalog & Detail Kelas Siswa, Pengajuan Pendaftaran, Manajemen & Verifikasi Pendaftaran Superadmin (`Approve`/`Reject`), menu Kelas Saya & Jadwal Tari Siswa. | Alur lengkap dari Guest → Daftar → Ajukan Kelas → Approve Admin → Kelas & Jadwal tampil di Siswa. | Kuota penuh & duplikat tertolak otomatis; status sinkron real-time di database. |
| **Fase 3: Operasional Guru & Penilaian** | Dashboard Guru, Kelas Saya, Detail Kelas, Daftar Siswa, Jadwal Mengajar, Evaluasi & Input Nilai Guru (dengan kontrol hak akses), Manajemen Nilai & Koreksi Superadmin, halaman Nilai & Evaluasi Siswa, Profil Saya semua role. | Siklus pembelajaran & penilaian berjalan penuh antara Guru, Superadmin, dan Siswa. | Policy isolasi data kelas guru teruji; toggle hak akses input nilai berfungsi di UI & server. |
| **Fase 4: Dashboard Analitik, Laporan & QA** | Dashboard statistik lengkap per role, modul Laporan Rekapitulasi (5 laporan + filter + Print/Export CSV), Pengaturan Sistem, uji end-to-end (Pest), dan final polishing UI. | Aplikasi siap rilis v1.0 sesuai seluruh poin di `summary.md`. | Semua test Pest hijau; checklist acceptance criteria seluruh role terpenuhi 100%. |

---

## 10. Checklist Kesesuaian dengan `summary.md`

- [x] **Siswa (15 langkah & 6 menu):** Landing Page, Registrasi (nama, email, no. telp, tanggal lahir, password), Login, Dashboard, Kategori (`Kids`, `Teen`, `Adult`), Daftar Kelas, Detail Kelas (deskripsi, guru, kapasitas, jadwal), Pendaftaran, Status (`Pending`/`Approved`/`Rejected`), Kelas Saya, Jadwal Tari, Pembelajaran, Nilai & Evaluasi, Profil Saya, Logout.
- [x] **Guru (11 langkah & 6 menu):** Login (akun dari Superadmin), Dashboard, Kelas Saya, Detail Kelas, Daftar Siswa, Jadwal Mengajar, Pembelajaran, Evaluasi Siswa, Input Nilai (opsional sesuai hak akses), Profil Saya, Logout.
- [x] **Superadmin (14 langkah & 10 menu):** Login, Dashboard statistik, Manajemen Siswa, Manajemen Guru, Manajemen Kategori, Manajemen Kelas, Penentuan Guru, Manajemen Jadwal (hari, jam, periode, ruangan), Manajemen Pendaftaran, Verifikasi (`Approve`/`Reject`), Manajemen Nilai (lihat, tambah, ubah, koreksi), Laporan, Pengaturan Sistem, Logout.
