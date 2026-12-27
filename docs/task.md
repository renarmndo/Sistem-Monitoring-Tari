# Implementation Task Plan (`task.md`)
# Sistem Monitoring Akademi Tari

| Atribut | Detail |
| :--- | :--- |
| **Versi Dokumen** | 1.0 (Execution Plan) |
| **Sumber Acuan** | `docs/summary.md`, `docs/prd.md`, `docs/design.md`, `docs/database.md` |
| **Stack** | Laravel 13 (PHP 8.3+), Blade, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 8, Alpine.js, MySQL 8 (dev) / SQLite `:memory:` (test), Pest 5 |
| **Kondisi Awal Repo** | Skeleton Laravel bersih: hanya `User` model, migrasi bawaan (`users`, `cache`, `jobs`), `welcome.blade.php`, `routes/web.php` default. |

---

## 0. Cara Agent Menggunakan Dokumen Ini (WAJIB DIBACA)

1. **Kerjakan berurutan per Fase.** Setiap fase bergantung pada fase sebelumnya. Jangan lompat fase kecuali diminta user.
2. **Sebelum mengerjakan sebuah task**, buka bagian dokumen acuan yang disebut di baris `Acuan` task tersebut (misal `prd.md §5.2`, `design.md §7`, `database.md §3.7`). Dokumen acuan adalah sumber kebenaran; `task.md` adalah urutan eksekusinya.
3. **Setelah satu task selesai**, ubah checkbox `[ ]` menjadi `[x]` di file ini, lalu jalankan verifikasi yang disebut di bagian `Verifikasi`.
4. **Definition of Done (DoD) setiap task:**
   - Kode berjalan tanpa error (`php artisan route:list` & halaman terkait bisa dibuka).
   - Test Pest yang ditulis di task tersebut hijau: `php artisan test`.
   - Format kode rapi: `vendor/bin/pint --dirty`.
   - Tidak melanggar aturan UI di `design.md` (lihat Bagian 2 file ini).
5. **Jangan mengubah keputusan desain/DB secara diam-diam.** Jika menemukan konflik antar dokumen, prioritas: `database.md` (struktur data) > `prd.md` (perilaku bisnis) > `design.md` (tampilan). Catat keputusan baru di Bagian 14 (*Decision Log*).
6. **Bahasa:** Seluruh teks UI dalam **Bahasa Indonesia**, *sentence case*. Nama kode (kelas, kolom, route) dalam **Bahasa Inggris**.

---

## 1. Konvensi Teknis Global

### 1.1 Struktur Folder Target

```text
app/
├── Enums/                      UserRole, ClassStatus, EnrollmentStatus, DayOfWeek, Grade
├── Http/
│   ├── Controllers/
│   │   ├── Auth/               LoginController, RegisterController, LogoutController
│   │   ├── PublicController    (landing page & katalog publik)
│   │   ├── Admin/              DashboardController, StudentController, TeacherController,
│   │   │                       CategoryController, DanceClassController, ScheduleController,
│   │   │                       EnrollmentController, AssessmentController, ReportController,
│   │   │                       SettingController
│   │   ├── Teacher/            DashboardController, ClassController, ScheduleController,
│   │   │                       StudentController, AssessmentController
│   │   ├── Student/            DashboardController, ClassCatalogController, EnrollmentController,
│   │   │                       MyClassController, ScheduleController, AssessmentController
│   │   └── ProfileController   (dipakai bersama 3 role)
│   ├── Middleware/EnsureUserHasRole.php
│   └── Requests/               (FormRequest per aksi: Admin/*, Teacher/*, Student/*, Auth/*)
├── Models/                     User, StudentProfile, TeacherProfile, Category, DanceClass,
│                               Schedule, Enrollment, Assessment, SystemSetting
├── Policies/                   DanceClassPolicy, EnrollmentPolicy, AssessmentPolicy
├── Services/                   EnrollmentService, ScheduleConflictService, GradeCalculator,
│                               SettingService
└── Support/helpers (opsional)
resources/views/
├── components/                 (Blade components UI — lihat Fase 3)
├── layouts/                    app.blade.php (panel), guest.blade.php (auth), public.blade.php
├── public/                     landing.blade.php
├── auth/                       login.blade.php, register.blade.php
├── admin/ teacher/ student/    (view per modul)
└── profile/                    edit.blade.php
```

### 1.2 Konvensi Route & Penamaan

| Area | Prefix URL | Prefix Nama Route | Middleware |
| :--- | :--- | :--- | :--- |
| Publik | `/` | `public.*` | `web` |
| Auth | `/login`, `/register`, `/logout` | `login`, `register`, `logout` | `guest` (kecuali logout: `auth`) |
| Superadmin | `/admin` | `admin.*` | `auth`, `active`, `role:superadmin` |
| Guru | `/teacher` | `teacher.*` | `auth`, `active`, `role:teacher` |
| Siswa | `/student` | `student.*` | `auth`, `active`, `role:student` |
| Profil (semua role) | `/profile` | `profile.*` | `auth`, `active` |

### 1.3 Konvensi Kode
- Validasi selalu lewat **FormRequest**, bukan `$request->validate()` di controller.
- Logika bisnis bertransaksi (approve, bentrok jadwal, nilai) **wajib** berada di `app/Services/*`, controller hanya orkestrasi.
- Otorisasi data milik user lain (guru ke kelas orang lain, siswa ke data siswa lain) wajib lewat **Policy** → respons `403`.
- Status & role selalu memakai **PHP Backed Enum** (`$casts`), jangan string mentah di controller/view.
- Setiap list memakai **eager loading** sesuai `database.md §6.2` dan **pagination** 10/halaman.
- Flash message memakai key session `success` / `error` (dirender oleh komponen toast).

---

## 2. Aturan UI yang Wajib Dipatuhi di Setiap Halaman (Ringkasan `design.md`)

