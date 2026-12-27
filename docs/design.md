# UI/UX Design Specification (`design.md`)
# Sistem Monitoring Akademi Tari

| Atribut | Detail |
| :--- | :--- |
| **Produk** | Sistem Monitoring Akademi Tari |
| **Versi Dokumen** | 1.0 (UI/UX System & End-to-End Blueprint) |
| **Peran Penyusun** | Senior UI/UX Designer |
| **Referensi Utama** | `docs/summary.md`, `docs/prd.md` |
| **Implementasi Target** | Laravel Blade + Tailwind CSS v4 (`Instrument Sans`) + Lightweight JS (Alpine.js / Vanilla JS) |

---

## 1. Filosofi Desain & Prinsip Utama

Aplikasi ini adalah **alat operasional harian** akademi tari yang dipakai oleh tiga profil pengguna berbeda (Siswa/orang tua, Guru tari, dan Superadmin). Oleh karena itu, pendekatan visual dirancang dengan prinsip **Editorial Studio Clarity**: tenang, terstruktur, tegas, dan bebas hiasan yang mengganggu fokus kerja.

### 5 Prinsip Desain Tidak Boleh Dilanggar
1. **Minimalis Ikon — Nol Ikon Dekoratif Tidak Jelas:** Ikon hanya boleh muncul jika mempercepat pemahaman struktur atau aksi fungsional (misal: hamburger toggle, tombol tutup modal `×`, navigasi sidebar). Dilarang menaruh ikon acak di setiap kartu KPI, judul halaman, badge status, atau setiap sel tabel.
2. **Struktur Rapat & Disiplin (*Tight Hierarchy*):** Navigasi sidebar menggunakan padding kiri-kanan yang rapat pada container maupun item *child*-nya agar tampilan terasa presisi, efisien, dan tidak boros ruang kosong.
3. **Navigasi Berbasis Breadcrumb, Bukan Tombol "Kembali":** Seluruh navigasi mundur antar halaman menggunakan pola breadcrumb berjenjang (`Home > Menu 1 > Detail`). Tidak ada tombol berdiri sendiri bertuliskan `← Kembali` atau `Kembali ->`.
4. **Satu Sistem Tombol & Komponen Konsisten:** Tinggi tombol, radius sudut, warna aksi, gaya tabel, form, dan modal seragam di seluruh panel (Publik, Siswa, Guru, Superadmin).
5. **Penggunaan Modal yang Terukur:** Modal dipakai untuk keputusan cepat, konfirmasi, dan form ringkas agar konteks tabel di belakang tidak hilang; halaman penuh dipakai untuk form kompleks, profil, dan halaman detail panjang.

---

## 2. Design Tokens (Warna, Tipografi, Spasi & Radius)

### 2.1 Palet Warna (*Studio Garnet & Crisp Neutral*)
Palet ini menghindari warna ungu/biru generik template SaaS, memilih **Deep Garnet / Studio Plum** sebagai aksen identitas seni tari yang elegan namun tetap netral dan nyaman dilihat berjam-jam di layar administrasi.

| Peran Token | Nama Warna | Hex | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Brand Primary** | Studio Garnet | `#7A1C40` | Tombol Primary, indikator menu sidebar aktif, link fokus, elemen brand utama. |
| **Brand Hover** | Deep Garnet | `#5E1531` | State hover/active tombol Primary. |
| **Brand Soft Tint** | Rose Mist | `#FDF2F6` | Background item sidebar aktif, highlight halus baris terpilih. |
| **Canvas / Page BG** | Studio Paper | `#F7F7F8` | Latar utama area konten dashboard (memberi kontras lembut terhadap kartu putih). |
| **Surface / Card** | Pure White | `#FFFFFF` | Sidebar, Topbar, Card, Table container, Modal, Input background. |
| **Border Default** | Hairline Zinc | `#E4E4E7` | Garis pemisah sidebar, topbar, border card, garis baris tabel, border input. |
| **Border Strong** | Slate Edge | `#D4D4D8` | Border input hover, tombol Secondary. |
| **Text Primary** | Ink Charcoal | `#18181B` | Judul halaman, isi utama tabel, label form, nilai angka KPI. |
| **Text Secondary** | Muted Slate | `#52525B` | Deskripsi pendukung, teks menu sidebar non-aktif, sub-teks tabel. |
| **Text Muted** | Soft Gray | `#71717A` | Placeholder input, separator breadcrumb `>`, teks helper, timestamp. |

#### Warna Semantik Status (Konsisten di Seluruh Sistem)

| Status / Kondisi | Text Hex | Background Hex | Border Hex | Konteks Pemakaian |
| :--- | :--- | :--- | :--- | :--- |
| **Pending / Menunggu** | `#92400E` | `#FEF3C7` | `#FDE68A` | Status pendaftaran `Pending`, peringatan kapasitas hampir penuh. |
| **Approved / Aktif / Dibuka** | `#065F46` | `#D1FAE5` | `#A7F3D0` | Status pendaftaran `Approved`, akun `Aktif`, kelas `Dibuka`, toast sukses. |
| **Rejected / Bahaya / Penuh** | `#991B1B` | `#FEE2E2` | `#FECACA` | Status pendaftaran `Rejected`, error validasi, bentrok jadwal, tombol Danger. |
| **Neutral / Ditutup / Arsip** | `#3F3F46` | `#F4F4F5` | `#E4E4E7` | Kelas `Ditutup`/`Arsip`, akun `Nonaktif`, kategori standar. |

### 2.2 Tipografi
- **Font Family:** `Instrument Sans` (sudah tersedia di `resources/css/app.css`), fallback `ui-sans-serif, system-ui, sans-serif`.
- **Angka:** Terapkan `tabular-nums` pada seluruh angka KPI, jam jadwal (`09:00 - 10:30`), kuota (`14/20`), skor nilai (`88.5`), dan tanggal tabel agar sejajar vertikal rapi.
- **Aturan Kapitalisasi:** Gunakan *Sentence case* untuk semua label, tombol, judul tabel, dan menu. Hindari penggunaan `ALL-CAPS` dekoratif yang berlebihan (kecuali singkatan seperti `KPI`, `CSV`, atau label grup sidebar jika sangat kecil).

