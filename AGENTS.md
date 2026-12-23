# AGENTS.md — Panduan Pengembangan KOSTPRO

Dokumen ini menjadi acuan utama bagi agen AI dan developer saat melanjutkan pengembangan **KOSTPRO** di Antigravity. Ikuti urutan fase, konvensi kode, dan aturan orkestrasi *skills* di bawah ini secara disiplin.

## 1. Identitas Proyek & Aturan Rebranding

- **Nama Resmi Aplikasi**: **KOSTPRO**
- **Asal Codebase**: Migrasi dari repositori lama `Kel-1-Manajement-Kost` ke repositori pribadi baru.
- **Target Rebranding**: Seluruh penamaan lama yang tidak konsisten (`KelolaKos`, `KelolaKost`, `KostPro`, `Laravel`, `Sistem Manajemen Kost`) wajib diseragamkan menjadi **KOSTPRO** pada:
  - `resources/views/layouts/dashboard.blade.php` (`<title>` dan teks brand di sidebar)
  - `resources/views/login.blade.php` (`<title>` dan `.brand-name`)
  - `config/app.php` (nilai default `APP_NAME`)
  - `.env.example` (`APP_NAME=KOSTPRO`)
  - `README.md` (judul dan dokumentasi instalasi proyek)

## 2. Arsitektur & Konvensi Teknis

- **Stack Utama**: Laravel 12, PHP 8.2+, Laravel Sanctum 4, **Blade + Alpine.js (via Vite 7) + CSS Modular (`public/css/`)** tanpa mengimpor Tailwind CSS (`resources/css/app.css`) ke layout, PHPUnit 11, Docker multi-stage (Node 22 + PHP 8.2 Apache di port `10000`).
- **Keputusan Resmi Frontend (Fase 4.0–4.4)**:
  - Seluruh halaman UI KOSTPRO menggunakan **Blade + Alpine.js (`resources/js/app.js` dimuat lewat `@vite(['resources/js/app.js'])`) + CSS Modular di `public/css/`**.
  - **Dilarang** mengimpor Tailwind CSS (`resources/css/app.css`) ke layout Blade agar tidak memicu konflik CSS reset dengan halaman yang sudah berjalan.
  - Gunakan shared design tokens dan komponen reusable (`.kp-badge`, `.kp-skeleton`, `.kp-empty`) di `public/css/dashboard.css` serta bridge global `window.KostProUI.toast(message, type)` untuk notifikasi lintas Vanilla JS & Alpine.js.
- **Konvensi Bahasa**:
  - Gunakan **Bahasa Indonesia** untuk nama entitas domain, kolom tabel, route, pesan validasi, dan teks UI (`Kamar`, `Penghuni`, `Penghunian`, `Tagihan`, `Pembayaran`, `AlokasiPembayaran`, `PengaturanSewa`, `Komplain`).
  - Gunakan **Bahasa Inggris** standar Laravel hanya untuk konvensi framework (`User`, `StorePembayaranRequest`, `Controller`, `Service`, `Middleware`).
- **Kontrak API Wajib Dijaga**:
  - Seluruh endpoint di `routes/api.php` dibungkus `ApiContractMiddleware` dengan format JSON seragam (`message`, `data`, serta `error.{code,message,status,details}`).
  - **Dilarang** mengubah struktur payload/response endpoint yang sudah ada tanpa memperbarui test terkait dan mendokumentasikannya.
- **Standar Database**:
  - **Opsi A — TiDB Cloud Starter (MySQL-compatible, gratis)**: Langsung kompatibel dengan `pdo_mysql` di `Dockerfile` dan sertifikat TLS `storage/certs/isrgrootx1.pem`.
  - **Opsi B — Supabase Free Tier (PostgreSQL)**: Wajib menambahkan `libpq-dev` + `pdo_pgsql` di `Dockerfile`, menggunakan connection pooler, dan memverifikasi seluruh migrasi (khususnya migrasi perubahan `enum` pada `users.role`). Tidak ada raw SQL khusus MySQL di folder `app/`.

## 3. Roadmap Eksekusi Berurutan

Kerjakan satu fase pada satu waktu. Jangan melompat ke fitur baru sebelum fase sebelumnya terverifikasi bersih.