| Aturan | Implementasi Wajib |
| :--- | :--- |
| Warna brand | `#7A1C40` (primary), hover `#5E1531`, tint `#FDF2F6`, canvas `#F7F7F8`, border `#E4E4E7`, teks `#18181B` / `#52525B` / `#71717A`. Didefinisikan sebagai token di `@theme` (Fase 3). |
| Font | `Instrument Sans`; angka pakai `tabular-nums`. |
| Sidebar | `fixed`, lebar `w-60`; `<nav>` **`px-2 py-2.5`**, item **`px-2.5 py-2`**, `space-y-0.5`, `rounded-md`. Active: `bg-brand-tint text-brand font-medium`. |
| Topbar | `sticky top-0 h-14 border-b`, kiri: hamburger + breadcrumb, kanan: user menu (nama + role). Tanpa search palsu / lonceng notifikasi. |
| Hamburger | Desktop: collapse/expand sidebar (simpan di `localStorage`). `<1024px`: drawer + backdrop. |
| Navigasi mundur | **Hanya breadcrumb** `Home > Menu > Detail`. **DILARANG** tombol `Kembali` / `← Kembali` / `Kembali ->`. Form boleh punya tombol `Batal`. |
| Ikon | Hanya: hamburger, tutup modal `×`, kaca pembesar di search, ikon mono sidebar. **Tidak ada** ikon di KPI card, judul, badge, tombol aksi, kolom aksi tabel. |
| Tombol | Selalu `<x-button>`; varian `primary/secondary/success/danger/ghost`, ukuran `sm h-8`, `md h-9`, `lg h-10`. Footer form/modal: `[Batal] [Aksi utama]` rata kanan. Label kata kerja spesifik. |
| Modal vs halaman | Ikuti matriks `design.md §7.1`. Error validasi di dalam modal → modal terbuka kembali dengan old input. |
| Badge status | `pending` kuning, `approved` hijau, `rejected` merah, netral abu — radius `rounded` (4px), tanpa ikon. |

---

## 3. Fase 0 — Persiapan Proyek

- [x] **T0.1 — Verifikasi environment**
  - Jalankan `php -v` (≥ 8.3), `composer -V`, `node -v`, `npm -v`.
  - Pastikan database MySQL `sistem_monitoring_tari` ada (lihat `.env`). Jika belum, buat database tersebut.
  - Ubah `.env`: `APP_NAME="Akademi Tari"`, `APP_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`. Sinkronkan `.env.example`.
  - Ubah `config/app.php` `timezone` ke `Asia/Jakarta`.
  - **Verifikasi:** `php artisan about` tanpa error, `php artisan migrate:status` terkoneksi.

- [x] **T0.2 — Install dependency frontend**
  - `npm install` lalu `npm install alpinejs` (jika gagal di sandbox karena jaringan, jalankan ulang dengan izin jaringan).
  - Di `resources/js/app.js`: import Alpine, daftarkan `window.Alpine = Alpine; Alpine.start();`.
  - **Verifikasi:** `npm run build` sukses.

- [x] **T0.3 — Bahasa validasi Indonesia**
  - Buat `lang/id/validation.php` (pesan validasi bahasa Indonesia untuk rule yang dipakai: `required`, `email`, `unique`, `min`, `max`, `confirmed`, `date`, `before`, `after`, `numeric`, `between`, `integer`, `exists`, `in`, `image`) + array `attributes` (misal `date_of_birth` → `tanggal lahir`, `start_time` → `jam mulai`).
  - Buat `lang/id/auth.php` (`failed` → "Email atau password tidak sesuai.").
  - **Verifikasi:** error validasi tampil dalam bahasa Indonesia.

---

## 4. Fase 1 — Fondasi Database (Acuan: `database.md` §1–§7)

- [x] **T1.1 — Enum PHP** (`app/Enums/`)
  - `UserRole`: `Superadmin='superadmin'`, `Teacher='teacher'`, `Student='student'` + method `label()` (`Superadmin`, `Guru`, `Siswa`) dan `dashboardRoute()` (`admin.dashboard` / `teacher.dashboard` / `student.dashboard`).
  - `ClassStatus`: `Open='open'`, `Closed='closed'`, `Archived='archived'` + `label()` (`Dibuka`, `Ditutup`, `Arsip`) + `badgeVariant()`.
  - `EnrollmentStatus`: `Pending`, `Approved`, `Rejected` + `label()` (`Menunggu`, `Disetujui`, `Ditolak`) + `badgeVariant()` (`warning`, `success`, `danger`).
  - `DayOfWeek` (int `1..7`): `label()` → `Senin`..`Minggu`.
  - `Grade`: `A`, `B`, `C`, `D` + `label()` (`Sangat Baik`, `Baik`, `Cukup`, `Perlu Bimbingan`) + static `fromScore(?float): ?self` (aturan `database.md §5.4`).

- [x] **T1.2 — Migrasi** (urutan persis `database.md §7.1`)
  1. `add_role_and_status_columns_to_users_table`: `name` → panjang tetap boleh; tambah `phone` (string 25, nullable), `role` (string 20, default `student`), `is_active` (bool, default true), `avatar_path` (nullable), `softDeletes()`, index `(role, is_active)`, index `name`.
  2. `create_student_profiles_table` (`user_id` unique FK cascade, `date_of_birth` date index, `address` text nullable).
  3. `create_teacher_profiles_table` (`user_id` unique FK cascade, `specialization`, `bio`, `can_input_grades` default true + index).
  4. `create_categories_table` (`name` unique 80, `slug` unique 100, `age_range`, `description`, `is_active`, softDeletes).
  5. `create_dance_classes_table` (`category_id` FK restrict, `teacher_id` FK→users restrict, `name`, `slug` unique, `description`, `capacity` unsignedSmallInteger default 15, `status` string 20 default `open`, index `(status, category_id)`, softDeletes).
  6. `create_schedules_table` (`dance_class_id` FK cascade, `day_of_week` unsignedTinyInteger, `start_time` time, `end_time` time, `period` 80, `room` 80, index `idx_schedules_room_conflict` & `idx_schedules_class_day`).
  7. `create_enrollments_table` (`student_id` FK restrict, `dance_class_id` FK restrict, `status` default `pending`, `active_lock_key` string 100 nullable **unique**, `student_note`, `rejection_reason`, `verified_by` FK nullOnDelete, `verified_at`, index `(dance_class_id,status)`, `(student_id,status)`, `(status,created_at)`).
  8. `create_assessments_table` (`enrollment_id` FK restrict, `period`, `assessment_date`, `score` decimal(5,2) nullable, `grade` string 2 nullable, `evaluation_notes`, `progress_notes`, `created_by` FK restrict, `updated_by` FK nullOnDelete, index `(enrollment_id, assessment_date)`, `(period, assessment_date)`).
  9. `create_system_settings_table` (`key` unique 100, `value` text nullable, `group` 40 default `academy` index, `type` 20 default `string`, `updated_by` FK nullOnDelete).
  - Semua `down()` harus bisa rollback bersih.
  - **Verifikasi:** `php artisan migrate:fresh` dan `php artisan migrate:rollback` sukses di MySQL.