| Skala | Ukuran / Line Height | Weight | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Display (Landing)** | `36px–44px` / `1.15` | `600–700` | Headline utama Landing Page. |
| **Page Title (H1)** | `20px` (`text-xl`) / `28px` | `600` | Judul halaman di dalam panel aplikasi. |
| **Section / Modal Title (H2)** | `16px` (`text-base`) / `24px` | `600` | Judul kartu, sub-bagian halaman, header modal. |
| **Card / Table Label** | `14px` (`text-sm`) / `20px` | `500–600` | Item navigasi, label form, nama kelas/siswa di tabel. |
| **Body Default** | `14px` (`text-sm`) / `20px` | `400` | Isi tabel, deskripsi kelas, catatan evaluasi. |
| **Caption / Helper / Breadcrumb** | `12px–13px` (`text-xs`/`text-[13px]`) / `18px` | `400–500` | Breadcrumb, teks bantuan form, badge status, timestamp. |

### 2.3 Radius, Elevasi & Grid Spasi (Base 4px)
- **Border Radius Konsisten:**
  - Input, Button, Sidebar Nav Item: `6px` (`rounded-md`).
  - Card, Table Wrapper, Modal: `8px` (`rounded-lg`).
  - Badge Status: `4px` (`rounded`) atau `9999px` (`rounded-full`) — pilih satu secara konsisten: **gunakan `rounded` (`4px`) untuk badge status tabel & kategori** agar selaras dengan kesan rapi/editorial.
- **Elevasi (Shadow):**
  - Card & Tabel: **Tanpa drop-shadow tebal** — cukup `border border-[#E4E4E7]` pada background `#FFFFFF` di atas canvas `#F7F7F8`.
  - Dropdown & Toast: `shadow-sm` tipis.
  - Modal Dialog: `shadow-lg` + backdrop `bg-zinc-900/45`.

---

## 3. Arsitektur Layout: App Shell (Fixed Sidebar, Topbar, Hamburger & Breadcrumb)

### 3.1 Kerangka Utama (Desktop `>= 1024px`)

```text
+-----------------------+------------------------------------------------------------------+
| FIXED SIDEBAR (240px) | FIXED / STICKY TOPBAR (h-14 / 56px)                              |
|                       | [≡]  Home > Manajemen Kelas > Tambah Kelas      [Rina (Admin) v] |
+-----------------------+------------------------------------------------------------------+
| Akademi Tari          |                                                                  |
| (Brand Header h-14)   |  MAIN CONTENT AREA (Canvas #F7F7F8, padding 20px–24px)           |
+-----------------------+                                                                  |
| [p-2 outer wrapper]   |  +------------------------------------------------------------+  |
|  Dashboard            |  | Page Header: Judul Halaman                  [+ Aksi Utama] |  |
|  Manajemen Siswa      |  +------------------------------------------------------------+  |
|  Manajemen Guru       |                                                                  |
|  Manajemen Kategori   |  +------------------------------------------------------------+  |
|  Manajemen Kelas  (*) |  | Filter / Search Bar (1 baris rapi)                         |  |
|  Manajemen Jadwal     |  +------------------------------------------------------------+  |
|  Manajemen Pendaftaran|  | Content Surface (Table / Form / Detail Card)               |  |
|  Manajemen Nilai      |  |                                                            |  |
|  Laporan              |  |                                                            |  |
|  Pengaturan Sistem    |  +------------------------------------------------------------+  |
|                       |                                                                  |
| --------------------- |                                                                  |
| Keluar                |                                                                  |
+-----------------------+------------------------------------------------------------------+
```

### 3.2 Spesifikasi Fixed Sidebar & Aturan Padding Rapat (*Tight Child Padding*)
Sesuai arahan desain bahwa **padding kiri dan kanan dari sidebar harus rapat di child-nya**:
- **Posisi & Dimensi:**
  - `fixed inset-y-0 left-0 z-30` dengan lebar tetap `w-60` (`240px`) pada desktop.
  - Latar `#FFFFFF` dengan garis pemisah kanan `border-r border-[#E4E4E7]`.
  - Scroll internal mandiri (`overflow-y-auto`) jika daftar menu melebihi tinggi viewport, tanpa mengganggu scroll konten utama.
- **Brand Header Sidebar:**
  - Tinggi `h-14` (`56px`), sejajar persis dengan garis bawah Topbar (`border-b border-[#E4E4E7]`).
  - Padding horizontal rapat: `px-3` (`12px`). Menampilkan logo mark sederhana + nama akademi (tanpa sub-teks panjang).
- **Padding Container & Child Menu (WAJIB RAPAT):**
  - Wrapper navigasi (`<nav>`): `px-2 py-2.5` (`8px` kiri-kanan, `10px` atas-bawah) — **tidak boleh** `px-4` atau `px-6`.
  - Jarak antar item menu: `space-y-0.5` (`2px`).
  - Setiap item menu (`<a>`):
    - Padding rapat: `px-2.5 py-2` (`10px` kiri-kanan, `8px` atas-bawah).
    - Jika ada sub-menu / *nested child* (misal di masa depan atau grup laporan): indentasi rapat `pl-7 pr-2.5 py-1.5` dengan garis vertikal tipis `border-l border-[#E4E4E7]` di sisi kiri grup.
    - Label grup (opsional, maksimal 2–3 grup untuk Superadmin agar mudah dipindai: *Utama*, *Akademik*, *Operasional*): `px-2.5 pt-3 pb-1 text-[11px] font-medium text-[#71717A]`.
  - **State Item Menu:**
    - *Default:* `text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B]`
    - *Active:* `bg-[#FDF2F6] text-[#7A1C40] font-medium` dengan indikator tipis atau kontras tegas tanpa bayangan.
  - **Area Bawah Sidebar:** Garis tipis `border-t border-[#E4E4E7]`, `p-2`, memuat item **Profil Saya** (untuk Siswa/Guru) atau tombol **Keluar** yang rapat sejajar dengan menu di atasnya.

### 3.3 Spesifikasi Topbar & Perilaku Hamburger Menu
- **Posisi & Dimensi:**
  - `sticky top-0 z-20 h-14` (`56px`), latar `#FFFFFF`, batas bawah `border-b border-[#E4E4E7]`.
  - Padding horizontal: `px-4 lg:px-6`.
  - Layout Flexbox `justify-between items-center`.
