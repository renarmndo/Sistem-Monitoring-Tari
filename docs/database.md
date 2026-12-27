# Database Architecture & Schema Specification (`database.md`)
# Sistem Monitoring Akademi Tari

| Atribut | Detail |
| :--- | :--- |
| **Produk** | Sistem Monitoring Akademi Tari |
| **Versi Dokumen** | 1.0 (Database Blueprint & Engineering Reference) |
| **Peran Penyusun** | Database Engineer |
| **Referensi Utama** | `docs/summary.md`, `docs/prd.md`, `docs/design.md` |
| **Target RDBMS** | MySQL 8.0+ (`InnoDB`, `utf8mb4_unicode_ci`) — Kompatibel 100% dengan SQLite `:memory:` (Pest Testing) |
| **ORM & Migration** | Laravel 13 Eloquent & Schema Builder |

---

## 1. Prinsip Arsitektur Database

Rancangan basis data ini disusun untuk menjamin **integritas data jangka panjang**, **performa kueri yang konsisten**, dan **kompatibilitas lintas-engine** (MySQL 8 untuk lokal/produksi dan SQLite untuk *automated testing* Pest):

1. **Normalisasi 3NF + Isolasi Profil Berbasis Peran:**
   - Autentikasi dan identitas inti seluruh aktor (`superadmin`, `teacher`, `student`) dipusatkan pada satu tabel `users`.
   - Atribut spesifik peran dipisahkan ke tabel ekstensi 1:1 (`student_profiles` dan `teacher_profiles`) agar tabel `users` tetap ramping dan tidak dipenuhi kolom `NULL` yang tidak relevan antar role.
2. **String Enum Portable (Anti-Rigiditas Native SQL `ENUM`):**
   - Kolom status dan role disimpan sebagai `VARCHAR` terindeks yang dipetakan ke **PHP Backed Enums** di layer Laravel (`UserRole`, `ClassStatus`, `EnrollmentStatus`). Pendekatan ini menghindari *table-locking `ALTER TABLE`* di MySQL saat status bertambah dan menjamin perilaku identik pada SQLite.
3. **ISO-8601 Numeric Day untuk Jadwal:**
   - Kolom `day_of_week` pada `schedules` disimpan sebagai integer `1`–`7` (`1 = Senin`, ..., `7 = Minggu`) agar pengurutan kronologis (`ORDER BY day_of_week, start_time`) akurat dan efisien di index.
4. **Proteksi Integritas di Level Database + Transaksi:**
   - Seluruh relasi ditegakkan lewat *Foreign Key Constraints* dengan kebijakan `ON DELETE RESTRICT` pada data master yang memiliki transaksi, sehingga histori pendaftaran dan nilai tidak pernah hilang akibat penghapusan tidak sengaja.
   - Anti-duplikasi pendaftaran aktif (`pending`/`approved`) dengan izin daftar ulang jika `rejected` ditegakkan langsung di level indeks database menggunakan pola **`active_lock_key`** (unik untuk non-NULL, mengizinkan banyak `NULL` baik di MySQL maupun SQLite).