- [x] **T1.3 — Model Eloquent & relasi** (acuan `database.md §4.2`)
  - `User`: fillable baru, `casts` (`role` → `UserRole`, `is_active` → bool, `password` → hashed), `SoftDeletes`, relasi `studentProfile`, `teacherProfile`, `taughtClasses`, `enrollments`, helper `isSuperadmin()`, `isTeacher()`, `isStudent()`, scope `role(UserRole)`, `active()`.
  - `DanceClass`: `SoftDeletes`, cast `status` → `ClassStatus`, relasi `category`, `teacher`, `schedules` (order by `day_of_week`, `start_time`), `enrollments`, `approvedEnrollments`, `students` (`belongsToMany` via `enrollments` dengan `wherePivot('status','approved')`). Accessor `remaining_capacity` (butuh `approved_enrollments_count`), method `isOpenForEnrollment()`. Auto-slug unik saat `creating`/`updating` nama.
  - `Category`: `SoftDeletes`, auto-slug, relasi `danceClasses`, scope `active()`.
  - `Schedule`: cast `day_of_week` → `DayOfWeek`, accessor `time_range` (`"09:00 - 10:30"`).
  - `Enrollment`: cast `status` → `EnrollmentStatus`, `verified_at` datetime, relasi `student`, `danceClass`, `verifier`, `assessments`; scope `pending()`, `approved()`, `rejected()`.
  - `Assessment`: cast `score` decimal:2, `grade` → `Grade`, `assessment_date` date; relasi `enrollment`, `creator`, `updater`.
  - `StudentProfile`, `TeacherProfile` (cast `can_input_grades` bool, `date_of_birth` date), `SystemSetting`.

- [x] **T1.4 — Factories**
  - Update `UserFactory` dengan state `superadmin()`, `teacher()` (auto-buat `teacherProfile`), `student()` (auto-buat `studentProfile`), `inactive()`.
  - Buat factory: `CategoryFactory`, `DanceClassFactory` (state `open/closed/archived`, `capacity(n)`), `ScheduleFactory`, `EnrollmentFactory` (state `pending/approved/rejected` yang mengisi `active_lock_key` dengan benar), `AssessmentFactory`.

- [x] **T1.5 — Seeders** (acuan `database.md §7.2`)
  - `SuperadminSeeder`: `admin@akademitari.test` / password `password` (catat di README sebagai kredensial dev).
  - `CategorySeeder`: `Kids` (5–12 tahun), `Teen` (13–17 tahun), `Adult` (18+ tahun).
  - `SystemSettingSeeder`: 11 key default sesuai tabel `database.md §7.2`.
  - `DemoDataSeeder` (hanya jika `app()->isLocal()`): 3 guru (`guru1@akademitari.test` dst.), 8 siswa (`siswa1@akademitari.test` dst.), 6 kelas lintas kategori, jadwal **tidak bentrok**, campuran enrollment pending/approved/rejected, contoh assessment. Semua password `password`.
  - `DatabaseSeeder` memanggil semuanya berurutan; gunakan `updateOrCreate` agar idempoten.
  - **Verifikasi:** `php artisan migrate:fresh --seed` sukses dua kali berturut-turut.

- [x] **T1.6 — Test fondasi DB** (`tests/Feature/Database/`)
  - Set `tests/Pest.php` agar Feature test memakai `RefreshDatabase`.
  - Test: unique `active_lock_key` menolak insert duplikat; dua record `NULL` diizinkan; `Grade::fromScore` (84.99→B, 85→A, 59.99→D, null→null); hard delete `Category` yang punya kelas gagal (FK restrict).
  - **Verifikasi:** `php artisan test` hijau (SQLite `:memory:`).

---

## 5. Fase 2 — Autentikasi & RBAC (Acuan: `prd.md` §2, §5.1 F-PUB-02/03)

- [x] **T2.1 — Middleware role & status aktif**
  - `EnsureUserHasRole` (`role:superadmin,teacher`) → `abort(403)` jika tidak cocok.
  - `EnsureUserIsActive` (`active`) → jika `is_active=false`: logout, invalidate session, redirect `/login` dengan error "Akun Anda sedang dinonaktifkan. Hubungi administrator."
  - Daftarkan alias di `bootstrap/app.php` → `$middleware->alias([...])`. Atur `redirectGuestsTo('/login')` dan `redirectUsersTo(fn) => dashboard sesuai role`.

- [x] **T2.2 — Login & logout**
  - `GET/POST /login` (`LoginController`), FormRequest `LoginRequest` (email, password, remember) + rate limit 5x/menit per email+IP.
  - Tolak user `is_active=false` dengan pesan di atas. Setelah sukses: `session()->regenerate()` lalu redirect ke `UserRole::dashboardRoute()`.
  - `POST /logout`: logout, invalidate, regenerate token, redirect `/`.

- [x] **T2.3 — Registrasi siswa**
  - `GET/POST /register`; jika setting `allow_student_registration = '0'` → tampilkan pesan "Registrasi siswa sedang ditutup" dan form tidak dirender (POST → 403).
  - Field: `name` (max 100), `email` (unique), `phone` (regex 10–15 digit), `date_of_birth` (date, before:today), `password` (min 8, confirmed).
  - Dalam `DB::transaction`: buat `User` role `student` + `StudentProfile`.
  - Redirect ke `/login` dengan flash `success`: "Registrasi berhasil, silakan login menggunakan akun Anda." (**tidak** auto-login, sesuai PRD).