- **Sisi Kiri Topbar:**
  1. **Hamburger Menu Button (`[≡]`):**
     - Ukuran area klik `w-8 h-8` (`32px × 32px`), `rounded-md`, hover `bg-[#F4F4F5]`, ikon garis tiga tipis (`18px`).
     - **Pada Desktop (`>= 1024px`):** Berfungsi sebagai *collapse/expand toggle* untuk menyembunyikan atau menampilkan Fixed Sidebar (`translate-x-0` ↔ `-translate-x-full`, dan konten utama otomatis melebar `lg:pl-60` ↔ `lg:pl-0` dengan transisi halus `200ms`). Status tersimpan di `localStorage` agar preferensi user bertahan saat pindah halaman.
     - **Pada Tablet & Mobile (`< 1024px`):** Membuka Sidebar sebagai *slide-over drawer* dari kiri (`z-40`) lengkap dengan backdrop gelap semi-transparan (`bg-zinc-900/40`) dan tombol tutup / klik di luar untuk menutup.
  2. **Divider vertikal halus** (`h-4 w-px bg-[#E4E4E7] mx-2`) diikuti **Breadcrumb Navigation**.
- **Sisi Kanan Topbar:**
  - Tetap bersih — **tidak ada** input search global palsu atau lonceng notifikasi kosong.
  - Hanya menampilkan **User Menu Trigger**: Nama singkat pengguna + label role kecil (misal: `Budi Santoso · Guru`) dengan dropdown ringkas berisi **Profil Saya** dan **Keluar**.

### 3.4 Standar Navigasi Breadcrumb (Pengganti Tombol "Kembali")
> **Aturan Mutlak:** Dilarang membuat tombol `← Kembali` atau `Kembali ->` di pojok halaman detail, halaman form tambah/edit, maupun sub-halaman lainnya. Seluruh navigasi naik/kembali dilakukan melalui **Breadcrumb** di Topbar (dan untuk form, tersedia juga tombol `Batal` di footer form berdampingan dengan tombol `Simpan`).

- **Format Visual:**
  - Pola: `Home > Menu Level 1 > Menu Level 2 / Nama Item`
  - Separator: karakter `>` (`text-[#A1A1AA] mx-1.5 text-xs select-none`).
  - Segmen induk (*clickable*): `text-[13px] text-[#52525B] hover:text-[#7A1C40] transition-colors`.
  - Segmen halaman aktif (*non-clickable*): `text-[13px] font-medium text-[#18181B] truncate max-w-[220px]`.
  - Pada Mobile (`< 640px`): Jika breadcrumb lebih dari 2 tingkat, tampilkan segmen induk langsung + halaman aktif (misal: `... > Daftar Kelas > Ballet Kids`) agar tidak memotong Topbar.

#### Pemetaan Breadcrumb Lengkap End-to-End

| Role | Halaman | Pola Breadcrumb |
| :--- | :--- | :--- |
| **Siswa** | Dashboard | `Home` |
| **Siswa** | Daftar Kelas | `Home > Daftar Kelas` |
| **Siswa** | Detail Kelas | `Home > Daftar Kelas > Ballet Kids Pemula` |
| **Siswa** | Status Pendaftaran | `Home > Daftar Kelas > Status Pendaftaran` |
| **Siswa** | Kelas Saya | `Home > Kelas Saya` |
| **Siswa** | Jadwal Tari | `Home > Jadwal Tari` |
| **Siswa** | Nilai dan Evaluasi | `Home > Nilai dan Evaluasi` |
| **Siswa** | Profil Saya | `Home > Profil Saya` |
| **Guru** | Dashboard | `Home` |
| **Guru** | Kelas Saya | `Home > Kelas Saya` |
| **Guru** | Detail Kelas | `Home > Kelas Saya > Hip-Hop Teen` |
| **Guru** | Jadwal Mengajar | `Home > Jadwal Mengajar` |
| **Guru** | Daftar Siswa | `Home > Daftar Siswa` |
| **Guru** | Penilaian Siswa | `Home > Penilaian Siswa` |
| **Guru** | Profil Saya | `Home > Profil Saya` |
| **Superadmin** | Dashboard | `Home` |
| **Superadmin** | Manajemen Siswa / Detail / Form | `Home > Manajemen Siswa` / `Home > Manajemen Siswa > Detail Siswa` / `Home > Manajemen Siswa > Tambah Siswa` |
| **Superadmin** | Manajemen Guru / Form | `Home > Manajemen Guru` / `Home > Manajemen Guru > Tambah Guru` |
| **Superadmin** | Manajemen Kategori | `Home > Manajemen Kategori` |
| **Superadmin** | Manajemen Kelas / Form | `Home > Manajemen Kelas` / `Home > Manajemen Kelas > Edit Kelas` |
| **Superadmin** | Manajemen Jadwal | `Home > Manajemen Jadwal` |
| **Superadmin** | Manajemen Pendaftaran | `Home > Manajemen Pendaftaran` |
| **Superadmin** | Manajemen Nilai | `Home > Manajemen Nilai` |
| **Superadmin** | Laporan | `Home > Laporan` |
| **Superadmin** | Pengaturan Sistem | `Home > Pengaturan Sistem` |

---

## 4. Aturan Ikonografi (*Minimal & Clear Icon Policy*)

Salah satu masalah terbesar di aplikasi admin adalah "banjir ikon" yang justru memperlambat pembacaan. Sistem ini menerapkan **Strict Icon Governance**:

- **Satu Library Ikon Tunggal:** Gunakan **Lucide Icons** (SVG inline / Blade component) dengan garis tipis konsisten `stroke-width="1.75"`, ukuran `16px`–`18px`.

| Area UI | Boleh Pakai Ikon? | Aturan Spesifik |
| :--- | :---: | :--- |
| **Hamburger Menu (Topbar)** | **Ya** | Wajib (1 ikon menu garis tiga `18px`). |
| **Sidebar Navigation Items** | **Ya (Sangat Sederhana)** | 1 ikon mono `16px` yang jelas maknanya per menu utama (atau opsional *text-only* pada sub-item). Warna mengikuti teks (tidak warna-warni). |
| **Tombol Tutup Modal (`×`)** | **Ya** | 1 ikon silang `16px` di pojok kanan atas modal. |
| **Input Pencarian** | **Ya** | 1 ikon kaca pembesar halus `15px` di dalam input search. |
| **Kartu KPI Dashboard** | **TIDAK** | Jangan pasang kotak ikon warna-warni di pojok kartu KPI. Cukup label singkat + angka besar `tabular-nums` + sub-info yang bermakna. |
| **Judul Halaman (H1) & Card Header** | **TIDAK** | Teks bersih tanpa ikon pendamping. |
| **Badge Status (`Pending`/`Approved`/`Rejected`)** | **TIDAK** | Warna badge + teks sudah cukup jelas. Maksimal titik kecil `6px` jika perlu, tanpa ikon ceklis/jam/silang. |
| **Tombol Aksi (Simpan, Edit, Hapus, Setujui, Tolak)** | **TIDAK (Default)** | Gunakan label kata kerja tegas (`Tambah Kelas`, `Simpan`, `Setujui`, `Tolak`, `Hapus`). Pengecualian kecil: tanda `+` hanya jika membantu tombol create utama, atau *pure text* untuk konsistensi maksimal. |
| **Kolom Aksi Tabel** | **TIDAK (Gunakan Teks Jelas)** | Hindari deretan ikon pensil/mata/tong sampah yang membingungkan dan sulit diklik di mobile. Gunakan tombol teks ringkas atau tautan aksi eksplisit: `Detail`, `Edit`, `Hapus` / `Setujui`, `Tolak`. |