| Fase | Fokus Utama | Pekerjaan Spesifik | Kriteria Lulus |
| :--- | :--- | :--- | :--- |
| **Fase 0** | **Baseline, Repo Pribadi & Rebranding** | Clone repo asal, arahkan `origin` ke repo pribadi, buat branch `dev`, jalankan test awal, lalu seragamkan brand ke **KOSTPRO**. | Semua test awal hijau; seluruh tampilan & config menampilkan **KOSTPRO**. |
| **Fase 1** | **Keamanan, Bug Route & Kebersihan Repo** | Proteksi `/komplain` dengan middleware `auth` + `pemilik`; tangani route tanpa view (`/penyewa`, `/pengaturan-sewa`, `/penghuni/dashboard`); hapus import `KosController` yang tidak ada di `routes/api.php`; hapus file sisa (`ntent Dockerfile`, `Untitled-1.yaml`, sisa `Product`, `resources/views/layouts/app.blade`, `components/header.blade.php` & `footer.blade.php` kosong, duplikat folder Postman). | Tidak ada route web yang melempar error view hilang; `/komplain` tidak bisa diakses publik; repo bersih dari file sisa. |
| **Fase 2** | **Finalisasi Database** | Tetapkan TiDB Cloud Starter atau migrasi ke Supabase (sesuaikan `Dockerfile` dan `.env.example` bila pindah ke PostgreSQL). | `php artisan migrate:fresh --seed` dan `php artisan test` lulus 100%. |
| **Fase 3** | **Refactor Arsitektur Bertahap** | Pecah `PembayaranController.php` (1.886 baris) dan `PenghunianController.php` (916 baris) secara bertahap ke `App\Http\Requests\*` dan `App\Services\*`. | Controller tipis (< 250 baris/file idealnya); seluruh Feature & Unit Test tetap lulus tanpa perubahan kontrak API. |
| **Fase 4** | **Fitur Baru & Desain UI KOSTPRO** | Bangun fitur **Komplain & Kerusakan** (migrasi, model, API, UI), lengkapi halaman **Pengaturan Sewa**, dan bangun **Portal Penghuni** (dashboard + endpoint API khusus role `penghuni`). | Fitur baru memiliki Feature Test sendiri dan lolos audit desain visual. |

## 4. Orkestrasi Skills di Antigravity

Gunakan *skills* sesuai konteks fasenya—hindari mengaktifkan seluruh skill sekaligus dalam satu prompt:

- **Fase 1–3 (Backend, Cleanup & Refactor) → Gunakan `ponytail`**
  - Fokus pada kebersihan kode, *separation of concerns* (`Controller` → `FormRequest` → `Service` → `Model`), penamaan konsisten, dan penghapusan kode duplikat.
  - Kerjakan **maksimal 1 controller atau 1 modul per sesi** agar diff mudah ditinjau.
- **Fase 4a (Perancangan & Implementasi UI KOSTPRO) → Gunakan `ui/ux promax`**
  - Ikuti *design system* **KOSTPRO** yang ditetapkan pada Fase 4.0 (palet Emerald Green `#006948`/`#007042`/`#E4F8ED`, Navy Ink `#0B1C30`, permukaan terang `#F7F8FC`/`#FFFFFF`, aksen Rose `#E21E49`, tipografi Plus Jakarta Sans + Inter, komponen kartu/tabel/form, `.kp-skeleton`, `.kp-empty`, `.kp-badge`).
  - Seluruh styling tetap memakai **Blade + Alpine.js + CSS Modular di `public/css/`** tanpa mengimpor Tailwind CSS.
- **Fase 4b (Audit Visual Anti AI Slop) → Gunakan `impeccable`**
  - Jalankan sebagai **sesi audit terpisah** setelah halaman selesai diimplementasikan.
  - Fokus memeriksa kontras WCAG, ritme *spacing*, hirarki visual, keterbacaan tabel data, dan penghapusan elemen dekoratif generik khas *AI slop*, lalu perbaiki hanya berdasarkan temuan audit.

## 5. Guardrails Wajib untuk Agen

1. **Wajib Jalankan Test**: Setiap perubahan backend, migrasi, atau refactor wajib diakhiri dengan `php artisan test`. Jangan menganggap tugas selesai jika ada test yang gagal.
2. **Dilarang Menulis Ulang Sekaligus (*No Big-Bang Rewrite*)**: Refactor dilakukan bertahap per method/fitur dengan commit kecil yang mudah di-revert.
3. **Jaga Integritas Data & Kontrak**: Jangan mengubah logika perhitungan DP, tenggat (`TenggatSewaService`), atau alokasi pembayaran (`TagihanService`) tanpa test kasus uji yang memverifikasinya.
4. **Dilarang Menyimpan Kredensial**: Jangan pernah commit file `.env`, password database, atau token API ke repositori.
5. **Bekerja di Branch Fitur**: Jangan push langsung ke `main`; gunakan branch per tugas (misalnya `chore/rebrand-kostpro`, `fix/security-routes`, `refactor/pembayaran-controller`, `feat/komplain`).