- [x] **T2.4 — Kerangka route per role**
  - Tulis grup route di `routes/web.php` sesuai Bagian 1.2 dengan placeholder dashboard (view sederhana) untuk ketiga role, agar redirect pasca-login bisa diuji.

- [x] **T2.5 — Test auth** (`tests/Feature/Auth/`)
  - Registrasi sukses membuat user+profil & redirect login; email duplikat ditolak; registrasi ditutup → 403.
  - Login tiap role redirect ke dashboard yang benar; user nonaktif ditolak; kredensial salah → error.
  - Siswa akses `/admin/dashboard` → 403; guru akses `/student/dashboard` → 403; guest → redirect `/login`.

---

## 6. Fase 3 — Fondasi UI & Design System (Acuan: `design.md` §2–§7)

- [x] **T3.1 — Design tokens Tailwind v4** (`resources/css/app.css`)
  - Tambahkan di `@theme`: `--color-brand: #7A1C40; --color-brand-hover: #5E1531; --color-brand-tint: #FDF2F6; --color-canvas: #F7F7F8; --color-line: #E4E4E7; --color-line-strong: #D4D4D8; --color-ink: #18181B; --color-ink-2: #52525B; --color-ink-3: #71717A;` + warna status (`warning`, `success`, `danger`, `neutral` — text/bg/border sesuai `design.md §2.1`).
  - Load font `Instrument Sans` (Bunny Fonts / `@fontsource`) di layout.
  - Tambahkan style `@media print` global: sembunyikan `[data-print-hide]` (sidebar, topbar, filter, tombol).
  - Tambahkan `[x-cloak]{display:none}`.

- [x] **T3.2 — Komponen Blade dasar** (`resources/views/components/`)
  | Komponen | Spesifikasi singkat |
  | :--- | :--- |
  | `button` | props `variant` (`primary`/`secondary`/`success`/`danger`/`danger-outline`/`ghost`), `size` (`sm`/`md`/`lg`), `type`, `href` (render `<a>` jika ada). Focus ring brand, disabled `opacity-50`. |
  | `badge` | props `variant` (`warning`/`success`/`danger`/`neutral`/`brand`), `rounded` 4px, teks `text-xs`, tanpa ikon. |
  | `card` | `bg-white border border-line rounded-lg`; slot `header` (judul H2 + slot aksi), body `p-4`/`p-5`. |
  | `kpi-card` | props `label`, `value`, `hint` — tanpa ikon, angka `text-2xl tabular-nums`. |
  | `page-header` | props `title`, `description` (opsional), slot `actions` (kanan). |
  | `breadcrumb` | prop `items` = array `[['label'=>'Home','url'=>...], ..., ['label'=>'Aktif']]`, separator `>`, versi ringkas di mobile. |
  | `table` | wrapper `overflow-x-auto`, slot `head`, `body`, `footer` (pagination). Thead `bg-[#FAFAFA] text-xs`. |
  | `empty-state` | props `message`, slot `action` opsional. |
  | `form.input`, `form.select`, `form.textarea`, `form.date`, `form.time`, `form.toggle`, `form.label`, `form.error` | Label di atas, `*` merah jika `required`, tinggi `h-9`, error border merah + pesan di bawah, auto `old()` value. |
  | `filter-bar` | `<form method="GET">` berisi search (dengan ikon kaca pembesar) + slot select + tombol ghost `Reset` (hanya muncul jika ada query aktif). |
  | `modal` | Alpine; props `name`, `title`, `maxWidth` (`md`/`lg`), slot body & `footer`. Buka via `$dispatch('open-modal','nama')`, tutup `Esc`/backdrop/`×`. Prop `show` untuk auto-buka saat ada error validasi (`$errors->hasBag('namaBag')`). |
  | `confirm-modal` | Turunan modal: judul, pesan, `action` URL, `method` (`DELETE`/`PATCH`/`POST`), label & varian tombol konfirmasi. Fokus awal ke `Batal`. |
  | `toast` | Membaca `session('success')`/`session('error')`, posisi `fixed top-16 right-4`, aksen `border-l-4`, auto-dismiss 4 detik. |
  | `pagination` | Override view pagination Laravel (`php artisan vendor:publish --tag=laravel-pagination`) dengan gaya `design.md §6.3` + teks "Menampilkan x–y dari z data". |
  | `icon` | SVG inline Lucide terbatas: `menu`, `x`, `search`, `chevron-down`, dan ikon sidebar (`layout-dashboard`, `users`, `graduation-cap`, `tags`, `book-open`, `calendar`, `clipboard-check`, `star`, `file-text`, `settings`, `user`, `log-out`). `stroke-width 1.75`. |

- [x] **T3.3 — Layout panel `layouts/app.blade.php`** (App Shell)
  - Props/slot: `title`, `breadcrumbs`, konten.
  - **Sidebar** fixed `w-60` sesuai Bagian 2; brand header `h-14 px-3` (nama akademi dari setting); menu dirender dari konfigurasi per role (`config/navigation.php` atau `App\Support\Navigation::for($user)`), item aktif via `request()->routeIs(...)`. Superadmin memakai label grup (*Utama, Pengguna, Akademik, Operasional*). Menu `Manajemen Pendaftaran` menampilkan counter pending (teks polos). Bagian bawah: `Profil Saya` & `Keluar` (form POST).
  - **Topbar** sticky `h-14`: hamburger, divider, `<x-breadcrumb>`, user menu dropdown (nama + label role → `Profil Saya`, `Keluar`).
  - **Hamburger (Alpine)**: state `sidebarOpen` (desktop, persist `localStorage`) & `mobileOpen` (drawer + backdrop `bg-zinc-900/40`). Konten `lg:pl-60` ↔ `lg:pl-0`, transisi 200ms.
  - Main: `bg-canvas min-h-screen px-4 py-5 lg:px-6`, render `<x-toast>`.

- [x] **T3.4 — Layout `guest` (auth) & `public` (landing)**
  - `guest`: canvas, kartu `max-w-md`, breadcrumb ringan di atas kartu (`Home > Masuk`).
  - `public`: navbar sticky `h-16` (nama akademi, anchor `Program`, `Daftar Kelas`, `Tentang`, tombol `Masuk`/`Daftar Siswa` atau `Dashboard` jika login), footer dari setting.