---

## 5. Sistem Tombol Konsisten (Unified Button System)

Seluruh tombol di aplikasi wajib menggunakan satu komponen terpusat (misal `<x-button variant="..." size="...">`) agar tinggi, padding, radius, dan perilaku selalu seragam.

### 5.1 Varian Tombol

| Varian | Gaya Visual | Penggunaan |
| :--- | :--- | :--- |
| **Primary** | `bg-[#7A1C40] text-white hover:bg-[#5E1531] border border-transparent` | Aksi utama halaman/modal (maksimal **1 tombol Primary** per area tampilan): `Simpan`, `Tambah Kelas`, `Ajukan Pendaftaran`, `Masuk`. |
| **Secondary** | `bg-white text-[#18181B] border border-[#D4D4D8] hover:bg-[#F4F4F5]` | Aksi pendamping/netral: `Batal`, `Edit`, `Detail`, `Export CSV`, `Cetak`, `Reset Filter`. |
| **Success (Aksi Verifikasi)** | `bg-[#065F46] text-white hover:bg-[#064E3B]` *(atau Outline Emerald)* | Khusus keputusan persetujuan eksplisit di Manajemen Pendaftaran: `Setujui`. |
| **Danger** | `bg-[#B91C1C] text-white hover:bg-[#991B1B]` *(untuk konfirmasi modal)* / `bg-white text-[#B91C1C] border border-[#FECACA] hover:bg-[#FEF2F2]` *(untuk pemicu di tabel/halaman)* | Aksi destruktif atau penolakan: `Hapus`, `Tolak`, `Nonaktifkan`. |
| **Ghost / Text Link** | `text-[#52525B] hover:text-[#18181B] hover:bg-[#F4F4F5]` | Aksi tersier ringan (misal tombol `Reset` di sebelah filter, aksi ringkas baris tabel). |

### 5.2 Skala Ukuran & State
- **Size `sm` (`h-8`, `px-2.5`, `text-xs`, `rounded-md`):** Aksi di dalam baris tabel (`Detail`, `Edit`, `Setujui`, `Tolak`).
- **Size `md` — Default (`h-9`, `px-3.5`, `text-sm font-medium`, `rounded-md`):** Seluruh tombol header halaman, tombol form, tombol footer modal.
- **Size `lg` (`h-10`, `px-5`, `text-sm font-medium`, `rounded-md`):** CTA Landing Page, tombol submit halaman Login & Registrasi.
- **Focus State:** `focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/30 focus:ring-offset-1`.
- **Disabled / Loading State:** `opacity-50 cursor-not-allowed`, teks berubah kontekstual saat submit (misal `Menyimpan...`) untuk mencegah klik ganda.

### 5.3 Aturan Posisi & Penamaan Tombol
- **Header Halaman:** Judul di kiri, tombol Primary (`Tambah ...`) di kanan.
- **Footer Form & Footer Modal:** Rata kanan (`justify-end gap-2`), urutan **selalu**: `[Batal (Secondary)]` di kiri, `[Aksi Utama (Primary / Danger)]` di kanan.
- **Penamaan Kata Kerja Aktif:** Gunakan label spesifik (`Simpan Perubahan`, `Ajukan Pendaftaran`, `Tolak Pendaftaran`, `Hapus Kelas`), hindari label kabur seperti `OK`, `Submit`, atau `Ya`.

---

## 6. Komponen Inti Antarmuka (Reusable UI Patterns)

### 6.1 Kartu KPI Dashboard (Clean Metric Card)
- Background `#FFFFFF`, `border border-[#E4E4E7] rounded-lg p-4`.
- Struktur vertikal sederhana (tanpa ikon dekoratif):
  1. Label metrik (`text-xs font-medium text-[#71717A]`, misal: `Pendaftaran Menunggu`)
  2. Nilai utama (`text-2xl font-semibold text-[#18181B] tabular-nums mt-1`)
  3. Konteks singkat opsional (`text-xs text-[#52525B] mt-1`, misal: `Perlu verifikasi segera`)

### 6.2 Filter & Toolbar Bar
- Ditempatkan menyatu di bagian atas kontainer tabel (atau 1 baris rapi di atas tabel dengan `gap-2 flex-wrap`).
- Maksimal elemen: Input Search (`h-9 w-full sm:w-64`), 1–2 Select Filter (`h-9`, misal Kategori / Status / Periode), dan tombol Ghost `Reset` (muncul hanya ketika ada filter aktif).

### 6.3 Data Table Standard
- Pembungkus: `bg-white border border-[#E4E4E7] rounded-lg overflow-hidden`, dengan wrapper `overflow-x-auto` agar responsif di layar kecil.
- Header tabel (`<thead>`): latar `#FAFAFA`, `border-b border-[#E4E4E7]`, teks `text-xs font-medium text-[#52525B]`, padding `px-4 py-2.5`.
- Baris tabel (`<tbody>`): `divide-y divide-[#E4E4E7]`, hover lembut `hover:bg-[#FAFAFA]`, padding sel `px-4 py-3 text-sm text-[#18181B]`.
- Alignment: Teks rata kiri, kolom angka/skor/kuota rata kanan atau sejajar `tabular-nums`, kolom aksi rata kanan (`text-right whitespace-nowrap`).
- **Empty State:** Jika data kosong, tampilkan baris/area terpusat dengan pesan spesifik (misal: *"Belum ada jadwal kelas untuk periode ini."* + 1 tombol Primary jika user berhak menambah).
- **Pagination:** Di footer kontainer tabel (`border-t border-[#E4E4E7] px-4 py-3`), kiri menampilkan `Menampilkan 1–10 dari 42 data`, kanan tombol navigasi halaman yang konsisten.