5. **Audit Trail & Soft Deletes Terukur:**
   - Entitas master (`users`, `categories`, `dance_classes`) menggunakan `softDeletes()` agar laporan historis tetap utuh.
   - Tabel transaksi kritis (`enrollments`, `assessments`, `system_settings`) mencatat aktor penanggung jawab (`verified_by`, `created_by`, `updated_by`).

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o| STUDENT_PROFILES : "1:1 (role=student)"
    USERS ||--o| TEACHER_PROFILES : "1:1 (role=teacher)"
    CATEGORIES ||--o{ DANCE_CLASSES : "1:N categorizes"
    USERS ||--o{ DANCE_CLASSES : "1:N teaches (teacher_id)"
    DANCE_CLASSES ||--o{ SCHEDULES : "1:N scheduled_at"
    USERS ||--o{ ENROLLMENTS : "1:N submits (student_id)"
    DANCE_CLASSES ||--o{ ENROLLMENTS : "1:N receives"
    USERS ||--o{ ENROLLMENTS : "1:N verifies (verified_by)"
    ENROLLMENTS ||--o{ ASSESSMENTS : "1:N evaluated_in"
    USERS ||--o{ ASSESSMENTS : "1:N creates (created_by)"
    USERS ||--o{ ASSESSMENTS : "1:N updates (updated_by)"
    USERS ||--o{ SYSTEM_SETTINGS : "1:N updates (updated_by)"

    USERS {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        string role "superadmin|teacher|student"
        boolean is_active
        string avatar_path
        timestamp email_verified_at
        string remember_token
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    STUDENT_PROFILES {
        bigint id PK
        bigint user_id FK_UK
        date date_of_birth
        text address
        timestamp created_at
        timestamp updated_at
    }

    TEACHER_PROFILES {
        bigint id PK
        bigint user_id FK_UK
        string specialization
        text bio
        boolean can_input_grades
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        string name UK
        string slug UK
        string age_range
        text description
        boolean is_active
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    DANCE_CLASSES {
        bigint id PK
        bigint category_id FK
        bigint teacher_id FK
        string name
        string slug UK
        text description
        unsigned_smallint capacity
        string status "open|closed|archived"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    SCHEDULES {
        bigint id PK
        bigint dance_class_id FK
        unsigned_tinyint day_of_week "1=Senin..7=Minggu"
        time start_time
        time end_time
        string period
        string room
        timestamp created_at
        timestamp updated_at
    }

    ENROLLMENTS {
        bigint id PK
        bigint student_id FK
        bigint dance_class_id FK
        string status "pending|approved|rejected"
        string active_lock_key UK "student_id:class_id or NULL"
        text student_note
        text rejection_reason
        bigint verified_by FK
        timestamp verified_at
        timestamp created_at
        timestamp updated_at
    }

    ASSESSMENTS {
        bigint id PK
        bigint enrollment_id FK
        string period
        date assessment_date
        decimal score "5,2 (0.00-100.00)"
        string grade "A|B|C|D"
        text evaluation_notes
        text progress_notes
        bigint created_by FK
        bigint updated_by FK
        timestamp created_at
        timestamp updated_at
    }

    SYSTEM_SETTINGS {
        bigint id PK
        string key UK
        text value
        string group "academy|operational|policy"
        string type "string|text|boolean|image"
        bigint updated_by FK
        timestamp created_at
        timestamp updated_at
    }
```

---

## 3. Spesifikasi Detail Skema Tabel (Data Dictionary)

### 3.1 `users` (Ekstensi Tabel Bawaan Laravel)
Menyimpan seluruh akun login untuk 3 role (`superadmin`, `teacher`, `student`).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | Identitas unik pengguna. |
| `name` | `string(120)` | No | - | `INDEX` | Nama lengkap pengguna. |
| `email` | `string(150)` | No | - | `UNIQUE` | Kredensial login utama. |
| `phone` | `string(25)` | Yes | `NULL` | - | Nomor telepon/WhatsApp (wajib saat registrasi siswa). |
| `password` | `string(255)` | No | - | - | Hash bcrypt/argon2. |
| `role` | `string(20)` | No | `'student'` | `INDEX` (`role, is_active`) | Nilai: `superadmin`, `teacher`, `student`. |
| `is_active` | `boolean()` | No | `true` | `INDEX` (`role, is_active`) | `false` memblokir proses login tanpa menghapus data. |
| `avatar_path` | `string(255)` | Yes | `NULL` | - | Path relatif foto profil di storage. |
| `email_verified_at` | `timestamp()` | Yes | `NULL` | - | Bawaan Laravel. |
| `remember_token` | `rememberToken()` | Yes | `NULL` | - | Bawaan Laravel. |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp audit standar. |
| `deleted_at` | `softDeletes()` | Yes | `NULL` | `INDEX` | Soft delete untuk menjaga integritas laporan historis. |

> **Catatan Email & Soft Delete:** Jika Superadmin menonaktifkan akun, utamakan mengubah `is_active = false` agar akun tetap mudah dikelola tanpa bentrok constraint `UNIQUE(email)`.

---

### 3.2 `student_profiles`
Menyimpan atribut demografis khusus untuk user dengan `role = 'student'` (relasi 1:1).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID profil siswa. |
| `user_id` | `foreignId()` | No | - | `UNIQUE`, `FK -> users.id (ON DELETE CASCADE)` | Menjamin 1 user maksimal punya 1 profil siswa. |
| `date_of_birth` | `date()` | No | - | `INDEX` | Tanggal lahir siswa (wajib saat registrasi). |
| `address` | `text()` | Yes | `NULL` | - | Alamat domisili siswa (opsional di Profil Saya). |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp standar. |

---

### 3.3 `teacher_profiles`
Menyimpan profil profesional dan konfigurasi hak akses penilaian per guru (`role = 'teacher'`, relasi 1:1).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID profil guru. |
| `user_id` | `foreignId()` | No | - | `UNIQUE`, `FK -> users.id (ON DELETE CASCADE)` | Menjamin 1 user maksimal punya 1 profil guru. |
| `specialization` | `string(120)` | Yes | `NULL` | - | Keahlian tari (misal: *Ballet Klasik*, *Hip-Hop*, *Tari Tradisional*). |
| `bio` | `text()` | Yes | `NULL` | - | Ringkasan pengalaman mengajar (tampil di Detail Kelas). |
| `can_input_grades` | `boolean()` | No | `true` | `INDEX` | Hak akses spesifik guru untuk input/edit nilai (bekerja bersama setting global `allow_teacher_grading`). |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp standar. |

---

### 3.4 `categories`
Menyimpan kategori kelompok kelas tari (default seeder: `Kids`, `Teen`, `Adult`).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID kategori. |
| `name` | `string(80)` | No | - | `UNIQUE` | Nama kategori (misal: `Kids`, `Teen`, `Adult`). |
| `slug` | `string(100)` | No | - | `UNIQUE` | Identifier URL ramah SEO/filter (`kids`, `teen`, `adult`). |
| `age_range` | `string(50)` | Yes | `NULL` | - | Informasi rentang usia (misal: `5–12 tahun`). |
| `description` | `text()` | Yes | `NULL` | - | Penjelasan singkat program kategori (tampil di Landing Page). |
| `is_active` | `boolean()` | No | `true` | `INDEX` | Menentukan apakah kategori tampil di katalog & dropdown kelas baru. |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp standar. |
| `deleted_at` | `softDeletes()` | Yes | `NULL` | `INDEX` | Soft delete proteksi relasi. |

---

### 3.5 `dance_classes`
Menyimpan master kelas tari, kapasitas kuota, kategori, serta penentuan guru pengajar (`teacher_id`).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID kelas tari. |
| `category_id` | `foreignId()` | No | - | `FK -> categories.id (ON DELETE RESTRICT)`, `INDEX` | Kategori kelas (`Kids`/`Teen`/`Adult`). |
| `teacher_id` | `foreignId()` | No | - | `FK -> users.id (ON DELETE RESTRICT)`, `INDEX` | Guru penanggung jawab kelas (wajib user ber-role `teacher`). |
| `name` | `string(150)` | No | - | `INDEX` | Nama kelas (misal: `Ballet Kids Pemula`). |
| `slug` | `string(180)` | No | - | `UNIQUE` | Slug unik untuk route detail kelas. |
| `description` | `text()` | No | - | - | Deskripsi materi, tujuan pembelajaran, dan perlengkapan kelas. |
| `capacity` | `unsignedSmallInteger()` | No | `15` | - | Kapasitas maksimal siswa `approved` (nilai >= 1). |
| `status` | `string(20)` | No | `'open'` | `INDEX` (`status, category_id`) | Nilai: `open` (dibuka), `closed` (ditutup), `archived` (arsip). |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp standar. |
| `deleted_at` | `softDeletes()` | Yes | `NULL` | `INDEX` | Soft delete proteksi riwayat enrollment. |

---

### 3.6 `schedules`
Menyimpan jadwal pembelajaran kelas (hari, jam mulai–selesai, periode, dan ruangan). Satu kelas dapat memiliki satu atau lebih jadwal per minggu.

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID jadwal. |
| `dance_class_id` | `foreignId()` | No | - | `FK -> dance_classes.id (ON DELETE CASCADE)`, `INDEX` | Kelas pemilik jadwal. |
| `day_of_week` | `unsignedTinyInteger()` | No | - | `INDEX` (composite) | `1 = Senin`, `2 = Selasa`, `3 = Rabu`, `4 = Kamis`, `5 = Jumat`, `6 = Sabtu`, `7 = Minggu`. |
| `start_time` | `time()` | No | - | `INDEX` (composite) | Jam mulai sesi (format `HH:MM:SS`). |
| `end_time` | `time()` | No | - | - | Jam selesai sesi (wajib `end_time > start_time`). |
| `period` | `string(80)` | No | - | `INDEX` (composite) | Periode/semester aktif (misal: `Semester Ganjil 2026/2027`). |
| `room` | `string(80)` | No | - | `INDEX` (composite) | Nama ruang studio (misal: `Studio A`, `Studio B`). |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp standar. |

**Composite Index Kunci pada `schedules`:**
- `idx_schedules_room_conflict (period, day_of_week, room, start_time, end_time)` — mempercepat validasi bentrok ruangan & laporan jadwal.
- `idx_schedules_class_day (dance_class_id, day_of_week, start_time)` — mempercepat tampilan Jadwal Tari Siswa & Jadwal Mengajar Guru.

---

### 3.7 `enrollments`
Tabel transaksi inti yang menghubungkan Siswa dengan Kelas Tari sekaligus melacak siklus verifikasi pendaftaran (`pending`, `approved`, `rejected`).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID pendaftaran. |
| `student_id` | `foreignId()` | No | - | `FK -> users.id (ON DELETE RESTRICT)`, `INDEX` | User siswa yang mendaftar. |
| `dance_class_id` | `foreignId()` | No | - | `FK -> dance_classes.id (ON DELETE RESTRICT)`, `INDEX` | Kelas yang dipilih. |
| `status` | `string(20)` | No | `'pending'` | `INDEX` (`dance_class_id, status`) | Nilai: `pending`, `approved`, `rejected`. |
| `active_lock_key` | `string(100)` | Yes | `NULL` | `UNIQUE` | **Kunci Anti-Duplikasi (BR-02):** diisi `"{student_id}:{dance_class_id}"` saat `pending`/`approved`, dan diubah menjadi `NULL` saat `rejected` agar siswa bisa daftar ulang. |
| `student_note` | `text()` | Yes | `NULL` | - | Catatan opsional siswa saat mengajukan pendaftaran. |
| `rejection_reason` | `text()` | Yes | `NULL` | - | Alasan penolakan dari Superadmin (diisi saat `status = rejected`). |
| `verified_by` | `foreignId()` | Yes | `NULL` | `FK -> users.id (ON DELETE SET NULL)` | ID Superadmin yang melakukan approve/reject. |
| `verified_at` | `timestamp()` | Yes | `NULL` | - | Waktu keputusan verifikasi dicatat. |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | `INDEX` (`created_at`) | Tanggal pengajuan & pembaruan. |

**Composite Index Kunci pada `enrollments`:**
- `idx_enrollments_class_status (dance_class_id, status)` — menghitung jumlah siswa `approved` (sisa kuota) dan Daftar Siswa per kelas guru secara instan.
- `idx_enrollments_student_status (student_id, status)` — menampilkan menu **Kelas Saya** dan **Status Pendaftaran** siswa.
- `idx_enrollments_status_created (status, created_at)` — menampilkan antrean verifikasi `Pending` di Dashboard Superadmin.

---

### 3.8 `assessments`
Menyimpan riwayat nilai numerik, predikat, catatan evaluasi, dan perkembangan kemampuan tari siswa per keikutsertaan kelas (`enrollment`).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID penilaian/evaluasi. |
| `enrollment_id` | `foreignId()` | No | - | `FK -> enrollments.id (ON DELETE RESTRICT)`, `INDEX` | Menjamin penilaian hanya untuk siswa yang resmi terdaftar (`status = approved`). |
| `period` | `string(80)` | No | - | `INDEX` | Periode penilaian (misal: `Semester Ganjil 2026/2027` / `Evaluasi Bulan 1`). |
| `assessment_date` | `date()` | No | - | `INDEX` | Tanggal pelaksanaan/input penilaian. |
| `score` | `decimal(5, 2)` | Yes | `NULL` | - | Nilai numerik `0.00` s.d. `100.00`. *Nullable* untuk mengakomodasi kasus Guru hanya mengisi catatan evaluasi saat hak akses input nilai dinonaktifkan. |
| `grade` | `string(2)` | Yes | `NULL` | - | Predikat otomatis dari `score`: `A` (`>=85`), `B` (`75–84.99`), `C` (`60–74.99`), `D` (`<60`). |
| `evaluation_notes` | `text()` | Yes | `NULL` | - | Catatan evaluasi kemampuan tari dari Guru/Superadmin. |
| `progress_notes` | `text()` | Yes | `NULL` | - | Ringkasan perkembangan dan rekomendasi latihan berikutnya. |
| `created_by` | `foreignId()` | No | - | `FK -> users.id (ON DELETE RESTRICT)` | Aktor (Guru/Superadmin) yang pertama kali membuat catatan. |
| `updated_by` | `foreignId()` | Yes | `NULL` | `FK -> users.id (ON DELETE SET NULL)` | Aktor terakhir yang mengubah/mengoreksi nilai (audit trail koreksi Superadmin). |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp pembuatan & koreksi terakhir. |

**Composite Index Kunci pada `assessments`:**
- `idx_assessments_enrollment_date (enrollment_id, assessment_date)` — menampilkan grafik/riwayat kronologis perkembangan siswa di menu **Nilai dan Evaluasi**.
- `idx_assessments_period (period, assessment_date)` — mempercepat filter & rekap **Laporan Nilai**.

---

### 3.9 `system_settings`
Menyimpan konfigurasi sistem global berbasis *key-value* yang dikelola Superadmin (digunakan di Landing Page, header laporan, default periode, dan saklar kebijakan sistem).

| Kolom | Tipe Laravel / SQL | Null | Default | Constraint / Index | Keterangan |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id` | `id()` / `BIGINT UNSIGNED` | No | Auto | `PRIMARY KEY` | ID setting. |
| `key` | `string(100)` | No | - | `UNIQUE` | Kunci unik setting (lihat daftar key pada Bagian 7.2). |
| `value` | `text()` | Yes | `NULL` | - | Nilai konfigurasi (string/boolean `'1'`/`'0'`/path logo). |
| `group` | `string(40)` | No | `'academy'` | `INDEX` | Pengelompokan kartu UI: `academy`, `operational`, `policy`. |
| `type` | `string(20)` | No | `'string'` | - | Petunjuk casting & render input: `string`, `text`, `boolean`, `image`. |
| `updated_by` | `foreignId()` | Yes | `NULL` | `FK -> users.id (ON DELETE SET NULL)` | Superadmin terakhir yang mengubah pengaturan. |
| `created_at` / `updated_at` | `timestamps()` | Yes | - | - | Timestamp standar. |

---

### 3.10 Tabel Sistem Bawaan Laravel (Dipertahankan)
Sudah tersedia di `database/migrations/` dan tidak perlu dimodifikasi strukturnya:
- `password_reset_tokens` — token reset password.
- `sessions` — penyimpanan session database (`SESSION_DRIVER=database`).
- `cache` & `cache_locks` — cache sistem (termasuk caching `system_settings` agar tidak query ulang di setiap request).
- `jobs`, `job_batches`, `failed_jobs` — antrean background job Laravel.

---

## 4. Matriks Relasi & Kebijakan Integritas Referensial

### 4.1 Kebijakan Foreign Key (`ON DELETE` & `ON UPDATE`)

| Tabel Anak (Child) | Kolom FK | Tabel Induk (Parent) | Kardinalitas | `ON DELETE` | Alasan Rekayasa Database |
| :--- | :--- | :--- | :---: | :---: | :--- |
| `student_profiles` | `user_id` | `users.id` | 1 : 1 | `CASCADE` | Profil tidak memiliki arti tanpa akun user induknya. |
| `teacher_profiles` | `user_id` | `users.id` | 1 : 1 | `CASCADE` | Profil guru melekat langsung pada akun user guru. |
| `dance_classes` | `category_id` | `categories.id` | N : 1 | `RESTRICT` | Cegah penghapusan permanen kategori yang masih dipakai kelas (BR-07). |
| `dance_classes` | `teacher_id` | `users.id` | N : 1 | `RESTRICT` | Cegah penghapusan guru yang masih mengampu kelas (harus reassign dulu). |
| `schedules` | `dance_class_id` | `dance_classes.id` | N : 1 | `CASCADE` | Jadwal hanya milik kelas terkait; ikut terhapus jika kelas benar-benar di-purge. |
| `enrollments` | `student_id` | `users.id` | N : 1 | `RESTRICT` | Lindungi riwayat pendaftaran & laporan siswa dari kehilangan data. |
| `enrollments` | `dance_class_id` | `dance_classes.id` | N : 1 | `RESTRICT` | Lindungi daftar siswa terdaftar dan laporan kelas. |
| `enrollments` | `verified_by` | `users.id` | N : 1 | `SET NULL` | Jika akun admin lama di-purge, histori verifikasi pendaftaran tetap utuh. |
| `assessments` | `enrollment_id` | `enrollments.id` | N : 1 | `RESTRICT` | Riwayat nilai tidak boleh terhapus diam-diam tanpa konfirmasi eksplisit. |
| `assessments` | `created_by` | `users.id` | N : 1 | `RESTRICT` | Mempertahankan jejak penilai asli. |
| `assessments` | `updated_by` | `users.id` | N : 1 | `SET NULL` | Audit opsional pengoreksi terakhir. |
| `system_settings` | `updated_by` | `users.id` | N : 1 | `SET NULL` | Konfigurasi tetap bertahan meski akun admin pengubah dihapus. |

*(Semua FK menggunakan default `ON UPDATE RESTRICT` karena seluruh PK adalah surrogate `BIGINT AUTO_INCREMENT` yang tidak pernah berubah).*

### 4.2 Pemetaan Relasi Eloquent (Panduan Backend)

| Model | Relasi Eloquent yang Didefinisikan |
| :--- | :--- |
| **`User`** | `studentProfile()` (`hasOne`), `teacherProfile()` (`hasOne`), `taughtClasses()` (`hasMany` via `teacher_id`), `enrollments()` (`hasMany` via `student_id`), `verifiedEnrollments()` (`hasMany` via `verified_by`). |
| **`StudentProfile`** | `user()` (`belongsTo`). |
| **`TeacherProfile`** | `user()` (`belongsTo`). |
| **`Category`** | `danceClasses()` (`hasMany`). |
| **`DanceClass`** | `category()` (`belongsTo`), `teacher()` (`belongsTo` `User` via `teacher_id`), `schedules()` (`hasMany`), `enrollments()` (`hasMany`), `approvedEnrollments()` (`hasMany` scope `status = approved`), `students()` (`belongsToMany` `User` through `enrollments`). |
| **`Schedule`** | `danceClass()` (`belongsTo`). |
| **`Enrollment`** | `student()` (`belongsTo` `User` via `student_id`), `danceClass()` (`belongsTo`), `verifier()` (`belongsTo` `User` via `verified_by`), `assessments()` (`hasMany`). |
| **`Assessment`** | `enrollment()` (`belongsTo`), `creator()` (`belongsTo` `User` via `created_by`), `updater()` (`belongsTo` `User` via `updated_by`). |
| **`SystemSetting`** | `updater()` (`belongsTo` `User` via `updated_by`). |

---

## 5. Penegakan Aturan Bisnis, Transaksi & Konkurensi

Bagian ini menjadi acuan wajib bagi layer Service/Controller agar tidak terjadi *race condition* atau anomali data.

### 5.1 Verifikasi Pendaftaran & Proteksi Kuota (BR-01)
Ketika Superadmin menyetujui pendaftaran (`Approve`), gunakan *pessimistic row locking* pada baris `dance_classes` di dalam transaksi database agar dua admin yang menekan `Approve` secara bersamaan tidak bisa melampaui `capacity`:

```sql
-- Alur transaksional (dieksekusi via DB::transaction di Laravel)
-- 1. Kunci baris kelas target
SELECT id, capacity, status FROM dance_classes WHERE id = ? FOR UPDATE;

-- 2. Hitung siswa approved saat ini
SELECT COUNT(*) FROM enrollments WHERE dance_class_id = ? AND status = 'approved';

-- 3. Jika approved_count < capacity:
UPDATE enrollments
SET status = 'approved', verified_by = ?, verified_at = NOW(), updated_at = NOW()
WHERE id = ? AND status = 'pending';
```

### 5.2 Anti-Duplikasi Pendaftaran Aktif & Izin Daftar Ulang (BR-02)
- Saat Siswa mengajukan pendaftaran baru:
  - Set `status = 'pending'` dan `active_lock_key = "{student_id}:{dance_class_id}"`.
  - Jika siswa sudah memiliki pendaftaran `pending` atau `approved` di kelas yang sama, `UNIQUE INDEX` pada `active_lock_key` menjamin database menolak insert ganda meski terjadi *double-click* atau *concurrent request*.
- Saat Superadmin menolak pendaftaran (`Reject`):
  - Set `status = 'rejected'`, isi `rejection_reason`, dan **ubah `active_lock_key = NULL`**.
  - Karena `UNIQUE` mengizinkan beberapa `NULL`, siswa kini dapat mengajukan pendaftaran ulang (record `enrollments` baru dengan `active_lock_key` baru) sementara riwayat penolakan sebelumnya tetap tersimpan utuh.

### 5.3 Validasi Bentrok Jadwal — Ruangan & Guru (BR-03)
Sebelum `INSERT` atau `UPDATE` pada tabel `schedules`, sistem wajib memeriksa dua kondisi bentrok menggunakan aturan irisan waktu standar (`existing.start_time < new_end AND existing.end_time > new_start`):

1. **Bentrok Ruangan:**
   ```sql
   SELECT s.id, dc.name AS class_name
   FROM schedules s
   JOIN dance_classes dc ON dc.id = s.dance_class_id
   WHERE s.period = :period
     AND s.day_of_week = :day_of_week
     AND LOWER(TRIM(s.room)) = LOWER(TRIM(:room))
     AND s.start_time < :new_end_time
     AND s.end_time > :new_start_time
     AND (:ignore_schedule_id IS NULL OR s.id != :ignore_schedule_id)
     AND dc.deleted_at IS NULL
   LIMIT 1;
   ```
2. **Bentrok Guru Pengajar:**
   ```sql
   SELECT s.id, dc.name AS class_name
   FROM schedules s
   JOIN dance_classes dc ON dc.id = s.dance_class_id
   WHERE s.period = :period
     AND s.day_of_week = :day_of_week
     AND dc.teacher_id = :target_class_teacher_id
     AND s.start_time < :new_end_time
     AND s.end_time > :new_start_time
     AND (:ignore_schedule_id IS NULL OR s.id != :ignore_schedule_id)
     AND dc.deleted_at IS NULL
   LIMIT 1;
   ```
> **Catatan Penting saat Mengganti Guru di `dance_classes`:** Ketika Superadmin mengubah `teacher_id` pada kelas yang sudah memiliki jadwal, lakukan juga pengecekan bentrok terhadap seluruh jadwal kelas tersebut agar guru pengganti tidak bentrok dengan jadwal kelas lain yang sudah ia ampu.

### 5.4 Aturan Penilaian & Integrasi Hak Akses (BR-04 & BR-05)
- `assessments` hanya boleh dibuat untuk `enrollment` dengan `status = 'approved'`.
- Jika `score` diisi, `grade` dihitung otomatis dan konsisten di backend sebelum simpan:
  - `score >= 85` → `'A'`
  - `score >= 75` → `'B'`
  - `score >= 60` → `'C'`
  - `score < 60` → `'D'`
- Jika `score` bernilai `NULL` (misal Guru hanya mengisi evaluasi perkembangan saat izin input nilai nonaktif), maka `grade = NULL`.

---

## 6. Strategi Indexing & Pencegahan N+1 Query

### 6.1 Ringkasan Index Penting & Pola Akses

| Tabel | Index | Melayani Fitur / Kueri |
| :--- | :--- | :--- |
| `users` | `(role, is_active)` | KPI Dashboard Superadmin, filter Manajemen Siswa/Guru, dropdown pilih guru. |
| `dance_classes` | `(status, category_id)` | Katalog kelas Landing Page & Daftar Kelas Siswa per kategori. |
| `dance_classes` | `(teacher_id)` | Menu Kelas Saya & Dashboard Guru. |
| `schedules` | `(period, day_of_week, room, start_time, end_time)` | Validasi bentrok ruangan & Laporan Jadwal per periode. |
| `schedules` | `(dance_class_id, day_of_week, start_time)` | Jadwal Tari Siswa & Jadwal Mengajar Guru. |
| `enrollments` | `UNIQUE(active_lock_key)` | Pencegahan duplikat pendaftaran aktif secara atomik. |
| `enrollments` | `(dance_class_id, status)` | Hitung sisa kuota kelas (`withCount`) & Daftar Siswa per kelas. |
| `enrollments` | `(student_id, status)` | Kelas Saya, Jadwal Tari, dan Status Pendaftaran Siswa. |
| `enrollments` | `(status, created_at)` | Antrean verifikasi `Pending` Superadmin. |
| `assessments` | `(enrollment_id, assessment_date)` | Riwayat Nilai & Evaluasi Siswa. |
| `assessments` | `(period, assessment_date)` | Filter & Laporan Nilai Superadmin. |

### 6.2 Pedoman Query & Caching di Laravel
- **Eager Loading Wajib:**
  - Daftar Kelas: `DanceClass::with(['category', 'teacher', 'schedules'])->withCount(['approvedEnrollments'])`
  - Manajemen Pendaftaran: `Enrollment::with(['student.studentProfile', 'danceClass.category', 'verifier'])`
  - Manajemen Nilai: `Assessment::with(['enrollment.student', 'enrollment.danceClass', 'creator', 'updater'])`
- **Caching `system_settings`:** Bungkus pembacaan `system_settings` dalam cache (`Cache::rememberForever('system_settings', ...)`), dan invalidate (`Cache::forget('system_settings')`) setiap kali Superadmin menyimpan halaman **Pengaturan Sistem**.

---

## 7. Urutan Migrasi & Data Seeder Standar

### 7.1 Urutan Eksekusi Migrasi (Anti-Error Dependensi FK)

1. `0001_01_01_000000_create_users_table.php` *(existing)*
2. `0001_01_01_000001_create_cache_table.php` *(existing)*
3. `0001_01_01_000002_create_jobs_table.php` *(existing)*
4. `xxxx_add_role_and_status_columns_to_users_table.php` *(tambah `phone`, `role`, `is_active`, `avatar_path`, `deleted_at` + index)*
5. `xxxx_create_student_profiles_table.php` *(dependensi: `users`)*
6. `xxxx_create_teacher_profiles_table.php` *(dependensi: `users`)*
7. `xxxx_create_categories_table.php`
8. `xxxx_create_dance_classes_table.php` *(dependensi: `categories`, `users`)*
9. `xxxx_create_schedules_table.php` *(dependensi: `dance_classes`)*
10. `xxxx_create_enrollments_table.php` *(dependensi: `users`, `dance_classes`)*
11. `xxxx_create_assessments_table.php` *(dependensi: `enrollments`, `users`)*
12. `xxxx_create_system_settings_table.php` *(dependensi: `users`)*

### 7.2 Rencana Data Seeder Wajib (`DatabaseSeeder`)

1. **Akun Superadmin Awal (`SuperadminSeeder`):**
   - `name`: `Superadmin Akademi`
   - `email`: `admin@akademitari.test`
   - `role`: `superadmin`, `is_active`: `true`
   - `password`: di-hash (password dev default terdokumentasi di README/seeder untuk diganti di produksi).
2. **Kategori Default (`CategorySeeder`):**
   - `Kids` (`slug: kids`, `age_range: 5–12 tahun`, `is_active: true`)
   - `Teen` (`slug: teen`, `age_range: 13–17 tahun`, `is_active: true`)
   - `Adult` (`slug: adult`, `age_range: 18+ tahun`, `is_active: true`)
3. **Pengaturan Sistem Default (`SystemSettingSeeder`):**

| `key` | `group` | `type` | Nilai Default |
| :--- | :--- | :--- | :--- |
| `academy_name` | `academy` | `string` | `Akademi Tari Nusantara` |
| `academy_tagline` | `academy` | `string` | `Pembelajaran & Monitoring Kemampuan Tari Terstruktur` |
| `academy_description` | `academy` | `text` | Deskripsi singkat akademi untuk Landing Page. |
| `academy_address` | `academy` | `text` | Alamat studio akademi. |
| `academy_email` | `academy` | `string` | `info@akademitari.test` |
| `academy_phone` | `academy` | `string` | `0812-0000-0000` |
| `academy_hours` | `academy` | `string` | `Senin – Sabtu, 08:00 – 20:00` |
| `academy_logo` | `academy` | `image` | `NULL` |
| `active_period` | `operational` | `string` | `Semester Ganjil 2026/2027` |
| `allow_teacher_grading` | `policy` | `boolean` | `'1'` *(aktif default, dapat dimatikan Superadmin)* |
| `allow_student_registration` | `policy` | `boolean` | `'1'` *(registrasi publik dibuka)* |

4. **Demo Data Seeder Opsional (`DemoDataSeeder` — non-produksi):**
   - 2–3 Guru dummy, 5–10 Siswa dummy, 3–6 Kelas across `Kids`/`Teen`/`Adult`, jadwal tidak bentrok, contoh pendaftaran `pending`/`approved`/`rejected`, dan contoh nilai/evaluasi untuk mempercepat QA end-to-end.

---

## 8. Checklist Verifikasi Database Engineer

Sebelum masuk tahap implementasi fitur atau rilis:
- [ ] `php artisan migrate:fresh --seed` berjalan bersih tanpa error di **MySQL 8** dan **SQLite `:memory:`**.
- [ ] `php artisan migrate:rollback` berjalan bersih penuh tanpa error urutan Foreign Key.
- [ ] Seluruh relasi `RESTRICT` diuji gagal secara aman ketika mencoba *hard-delete* data induk yang masih dipakai (dan aplikasi mengarahkan ke *soft-delete*/arsip).
- [ ] Constraint `UNIQUE(active_lock_key)` teruji menolak pendaftaran duplikat `pending`/`approved` dan mengizinkan pendaftaran ulang setelah `rejected` (`active_lock_key = NULL`).
- [ ] Transaksi `Approve` teruji tidak dapat melampaui `dance_classes.capacity`.
- [ ] Query deteksi bentrok jadwal teruji untuk kedua kasus: bentrok ruangan dan bentrok guru (termasuk saat edit jadwal sendiri tidak dianggap bentrok dengan dirinya sendiri).