- [x] **T3.5 — Halaman login & register final** (`design.md §8.1 B`) memakai layout `guest` & komponen form.

- [x] **T3.6 — Halaman contoh styleguide (dev only)**
  - Route `/dev/ui` (hanya `app()->isLocal()`) menampilkan semua komponen untuk QA visual. Hapus/disable sebelum rilis.
  - **Verifikasi Fase 3:** cek manual desktop & mobile: sidebar padding rapat, hamburger collapse + drawer, breadcrumb tampil, tidak ada tombol "Kembali".

---

## 7. Fase 4 — Superadmin: Master Data (Acuan: `prd.md` §5.4 F-ADM-02..06, `design.md` §8.4)

> Semua halaman di fase ini memakai layout `app`, breadcrumb `Home > Manajemen X`, `page-header` dengan tombol primary di kanan, `filter-bar`, `table`, pagination, dan aksi baris berupa **tombol teks** `sm`.

- [x] **T4.1 — Manajemen Kategori** (`/admin/categories`, **modal-based**)
  - Index: tabel Nama, Rentang Usia, Jumlah Kelas (`withCount`), Status (badge), Aksi (`Edit`, `Hapus`).
  - `Tambah Kategori` & `Edit` → **form modal `max-w-lg`** (error bag `category`, modal auto-buka kembali saat gagal validasi; untuk edit, simpan `editing_id` di old input).
  - `Hapus` → `confirm-modal`; jika kategori punya kelas → tolak dengan flash error "Kategori masih digunakan oleh N kelas." (BR-07).

- [x] **T4.2 — Manajemen Guru** (`/admin/teachers`, halaman penuh untuk create/edit)
  - Index: Nama, Email, Telepon, Jumlah Kelas, Izin Input Nilai (badge `Diizinkan`/`Nonaktif`), Status Akun, Aksi (`Edit`, `Reset Password`, `Nonaktifkan/Aktifkan`).
  - Create/Edit (`max-w-2xl`): nama, email, telepon, spesialisasi, bio, password awal (create saja), status aktif, toggle `can_input_grades`. Transaksi: `User(role=teacher)` + `TeacherProfile`.
  - `Reset Password` → form modal `max-w-md` (password + konfirmasi).
  - `Nonaktifkan` → confirm modal (ubah `is_active`). Hapus permanen tidak disediakan jika guru mengampu kelas; tampilkan alasan.

- [x] **T4.3 — Manajemen Siswa** (`/admin/students`)
  - Index: Nama, Email, Telepon, Tanggal Lahir, Kelas Aktif (count approved), Status, Aksi (`Detail`, `Edit`, `Nonaktifkan`).
  - Create/Edit halaman penuh (`max-w-2xl`) termasuk field profil siswa.
  - Detail (`Home > Manajemen Siswa > {Nama}`): biodata + 3 section: Kelas Diikuti, Riwayat Pendaftaran, Riwayat Nilai.
  - Reset password via modal; nonaktif via confirm modal.

- [x] **T4.4 — Manajemen Kelas** (`/admin/classes`, halaman penuh create/edit)
  - Filter: kategori, guru, status, search. Tabel: Nama, Kategori, Guru, Kapasitas (`terisi / maks`, tabular-nums), Status, Aksi (`Edit`, `Arsipkan`).
  - Form: nama, kategori (hanya aktif), guru (hanya teacher aktif), deskripsi, kapasitas (min 1), status.
  - Validasi: kapasitas tidak boleh < jumlah approved saat ini.
  - Jika `teacher_id` diubah dan kelas punya jadwal → panggil `ScheduleConflictService::checkTeacherForClass()`; jika bentrok tolak dengan pesan spesifik.
  - Arsipkan → confirm modal (`status=archived`). Hard delete hanya jika tidak ada enrollment.

- [x] **T4.5 — `ScheduleConflictService` + Manajemen Jadwal** (`/admin/schedules`, **modal-based**)
  - Service: `findRoomConflict(array $data, ?int $ignoreId)` & `findTeacherConflict(int $teacherId, array $data, ?int $ignoreId)` memakai query persis `database.md §5.3` (perbandingan ruangan case-insensitive & trim). Return schedule bentrok (dengan kelas) atau `null`.
  - FormRequest `ScheduleRequest`: `dance_class_id` exists, `day_of_week` 1–7, `start_time`/`end_time` `date_format:H:i`, `end_time` after `start_time`, `period` default dari setting `active_period`, `room` required. Validasi bentrok di `after()` hook → pesan: "Bentrok ruangan: Studio A sudah dipakai kelas Ballet Kids pada Senin 09:00 - 10:30." / "Bentrok guru: Budi sudah mengajar kelas X pada ...".
  - Index: filter periode/hari/kelas/ruangan; tabel Hari, Jam, Kelas, Guru, Ruangan, Periode, Aksi (`Edit` modal, `Hapus` confirm). Urut `day_of_week, start_time`.
  - **Test** (`tests/Feature/Admin/ScheduleConflictTest.php`): bentrok ruangan, bentrok guru, jam bersinggungan tepat di batas (10:30 selesai vs 10:30 mulai → **tidak** bentrok), edit diri sendiri tidak bentrok, periode berbeda tidak bentrok.

- [x] **T4.6 — Test master data**: CRUD kategori/kelas/guru/siswa happy-path; proteksi hapus kategori terpakai; kapasitas < approved ditolak; non-admin → 403.

---

## 8. Fase 5 — Publik & Siswa: Katalog dan Pendaftaran (Acuan: `prd.md` §4, §5.1, §5.2 F-STU-02/03, `design.md` §8.1, §8.2)

- [x] **T5.1 — `SettingService`**
  - `get(key, default)`, `bool(key)`, `all()`, `update(array, User $by)`; cache `Cache::rememberForever('system_settings')`, invalidate saat update. Share `academy_name` dll. ke semua view via `View::composer` di `AppServiceProvider`.