### 6.4 Form Input & Validasi
- Label selalu di atas input (`text-sm font-medium text-[#18181B] mb-1.5`), wajib diberi tanda `*` warna `#B91C1C`.
- Tinggi input teks/select/date: `h-9` (`36px`) di dalam panel, `h-10` di halaman Auth.
- Border normal `#D4D4D8`, focus `border-[#7A1C40] ring-2 ring-[#7A1C40]/15`.
- Error validasi: border input berubah `#DC2626`, pesan error jelas `text-xs text-[#B91C1C] mt-1` tepat di bawah field terkait.
- Khusus halaman form penuh (misal Tambah/Edit Kelas atau Profil): batasi lebar form `max-w-2xl` (rata kiri) agar panjang baris baca tetap ideal dan tidak melar memenuhi layar ultra-wide.

### 6.5 Toast / Flash Feedback
- Posisi: Pojok kanan atas di bawah Topbar (`fixed top-16 right-4 z-50 max-w-sm`).
- Gaya: Permukaan putih `border` + aksen garis kiri `border-l-4` sesuai status (`#065F46` sukses, `#B91C1C` error), pesan langsung pada inti hasil (misal: *"Pendaftaran atas nama Rina Putri disetujui."*), auto-dismiss dalam 4 detik dengan tombol tutup `×`.

---

## 7. Arsitektur Modal & Overlay (*Modal vs Dedicated Page*)

Penggunaan modal harus disiplin agar pengguna tidak kelelahan berpindah halaman untuk aksi kecil, namun juga tidak terjebak mengetik form panjang di jendela sempit.

### 7.1 Matriks Keputusan: Kapan Pakai Modal vs Halaman Penuh

| Tipe Interaksi | Pola UI | Ukuran | Alasan UX |
| :--- | :--- | :--- | :--- |
| **Konfirmasi Destruktif / Aksi Kritis** (Hapus data, Nonaktifkan akun, Setujui pendaftaran) | **Confirmation Modal** | `max-w-md` (`448px`) | Mencegah salah klik sekaligus menjaga konteks daftar di belakang tetap terlihat. |
| **Tolak Pendaftaran + Alasan** | **Form Modal** | `max-w-md` (`448px`) | Hanya 1 textarea alasan penolakan + ringkasan nama siswa & kelas. |
| **Ajukan Pendaftaran Kelas (Siswa)** | **Confirmation / Form Modal** | `max-w-md` (`448px`) | Menampilkan ringkasan kelas, jadwal, sisa kuota, dan field catatan opsional sebelum konfirmasi. |
| **Tambah / Edit Kategori (`Kids`, `Teen`, `Adult`)** | **Form Modal** | `max-w-lg` (`512px`) | Field ringkas (Nama, Rentang Usia, Deskripsi singkat, Status). |
| **Tambah / Edit Jadwal Kelas** | **Form Modal** | `max-w-lg` (`512px`) | Field terstruktur (Kelas, Hari, Jam Mulai–Selesai, Periode, Ruangan) + alert error bentrok tampil langsung di dalam modal. |
| **Input / Koreksi Nilai & Evaluasi Siswa** | **Form Modal** | `max-w-lg` (`512px`) | Guru/Admin menilai banyak siswa berurutan dari tabel tanpa harus bolak-balik halaman. |
| **Detail Catatan Evaluasi / Alasan Penolakan** | **Detail Modal** | `max-w-lg` (`512px`) | Membaca catatan panjang siswa/guru secara fokus tanpa meninggalkan tabel nilai atau riwayat pendaftaran. |
| **Reset Password Akun (oleh Superadmin)** | **Form Modal** | `max-w-md` (`448px`) | Aksi cepat 2 field (Password Baru & Konfirmasi). |
| **Detail Kelas Lengkap (Siswa & Guru)** | **Halaman Penuh** | Kontainer penuh + Breadcrumb | Memuat deskripsi lengkap, profil guru, kuota, tabel jadwal, dan daftar siswa (untuk guru). |
| **Tambah / Edit Kelas Tari** | **Halaman Penuh** | `max-w-2xl` + Breadcrumb | Memuat deskripsi lengkap, kategori, pemilihan guru pengajar, kapasitas, dan status kelas. |
| **Tambah / Edit Siswa & Guru / Detail Siswa** | **Halaman Penuh** | `max-w-2xl` / penuh + Breadcrumb | Biodata cukup banyak (profil, akun, hak akses, histori kelas/nilai). |
| **Profil Saya, Laporan, Pengaturan Sistem** | **Halaman Penuh** | Kontainer penuh + Breadcrumb | Membutuhkan ruang kerja lega, tab/filter, dan tata letak cetak. |

### 7.2 Anatomi & Aturan Interaksi Modal

```text
+----------------------------------------------------+
| Judul Modal (H2, 16px SemiBold)                [×] |  <- px-5 py-3.5, border-b #E4E4E7
+----------------------------------------------------+
|                                                    |
| Konten / Ringkasan / Field Form                    |  <- px-5 py-4, max-h-[70vh] overflow-y-auto
| (Jika ada error validasi/bentrok, alert muncul     |
|  di bagian atas body modal tanpa menutup modal)    |
|                                                    |
+----------------------------------------------------+
|                         [ Batal ]  [ Aksi Utama ]  |  <- px-5 py-3, bg-[#FAFAFA], border-t #E4E4E7
+----------------------------------------------------+
```

- **Aksesibilitas & Interaksi:**
  - Tombol `Esc` menutup modal.
  - Klik area backdrop menutup modal *kecuali* saat form sedang proses submit (mencegah kehilangan input tak sengaja).
  - Fokus otomatis pindah ke input pertama (pada Form Modal) atau tombol `Batal` (pada Confirmation Modal destruktif).
  - Jika submit form di dalam modal gagal validasi server (misal: **bentrok jadwal** atau **kuota kelas penuh**), modal otomatis terbuka kembali dengan input sebelumnya (*old input*) tetap terisi dan banner error jelas di bagian atas body modal.

---

## 8. Blueprint Desain End-to-End per Role

### 8.1 Area Publik & Autentikasi (Guest)

#### A. Landing Page (`/`)
- **Top Navbar Publik:** Tinggi `h-16`, `sticky top-0 bg-white/95 border-b border-[#E4E4E7]`. Kiri: Nama/Logo Akademi. Tengah: anchor link sederhana (`Program`, `Daftar Kelas`, `Tentang`). Kanan: tombol Secondary `Masuk` dan Primary `Daftar Siswa` (berubah menjadi tombol `Dashboard` jika sudah login).
- **Hero Section (Asimetris / Editorial — Tanpa Gradient Slop):**
  - Tata letak 2 kolom bersih di atas latar `#FFFFFF` / `#F7F7F8`: Kiri berisi headline tegas tentang pembelajaran tari terstruktur, sub-copy 2 baris, dan 2 CTA (`Daftar Sekarang`, `Jelajahi Kelas`). Kanan berisi ringkasan visual program terstruktur (blok foto studio tari atau panel informasi ringkas 3 kategori `Kids`, `Teen`, `Adult` dengan garis tipis rapi).
- **Section Kategori Kelas (`Kids`, `Teen`, `Adult`):** 3 kolom simetris dengan batas garis halus `#E4E4E7`, menampilkan nama kategori, rentang usia, deskripsi singkat, dan jumlah kelas terbuka. Klik kategori langsung memfilter daftar kelas di bawahnya.
- **Section Katalog Kelas Unggulan:** Grid 3 kolom kartu kelas (Nama Kelas, Badge Kategori, Guru Pengajar, Ringkasan Jadwal, Kuota `terisi/kapasitas`, tombol `Lihat Detail` / `Daftar`).
- **Footer:** Informasi akademi (alamat, kontak, jam operasional) yang ditarik langsung dari `Pengaturan Sistem`.

#### B. Login (`/login`) & Registrasi Siswa (`/register`)
- Layout *centered clean card* (`max-w-md`, latar halaman `#F7F7F8`, kartu `#FFFFFF border border-[#E4E4E7] rounded-lg p-6 sm:p-8`).
- Di atas kartu: Tautan breadcrumb ringan `Home > Masuk` atau `Home > Registrasi Siswa` (sekaligus cara kembali ke Landing Page tanpa tombol panah besar).
- **Login:** Email, Password, checkbox `Ingat saya`, tombol `Masuk` (full-width `h-10`), link bawah *"Belum punya akun siswa? Daftar di sini"*.
- **Registrasi Siswa:** Nama Lengkap, Email, Nomor Telepon, Tanggal Lahir, Password, Konfirmasi Password, tombol `Buat Akun Siswa`. Setelah berhasil, redirect ke `/login` dengan banner sukses di atas form login.

---

### 8.2 Panel Siswa (Student Experience — 6 Menu)

Urutan item di Fixed Sidebar (padding rapat `px-2`, item `px-2.5 py-2`):
1. `Dashboard`
2. `Daftar Kelas`
3. `Kelas Saya`
4. `Jadwal Tari`
5. `Nilai dan Evaluasi`
6. `Profil Saya`

#### Alur & Struktur Layar Utama Siswa:
1. **Dashboard (`Home`):**
   - Baris atas: 3 Kartu KPI sederhana (`Kelas Aktif`, `Pendaftaran Menunggu`, `Evaluasi Diterima`).
   - Baris bawah (2 kolom `lg:grid-cols-3`):
     - Kiri (2 kolom): **Jadwal Terdekat** (daftar jadwal latihan 3–5 sesi berikutnya dengan hari, jam, kelas, ruangan).
     - Kanan (1 kolom): **Status Pendaftaran Terbaru** (nama kelas + badge `Pending`/`Approved`/`Rejected` + tautan `Lihat semua`).
2. **Daftar Kelas (`Home > Daftar Kelas`):**
   - Header halaman memiliki tab/tautan ringkas di sisi kanan untuk melihat **Status Pendaftaran** (beserta counter jika ada `Pending`).
   - Filter bar: Tab/pill kategori (`Semua`, `Kids`, `Teen`, `Adult`) + input pencarian kelas.
   - Grid 3 kolom kartu kelas: Judul kelas, badge kategori, guru pengajar, ringkasan jadwal, indikator kuota (`12 / 15 siswa`), tombol `Lihat Detail`.
3. **Detail Kelas (`Home > Daftar Kelas > [Nama Kelas]`):**
   - Navigasi kembali menggunakan Breadcrumb di Topbar (`Daftar Kelas`).
   - Layout 2 kolom: Kiri berisi deskripsi kelas, informasi kategori, profil singkat guru pengajar, dan tabel jadwal lengkap (Hari, Jam, Periode, Ruangan). Kanan berisi **Action Card** ringkas: kapasitas tersisa, status pendaftaran kelas, dan tombol Primary `Ajukan Pendaftaran` (atau status badge jika sudah `Pending`/`Approved`/`Penuh`).
   - Klik `Ajukan Pendaftaran` membuka **Modal Konfirmasi Pendaftaran** (`max-w-md`) berisi ringkasan kelas + input opsional `Catatan untuk Admin` + tombol `Batal` & `Kirim Pendaftaran`.
4. **Status Pendaftaran (`Home > Daftar Kelas > Status Pendaftaran`):**
   - Tabel riwayat pengajuan: Kelas, Kategori, Tanggal Pengajuan, Status (`Pending`/`Approved`/`Rejected`), Keterangan/Alasan.
   - Jika `Rejected`: kolom keterangan menampilkan ringkasan alasan (+ tombol teks `Lihat Alasan` → Detail Modal jika panjang) dan tombol `Daftar Ulang` jika kelas masih buka & ada kuota.
5. **Kelas Saya (`Home > Kelas Saya`):**
   - Daftar kelas berstatus `Approved` dalam kartu/daftar bersih berisi Guru Pengajar, Kategori, Jadwal Ringkas, serta tautan langsung ke `Jadwal Tari` dan `Nilai dan Evaluasi` terfilter untuk kelas tersebut.
6. **Jadwal Tari (`Home > Jadwal Tari`):**
   - Filter per Kelas dan per Periode.
   - Tampilan terkelompok rapi per Hari (`Senin` s.d. `Minggu`) atau tabel kronologis: Hari, Jam (`tabular-nums`), Nama Kelas, Guru, Ruangan, Periode.
7. **Nilai dan Evaluasi (`Home > Nilai dan Evaluasi`):**
   - Filter per Kelas / Periode.
   - Ringkasan singkat di atas (misal: rata-rata nilai & jumlah evaluasi).
   - Tabel riwayat penilaian: Tanggal/Periode, Nama Kelas, Skor (`tabular-nums`), Predikat (`A/B/C/D`), Penilai, Ringkasan Catatan, aksi `Detail` (membuka **Detail Modal** berisi catatan evaluasi dan perkembangan lengkap agar nyaman dibaca).
8. **Profil Saya (`Home > Profil Saya`):**
   - Layout 2 seksi vertikal (`max-w-2xl`): Kartu 1 **Informasi Pribadi** (Nama, Email, No. Telepon, Tanggal Lahir, Alamat, Foto Profil) dan Kartu 2 **Keamanan Akun** (Ubah Password).