- [x] **T5.2 — Landing page** (`/`, ganti `welcome`)
  - Section: hero 2 kolom (headline, sub-copy, CTA `Daftar Sekarang` + `Jelajahi Kelas`), kategori Kids/Teen/Adult (nama, usia, deskripsi, jumlah kelas terbuka), katalog kelas unggulan (maks 6, status `open`), tentang & footer dari setting.
  - Filter kategori via query `?category=kids` (anchor ke section katalog). Tidak ada gradient dekoratif / ikon acak.

- [x] **T5.3 — Katalog kelas siswa** (`/student/classes`, `Home > Daftar Kelas`)
  - Pill kategori (`Semua`, kategori aktif), search nama kelas/guru. Grid kartu: nama, badge kategori, guru, ringkasan jadwal, kuota `terisi / kapasitas`, status (`Dibuka`/`Penuh`/`Ditutup`), tombol `Lihat Detail`.
  - Header punya link `Status Pendaftaran` + counter pending.
  - Query: `DanceClass::with(['category','teacher','schedules'])->withCount('approvedEnrollments')`, hanya `open`/`closed` (bukan `archived`).

- [x] **T5.4 — Detail kelas siswa** (`/student/classes/{class:slug}`, `Home > Daftar Kelas > {Nama}`)
  - Kiri: deskripsi, kategori, profil guru (spesialisasi, bio), tabel jadwal. Kanan: action card (sisa kuota, status) + tombol `Ajukan Pendaftaran` atau badge pengganti (`Menunggu Verifikasi` / `Sudah Terdaftar` / `Kuota Penuh` / `Pendaftaran Ditutup`).
  - Tombol membuka **modal `max-w-md`** ringkasan kelas + textarea `Catatan untuk admin` (opsional, max 500) + `[Batal] [Kirim Pendaftaran]`.

- [x] **T5.5 — `EnrollmentService::submit(User $student, DanceClass $class, ?string $note)`**
  - Validasi: kelas `open`, belum penuh, tidak ada pending/approved aktif (cek query + andalkan unique `active_lock_key`; tangkap `UniqueConstraintViolationException` → pesan "Anda sudah memiliki pendaftaran aktif di kelas ini.").
  - Simpan `status=pending`, `active_lock_key="{student_id}:{class_id}"`. Flash: "Pendaftaran untuk kelas X berhasil dikirim dan menunggu verifikasi."

- [x] **T5.6 — Status pendaftaran siswa** (`/student/enrollments`, `Home > Daftar Kelas > Status Pendaftaran`)
  - Tabel: Kelas, Kategori, Tanggal Pengajuan, Status (badge), Keterangan. Untuk `rejected`: ringkasan alasan + tombol `Lihat Alasan` (detail modal) + tombol `Daftar Ulang` (membuka modal pendaftaran yang sama) jika kelas masih bisa didaftar.

- [x] **T5.7 — Test**: submit sukses; duplikat pending/approved ditolak; daftar ulang setelah rejected sukses; kelas penuh/ditutup ditolak; siswa tidak bisa lihat enrollment siswa lain.

---

## 9. Fase 6 — Superadmin: Verifikasi Pendaftaran (Acuan: `prd.md` F-ADM-07, `database.md` §5.1–5.2)

- [x] **T6.1 — `EnrollmentService::approve(Enrollment $e, User $admin)`**
  - `DB::transaction` + `DanceClass::lockForUpdate()->find()`; hitung approved; jika `>= capacity` → lempar `DomainException("Kapasitas kelas sudah penuh, tidak dapat menyetujui pendaftaran ini.")`.
  - Hanya dari status `pending`. Set `approved`, `verified_by`, `verified_at`.

- [x] **T6.2 — `EnrollmentService::reject(Enrollment $e, User $admin, string $reason)`**
  - Hanya dari `pending`. Set `rejected`, `rejection_reason`, `active_lock_key = null`, `verified_by`, `verified_at`.

- [x] **T6.3 — Halaman Manajemen Pendaftaran** (`/admin/enrollments`)
  - Tab status `Semua / Menunggu / Disetujui / Ditolak` (query `?status=`), filter kelas, search siswa. Default tab: `Menunggu`.
  - Tabel: Tanggal, Siswa, Kelas & Kategori, Sisa Kuota, Status, Aksi.
  - `pending`: `Setujui` → confirm modal (tampilkan sisa kuota aktual, tombol varian `success` "Setujui Pendaftaran"); `Tolak` → form modal (textarea alasan wajib, min 5, tombol `danger` "Tolak Pendaftaran").
  - `approved/rejected`: `Detail` → detail modal (verifikator, waktu, alasan).

- [x] **T6.4 — Test**: approve sukses & muncul di kelas; approve saat penuh gagal; reject mengosongkan `active_lock_key`; approve/reject enrollment non-pending gagal; aksi oleh non-admin 403.

---

## 10. Fase 7 — Siswa: Kelas Saya & Jadwal (Acuan: `prd.md` F-STU-04/05, BR-08)

- [x] **T7.1 — Kelas Saya** (`/student/my-classes`): daftar kelas dengan enrollment `approved` (kartu: kelas, kategori, guru, jadwal ringkas, link `Jadwal` & `Nilai` terfilter kelas). Empty state + tombol `Lihat Daftar Kelas`.
- [x] **T7.2 — Jadwal Tari** (`/student/schedules`): seluruh jadwal kelas approved, filter kelas & periode, dikelompokkan per hari (`Senin`..`Minggu`, urut jam). Kolom: jam, kelas, guru, ruangan, periode.
- [x] **T7.3 — Test**: kelas pending/rejected tidak muncul; setelah approve otomatis muncul di Kelas Saya & Jadwal (BR-08).

---

## 11. Fase 8 — Panel Guru (Acuan: `prd.md` §5.3, `design.md` §8.3)