---

### 8.3 Panel Guru (Teacher Experience — 6 Menu)

Urutan item di Fixed Sidebar:
1. `Dashboard`
2. `Kelas Saya`
3. `Jadwal Mengajar`
4. `Daftar Siswa`
5. `Penilaian Siswa` *(Tampil sesuai kebijakan hak akses; jika akses input nilai nonaktif namun evaluasi/read-only aktif, tampilkan label status read-only jelas di dalam halaman)*
6. `Profil Saya`

#### Alur & Struktur Layar Utama Guru:
1. **Dashboard (`Home`):**
   - 3 Kartu KPI: `Kelas Diampu`, `Total Siswa Aktif`, `Sesi Mengajar Minggu Ini`.
   - Daftar **Jadwal Mengajar Hari Ini / Terdekat** & daftar cepat **Kelas Diampu** dengan rasio kapasitas (`terisi/kapasitas`).
2. **Kelas Saya (`Home > Kelas Saya`) & Detail Kelas (`Home > Kelas Saya > [Nama Kelas]`):**
   - Daftar kelas yang ditugaskan kepada guru (tabel atau grid ringkas: Nama Kelas, Kategori, Jumlah Siswa/Kapasitas, Jumlah Jadwal, aksi `Detail`).
   - Halaman Detail Kelas menampilkan: Info kelas & kuota, daftar jadwal mengajar kelas tersebut, dan tabel siswa (`Approved`) yang terdaftar di kelas itu.
3. **Jadwal Mengajar (`Home > Jadwal Mengajar`):**
   - Filter Hari & Periode. Menampilkan Hari, Jam, Kelas, Kategori, Ruangan, Periode, dan jumlah siswa di kelas tersebut.
4. **Daftar Siswa (`Home > Daftar Siswa`):**
   - Filter dropdown **Pilih Kelas** (hanya kelas yang diajar guru) + pencarian nama siswa.
   - Tabel: Nama Siswa, Kelas, Usia/Tanggal Lahir, Nomor Telepon, Tanggal Disetujui, Nilai Terakhir.
5. **Penilaian Siswa (`Home > Penilaian Siswa`):**
   - Filter wajib/opsional per **Kelas** dan **Periode**.
   - **Kondisi Hak Akses Input Nilai AKTIF:**
     - Tabel daftar siswa `Approved` beserta nilai terakhir & ringkasan evaluasi.
     - Tombol aksi baris `Beri Nilai` / `Edit Nilai` membuka **Form Modal Penilaian (`max-w-lg`)** berisi: Nama Siswa & Kelas (read-only), Periode, Tanggal Penilaian, Skor (`0–100` dengan preview predikat `A/B/C/D` langsung saat mengetik), Catatan Evaluasi, Catatan Perkembangan.
   - **Kondisi Hak Akses Input Nilai NONAKTIF:**
     - Banner informasi netral di bagian atas halaman: *"Akses input nilai saat ini dinonaktifkan oleh Administrator. Anda tetap dapat melihat riwayat nilai siswa atau menambahkan catatan evaluasi."* (atau *read-only* penuh sesuai kebijakan PRD). Tombol input skor disembunyikan/dikunci secara bersih.
6. **Profil Saya (`Home > Profil Saya`):**
   - Edit Nama, No. Telepon, Spesialisasi Tari, Bio singkat, Foto Profil, dan Ubah Password (`max-w-2xl`).

---

### 8.4 Panel Superadmin (Administrator Experience — 10 Menu)

Sidebar Superadmin dikelompokkan tipis agar 10 menu mudah dipindai namun tetap rapat (`px-2`, item `px-2.5 py-2`):
- *(Utama)*
  1. `Dashboard`
- *(Pengguna)*
  2. `Manajemen Siswa`
  3. `Manajemen Guru`
- *(Akademik)*
  4. `Manajemen Kategori`
  5. `Manajemen Kelas`
  6. `Manajemen Jadwal`
- *(Operasional & Monitoring)*
  7. `Manajemen Pendaftaran` *(menampilkan angka counter kecil polos jika ada Pending > 0)*
  8. `Manajemen Nilai`
  9. `Laporan`
  10. `Pengaturan Sistem`

#### Alur & Struktur Layar Utama Superadmin:
1. **Dashboard (`Home`):**
   - 4 Kartu KPI (1 baris `grid-cols-2 lg:grid-cols-4`): `Total Siswa`, `Total Guru`, `Kelas Aktif`, `Pendaftaran Pending`.
   - 2 Panel di bawahnya:
     - **Antrean Verifikasi Terbaru** (5 pendaftaran `Pending` terakhir dengan tombol langsung `Setujui` / `Tolak` via modal atau link ke `Manajemen Pendaftaran`).
     - **Ringkasan Kapasitas Kelas per Kategori** (`Kids`, `Teen`, `Adult` + keterisian slot).
2. **Manajemen Siswa (`Home > Manajemen Siswa`):**
   - Header: Judul + tombol Primary `Tambah Siswa`.
   - Tabel: Nama, Email, No. Telepon, Tanggal Lahir, Kelas Aktif, Status (`Aktif`/`Nonaktif`), Aksi (`Detail`, `Edit`, `Hapus/Nonaktifkan` via Confirmation Modal).
   - Halaman Detail (`Home > Manajemen Siswa > [Nama Siswa]`): Profil lengkap + tab/section Kelas Diikuti, Riwayat Pendaftaran, dan Riwayat Nilai.
3. **Manajemen Guru (`Home > Manajemen Guru`):**
   - Header: Judul + tombol Primary `Tambah Guru`.
   - Tabel: Nama Guru, Email, No. Telepon, Jumlah Kelas, Izin Input Nilai (`Diizinkan`/`Nonaktif`), Status Akun, Aksi (`Edit`, `Reset Password` via Modal, `Nonaktifkan` via Modal).
4. **Manajemen Kategori (`Home > Manajemen Kategori`):**
   - Header: Judul + tombol Primary `Tambah Kategori` (membuka **Form Modal**).
   - Tabel: Nama Kategori (`Kids`, `Teen`, `Adult`), Rentang Usia, Jumlah Kelas, Status, Aksi (`Edit` via Modal, `Hapus` via Confirmation Modal dengan proteksi jika masih dipakai kelas).