- [x] **T8.1 — `DanceClassPolicy::viewAsTeacher`**: guru hanya kelas dengan `teacher_id = auth id`.
- [x] **T8.2 — Kelas Saya guru** (`/teacher/classes`): tabel Nama Kelas, Kategori, Siswa/Kapasitas, Jumlah Jadwal, aksi `Detail`.
- [x] **T8.3 — Detail kelas guru** (`/teacher/classes/{class:slug}`, `Home > Kelas Saya > {Nama}`): info & kuota, jadwal, tabel siswa approved (nama, usia, telepon, tanggal disetujui, nilai terakhir).
- [x] **T8.4 — Jadwal Mengajar** (`/teacher/schedules`): filter hari & periode; kolom hari, jam, kelas, kategori, ruangan, periode, jumlah siswa.
- [x] **T8.5 — Daftar Siswa** (`/teacher/students`): filter `Pilih Kelas` (hanya kelas miliknya) + search; tabel nama, kelas, usia/tanggal lahir, telepon, tanggal bergabung, nilai terakhir.
- [x] **T8.6 — Test**: guru A tidak bisa membuka detail kelas guru B (403); daftar siswa hanya approved dari kelasnya.

---

## 12. Fase 9 — Penilaian & Evaluasi (Acuan: `prd.md` F-TCH-05, F-ADM-08, F-STU-06, BR-04/05)

- [x] **T9.1 — `GradeCalculator` / pemakaian `Grade::fromScore`** dipanggil di service/observer sebelum simpan assessment (grade tidak pernah diinput manual).
- [x] **T9.2 — `AssessmentPolicy`**
  - `canTeacherGrade(User $teacher)`: `SettingService::bool('allow_teacher_grading') && $teacher->teacherProfile->can_input_grades`.
  - `create/update` oleh guru: enrollment harus `approved` & kelasnya milik guru tsb. Superadmin: selalu boleh.
  - Jika guru tidak punya izin nilai: tetap boleh membuat/ubah assessment **tanpa `score`** (hanya `evaluation_notes`/`progress_notes`) — backend wajib membuang/menolak field `score` (403 jika dikirim).
- [x] **T9.3 — Penilaian Siswa guru** (`/teacher/assessments`)
  - Filter kelas (wajib pilih kelas sebelum tabel muncul, default kelas pertama) & periode (default `active_period`).
  - Tabel siswa approved: nama, nilai terakhir + predikat, ringkasan catatan, aksi `Beri Nilai` / `Edit Nilai`.
  - **Form modal `max-w-lg`**: nama & kelas (read-only), periode, tanggal, skor 0–100 (preview predikat live via Alpine), catatan evaluasi, catatan perkembangan.
  - Jika izin nilai nonaktif: banner info netral di atas halaman ("Akses input nilai saat ini dinonaktifkan oleh Administrator. Anda tetap dapat menambahkan catatan evaluasi."), field skor disembunyikan.
- [x] **T9.4 — Manajemen Nilai superadmin** (`/admin/assessments`)
  - Filter kelas, kategori, periode, guru, search siswa. Tabel: siswa, kelas, periode, skor & predikat, "Diperbarui oleh" (nama + tanggal), aksi `Detail` (modal), `Koreksi` (form modal), `Hapus` (confirm modal).
  - `Tambah Nilai` (form modal): pilih kelas → pilih siswa approved (select dependen; boleh dengan reload GET sederhana atau endpoint JSON kecil `admin.assessments.students`).
  - Setiap simpan mengisi `created_by` (create) / `updated_by` (update).
- [x] **T9.5 — Nilai & Evaluasi siswa** (`/student/assessments`): filter kelas/periode, ringkasan (rata-rata skor, jumlah evaluasi), tabel tanggal, kelas, skor, predikat, penilai, ringkasan catatan, `Detail` (modal catatan lengkap).
- [x] **T9.6 — Test**: mapping predikat; guru tanpa izin tidak bisa mengirim skor (403) tetapi bisa catatan; setting global off memblokir semua guru; guru tidak bisa menilai siswa kelas lain; admin koreksi mengisi `updated_by`; siswa hanya melihat nilai miliknya.

---

## 13. Fase 10 — Dashboard, Profil, Laporan & Pengaturan

- [x] **T10.1 — Dashboard Superadmin** (`prd.md` F-ADM-01): 4 KPI (`Total Siswa`, `Total Guru`, `Kelas Aktif`, `Pendaftaran Menunggu`), panel 5 pending terbaru (aksi `Setujui`/`Tolak` modal yang sama dengan T6.3 — ekstrak ke partial), panel kapasitas per kategori (terisi/kapasitas).
- [x] **T10.2 — Dashboard Guru** (F-TCH-01): KPI `Kelas Diampu`, `Total Siswa Aktif`, `Sesi Mengajar Minggu Ini`; jadwal hari ini/terdekat; daftar kelas + rasio kapasitas.
- [x] **T10.3 — Dashboard Siswa** (F-STU-01): KPI `Kelas Aktif`, `Pendaftaran Menunggu`, `Evaluasi Diterima`; jadwal terdekat (urut dari hari ini); status pendaftaran terbaru; evaluasi terbaru.
- [x] **T10.4 — Profil Saya** (`/profile`, semua role, `Home > Profil Saya`): card *Informasi Pribadi* (nama, telepon, avatar upload `image|max:2048` ke disk `public`; siswa: tanggal lahir & alamat; guru: spesialisasi & bio; email read-only) + card *Keamanan Akun* (password lama, baru, konfirmasi). Jalankan `php artisan storage:link`.
- [x] **T10.5 — Laporan** (`/admin/reports?tab=...`): 5 tab (`Data Siswa`, `Data Guru`, `Kelas & Pendaftaran`, `Jadwal Pembelajaran`, `Nilai & Evaluasi`), filter periode/kategori/kelas, tombol `Cetak` (`window.print()`, elemen non-laporan pakai `data-print-hide`, header cetak berisi nama akademi & filter) dan `Export CSV` (`StreamedResponse`, kolom sama dengan tabel, BOM UTF-8 agar rapi di Excel).
- [x] **T10.6 — Pengaturan Sistem** (`/admin/settings`, `max-w-2xl`): 3 card (*Identitas Akademi*, *Operasional*, *Kebijakan Akses* dengan toggle + teks dampak), upload logo, tombol `Simpan Pengaturan` → `SettingService::update()` (isi `updated_by`, invalidate cache).
- [x] **T10.7 — Test**: angka KPI benar terhadap data factory; CSV terunduh dengan header benar; update setting mengubah perilaku (`allow_student_registration=0` menutup register, `allow_teacher_grading=0` mengunci skor guru); ubah password butuh password lama benar.