5. **Manajemen Kelas (`Home > Manajemen Kelas`):**
   - Header: Judul + tombol Primary `Tambah Kelas` (halaman penuh `Home > Manajemen Kelas > Tambah Kelas`).
   - Filter: Kategori, Guru Pengajar, Status (`Dibuka`/`Ditutup`/`Arsip`), Search.
   - Tabel: Nama Kelas, Kategori, Guru Pengajar, Kapasitas (`terisi / maks`), Status, Aksi (`Edit`, `Arsipkan/Hapus` via Modal).
6. **Manajemen Jadwal (`Home > Manajemen Jadwal`):**
   - Header: Judul + tombol Primary `Tambah Jadwal` (membuka **Form Modal**).
   - Filter: Periode, Hari, Kelas, Ruangan.
   - Tabel: Hari, Jam (`tabular-nums`), Kelas, Guru Pengajar, Ruangan, Periode, Aksi (`Edit` via Modal, `Hapus` via Confirmation Modal).
   - **UX Validasi Bentrok:** Ketika jadwal bentrok (ruangan sama atau guru sama pada hari/periode/jam beririsan), banner error berwarna merah lembut muncul di dalam Form Modal menjelaskan secara spesifik konflik dengan kelas/ruangan/guru mana.
7. **Manajemen Pendaftaran (`Home > Manajemen Pendaftaran`):**
   - Filter cepat tab status: `Semua`, `Pending`, `Approved`, `Rejected` + filter Kelas & pencarian Siswa.
   - Tabel: Tanggal Pengajuan, Nama Siswa, Kelas & Kategori, Sisa Kuota Kelas (`tabular-nums`), Status, Aksi:
     - Untuk status `Pending`: tombol `Setujui` (membuka **Confirmation Modal** yang menampilkan sisa kuota aktual sebelum approve) dan tombol `Tolak` (membuka **Form Modal** untuk mengisi alasan penolakan).
     - Untuk status `Approved`/`Rejected`: tombol `Detail` (menampilkan siapa verifikator, waktu verifikasi, dan alasan jika ditolak).
8. **Manajemen Nilai (`Home > Manajemen Nilai`):**
   - Header: Judul + tombol Primary `Tambah Nilai` (membuka **Form Modal**).
   - Filter: Kelas, Kategori, Periode, Guru, Search Siswa.
   - Tabel: Siswa, Kelas, Periode, Skor & Predikat, Diperbarui Oleh (Guru/Superadmin + tanggal), Aksi (`Koreksi` via Form Modal, `Detail` via Detail Modal, `Hapus` via Confirmation Modal).
9. **Laporan (`Home > Laporan`):**
   - Navigasi sub-tab bersih di atas area konten (5 jenis rekap sesuai `summary.md`):
     1. `Data Siswa`
     2. `Data Guru`
     3. `Kelas & Pendaftaran`
     4. `Jadwal Pembelajaran`
     5. `Nilai & Evaluasi`
   - Toolbar laporan: Filter Periode / Kategori / Kelas + tombol Secondary `Cetak` (`window.print()` dengan stylesheet `@media print` yang menyembunyikan sidebar & topbar) dan `Export CSV`.
10. **Pengaturan Sistem (`Home > Pengaturan Sistem`):**
    - Halaman form terstruktur (`max-w-2xl`) terbagi dalam 3 kartu berurutan:
      - **Identitas Akademi:** Nama Akademi, Tagline, Deskripsi, Alamat, Kontak, Jam Operasional, Upload Logo.
      - **Operasional:** Nama Periode Aktif.
      - **Kebijakan Akses:** Toggle switch sederhana untuk `Izinkan Guru Menginput Nilai` dan `Buka Registrasi Siswa Publik` lengkap dengan keterangan dampak langsung di bawah tiap toggle.
    - Footer form: tombol Primary `Simpan Pengaturan`.

---

## 9. Responsivitas & Perilaku Breakpoint

| Breakpoint | Sidebar | Topbar & Breadcrumb | Grid & Tabel |
| :--- | :--- | :--- | :--- |
| **Desktop (`>= 1024px`)** | Fixed `240px` di kiri. Hamburger men-toggle collapse/expand sidebar (`240px` ↔ `0px`). | Breadcrumb penuh (`Home > Menu > Detail`) + profil di kanan. | KPI 3–4 kolom, Katalog 3 kolom, Tabel penuh tanpa terpotong. |
| **Tablet (`768px–1023px`)** | Tersembunyi default; muncul sebagai slide-over drawer via Hamburger. | Breadcrumb penuh/terpotong rapi + profil di kanan. | KPI 2–3 kolom, Katalog 2 kolom, Tabel `overflow-x-auto`. |
| **Mobile (`< 768px`)** | Tersembunyi default; slide-over drawer `w-64` dengan backdrop gelap via Hamburger. | Breadcrumb ringkas (induk langsung `>` aktif) + inisial/nama pendek user. | KPI 1–2 kolom, Katalog 1 kolom, Filter bertumpuk rapi, Modal `mx-4 w-full`, Tabel scrollable horizontal. |

---

## 10. Checklist Kualitas Implementasi UI/UX (QA Sign-Off)

Sebelum setiap halaman dinyatakan selesai (*Done*), tim wajib memverifikasi daftar berikut:
- [ ] **Sidebar Padding:** Container sidebar menggunakan `px-2` dan item child menggunakan `px-2.5 py-2` (rapat, presisi, tidak boros ruang).
- [ ] **Fixed Sidebar & Topbar:** Sidebar tetap di tempat saat konten di-scroll; Topbar sticky `h-14`; tombol Hamburger berfungsi di desktop (collapse/expand) dan mobile (drawer).
- [ ] **Zero Tombol "Kembali":** Tidak ada satupun tombol `← Kembali` / `Kembali ->` di halaman manapun; semua sub-halaman menggunakan Breadcrumb `Home > ...` yang dapat diklik.
- [ ] **Minimal Icon:** Tidak ada ikon acak pada kartu KPI, judul halaman, badge status, maupun tombol aksi standar.
- [ ] **Button Consistency:** Semua tombol memakai komponen seragam (tinggi `h-8`/`h-9`/`h-10`, warna & radius identik, urutan `Batal` di kiri dan aksi utama di kanan pada form/modal).
- [ ] **Modal Discipline:** Konfirmasi, Tolak pendaftaran, Kategori, Jadwal, dan Input/Koreksi Nilai berjalan mulus di dalam modal termasuk penanganan error validasi/bentrok tanpa menutup modal secara tiba-tiba.
- [ ] **Tabular Numbers & Print Mode:** Angka jadwal, kuota, dan nilai menggunakan `tabular-nums`; halaman Laporan bersih saat dicetak (`@media print` menyembunyikan sidebar, topbar, dan filter).