---

## 14. Fase 11 — QA End-to-End, Polishing & Serah Terima

- [x] **T11.1 — Skenario E2E feature test** (`tests/Feature/EndToEndFlowTest.php`) mengikuti `prd.md §4.1`:
  admin buat kategori/guru/kelas/jadwal → siswa register → login → ajukan → admin approve → kelas muncul di siswa & guru → guru input nilai → admin koreksi → siswa melihat nilai → laporan memuat data tersebut.
- [x] **T11.2 — Audit UI terhadap checklist `design.md §10`** di setiap halaman: padding sidebar `px-2`/`px-2.5 py-2`, hamburger desktop+mobile, **zero tombol kembali**, zero ikon dekoratif, semua tombol pakai `<x-button>`, semua modal sesuai matriks, `tabular-nums` di angka, print laporan bersih. Cari pelanggaran: `grep -ri "kembali" resources/views` harus kosong (kecuali teks non-tombol).
- [x] **T11.3 — Audit keamanan & performa**: semua route panel di bawah middleware benar (`php artisan route:list`), semua form punya `@csrf` & method spoofing, tidak ada N+1 (aktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider` dan pastikan semua halaman tetap jalan), mass-assignment aman.
- [x] **T11.4 — Responsif**: cek 375px, 768px, 1280px untuk semua halaman utama.
- [x] **T11.5 — Bersih-bersih**: hapus `welcome.blade.php`, nonaktifkan `/dev/ui`, hapus `tests/*/ExampleTest.php`, `vendor/bin/pint`, `php artisan test` hijau total, `npm run build` sukses.
- [x] **T11.6 — README**: cara setup (`composer setup`, buat DB, `php artisan migrate:fresh --seed`, `composer dev`), daftar akun demo (admin/guru/siswa + password), ringkasan fitur per role, link ke dokumen `docs/`.

---

## 15. Peta Route Lengkap (Referensi Cepat)

| Method | URI | Nama | Keterangan |
| :--- | :--- | :--- | :--- |
| GET | `/` | `public.landing` | Landing page |
| GET/POST | `/login` | `login` | Login |
| GET/POST | `/register` | `register` | Registrasi siswa |
| POST | `/logout` | `logout` | Logout |
| GET/PUT | `/profile`, `/profile/password` | `profile.edit`, `profile.update`, `profile.password` | Profil semua role |
| GET | `/admin/dashboard` | `admin.dashboard` | |
| RESOURCE | `/admin/students` | `admin.students.*` | + `PATCH {id}/toggle-active`, `PUT {id}/password` |
| RESOURCE | `/admin/teachers` | `admin.teachers.*` | + `toggle-active`, `password` |
| RESOURCE (no show/create/edit) | `/admin/categories` | `admin.categories.*` | modal |
| RESOURCE | `/admin/classes` | `admin.classes.*` | + `PATCH {class}/archive` |
| RESOURCE (no show/create/edit) | `/admin/schedules` | `admin.schedules.*` | modal |
| GET | `/admin/enrollments` | `admin.enrollments.index` | |
| PATCH | `/admin/enrollments/{enrollment}/approve` | `admin.enrollments.approve` | |
| PATCH | `/admin/enrollments/{enrollment}/reject` | `admin.enrollments.reject` | |
| RESOURCE (no show/create/edit) | `/admin/assessments` | `admin.assessments.*` | modal |
| GET | `/admin/reports`, `/admin/reports/export` | `admin.reports.index`, `admin.reports.export` | |
| GET/PUT | `/admin/settings` | `admin.settings.edit`, `admin.settings.update` | |
| GET | `/teacher/dashboard` | `teacher.dashboard` | |
| GET | `/teacher/classes`, `/teacher/classes/{class:slug}` | `teacher.classes.index`, `.show` | |
| GET | `/teacher/schedules` | `teacher.schedules.index` | |
| GET | `/teacher/students` | `teacher.students.index` | |
| GET/POST/PUT | `/teacher/assessments` | `teacher.assessments.index`, `.store`, `.update` | modal |
| GET | `/student/dashboard` | `student.dashboard` | |
| GET | `/student/classes`, `/student/classes/{class:slug}` | `student.classes.index`, `.show` | |
| GET/POST | `/student/enrollments` | `student.enrollments.index`, `.store` | |
| GET | `/student/my-classes` | `student.my-classes.index` | |
| GET | `/student/schedules` | `student.schedules.index` | |
| GET | `/student/assessments` | `student.assessments.index` | |

---

## 16. Ringkasan Progres per Fase

| Fase | Fokus | Status |
| :--- | :--- | :---: |
| 0 | Persiapan proyek | ☑ |
| 1 | Fondasi database | ☑ |
| 2 | Autentikasi & RBAC | ☑ |
| 3 | Design system & layout | ☑ |
| 4 | Master data superadmin | ☑ |
| 5 | Publik, katalog & pendaftaran siswa | ☑ |
| 6 | Verifikasi pendaftaran | ☑ |
| 7 | Kelas saya & jadwal siswa | ☑ |
| 8 | Panel guru | ☑ |
| 9 | Penilaian & evaluasi | ☑ |
| 10 | Dashboard, profil, laporan, pengaturan | ☑ |
| 11 | QA, polishing, serah terima | ☑ |

---

## 17. Decision Log

| Tanggal | Keputusan | Alasan |
| :--- | :--- | :--- |
| 2026-12-27 | Alpine.js dipakai untuk modal, dropdown, hamburger, toast. | Ringan, cocok dengan Blade, sesuai `design.md` (Alpine/Vanilla). |
| 2026-12-27 | Registrasi siswa tidak auto-login, redirect ke `/login`. | Mengikuti urutan `summary.md`: Registrasi → Login → Dashboard. |
| 2026-12-27 | Guru tanpa izin nilai tetap boleh mengisi catatan evaluasi tanpa skor. | `prd.md` F-TCH-05 & `database.md` (`score` nullable). |
| 2026-12-27 | Default tab Manajemen Pendaftaran = `Menunggu`. | Antrean verifikasi adalah tugas utama admin. |
