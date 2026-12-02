# KampusLMS — Kelompok A07

**KampusLMS (Learning Management System)** adalah aplikasi web manajemen pembelajaran akademik berbasis **Laravel 12** untuk mata kuliah **SI2514024 - Pemrograman Web** (Semester 5, Ganjil 2026/2027) yang menangani pengelolaan pengguna, mata kuliah, distribusi materi privat, pengumpulan dan penilaian tugas, notifikasi asinkron, serta REST API untuk integrasi eksternal.

* **Tautan aplikasi live:** [https://kampuslms-kelompok-a07-production.up.railway.app](https://kampuslms-kelompok-a07-production.up.railway.app)
* **Status:** Live (HTTPS / SSL aktif di Railway.app)

---

## Anggota

Tabel berikut mencerminkan pembagian peran dan kontribusi nyata berdasarkan riwayat repositori (`git shortlog -sn --branches` / `git shortlog -sn HEAD`):

| No | Nama & NIM | Akun Git / GitHub | Jumlah Commit | Peran Utama | Rincian Tanggung Jawab & Kontribusi Nyata |
|:--:|---|---|:---:|---|---|
| 1 | **Patra Ananda**<br>`10241061` | `Traa897` / `Patralysne` | 154 | **Lead Backend, Security & DevOps Engineer** | • **DevOps & Deployment:** Arsitektur deployment Railway (`Dockerfile`, Apache + PHP 8.4, HTTPS `trustProxies`, startup worker loop) dan `docs/deployment.md`.<br>• **Fitur & Performa:** Sistem penilaian idempotent & fitur diferensiasi ekspor/impor CSV (`GradeController`, `GradeExport`), optimasi N+1 rekap nilai, seeder akademik, validasi deadline & email domain `@kampuslms.test`, serta rekap nilai admin.<br>• **Keamanan & UI:** Otorisasi API Policy/Gate, halaman login & error kustom (`403`, `404`, `419`, `500`), perbaikan notifikasi ganda & flash banner ganda, serta responsivitas mobile. |
| 2 | **Nabil Hafidz Mubarok**<br>`10241055` | `10241055-cpu` / `nabilh4fidz-png` / `Nabil Barok` | 83 | **Backend, API & Performance Engineer** | • **Notifikasi & Cache:** Lonceng notifikasi navbar, kotak masuk & polling `unread-count` (`NotificationController`), caching statistik dashboard (`DashboardController`) dengan invalidasi otomatis, serta konfigurasi database queue.<br>• **Performa & Konsistensi:** Benchmark query sebelum/sesudah (`docs/performa.md`), penambahan opsi `allow_late` pada form web tugas, penyeragaman istilah dan format tanggal lokal.<br>• **REST API & Docs:** Penyusunan dan dokumentasi kontrak REST API `/api/v1` (`docs/api.md`). |
| 3 | **Nur Diah Indah Claryza**<br>`10241059` | `winniendah` / `Indah_59` / `Nur Diah Indah Claryza` | 59 | **Backend Feature, Queue & Security Support** | • **Monitoring Tugas:** Halaman status pengumpulan tugas dosen (`AssignmentController@submissions` beserta pencarian nama/NIM dan filter status).<br>• **Queue & Database:** Penanganan retry & logging error pada queue listener (`$tries`, `$backoff`, `failed()`), serta migrasi indeks performa database (`2026_11_01_000090_add_performance_indexes.php`).<br>• **Docs & Audit:** Penyusunan dokumentasi keamanan (`docs/keamanan.md`) dan audit performa. |
| 4 | **Nova Kartika Candra**<br>`10241057` | `novakrtkaa` / `Nova Kartika Candra` | 37 | **Notification Events, Storage Security & QA Tester** | • **Event & Notifikasi:** Implementasi event, listener, dan notifikasi database (`AssignmentPublished`, `SubmissionGraded`, `NewAssignmentNotification`, `GradeReleasedNotification`).<br>• **Keamanan Berkas & Query:** Pembersihan berkas fisik aman pada penghapusan submission, assignment, dan course (mencegah *storage leak*), serta optimasi query `withCount` course/assignment.<br>• **Testing & QA:** Feature test keamanan (`SubmissionSecurityTest`) dan QA navigasi mobile. |

> **Catatan `git shortlog`:** Angka di atas tercatat dari `git shortlog -sn --branches` pada branch aktif sebelum commit pembaruan ini: `Traa897` (114) + `Patralysne` (40) = `154`; `10241055-cpu` (49) + `nabilh4fidz-png` (20) + `Nabil Barok` (14) = `83`; `winniendah` (35) + `Indah_59` (14) + `Nur Diah Indah Claryza` (10) = `59`; `novakrtkaa` (29) + `Nova Kartika Candra` (8) = `37`.

---

## Fitur

### Wajib
* **F1 — Autentikasi & Role:** Login, logout, lupa/reset kata sandi, *rate limiting* percobaan login (`throttle:login`), serta pembatasan akses 3 peran (`admin`, `dosen`, `mahasiswa`) via middleware role, Gate, dan Policy (`CoursePolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`).
* **F2 — Manajemen Pengguna:** Admin melakukan CRUD pengguna, menetapkan peran secara eksplisit (anti mass assignment), dan membatasi domain email akun baru/edit ke `@kampuslms.test`.
* **F3 — Mata Kuliah:** Admin melakukan CRUD mata kuliah serta menugaskan dosen pengampu (`lecturer_id`).
* **F4 — Enrollment:** Admin dan dosen pengampu mengelola pendaftaran mahasiswa; mahasiswa hanya melihat mata kuliah yang diikutinya.
* **F5 — Materi:** Dosen mengunggah materi (berkas PDF/PPTX/DOCX di disk privat `local` atau tautan eksternal); mahasiswa dapat mengunduh dan mempratinjau berkas secara aman lewat Policy.
* **F6 — Tugas:** Dosen membuat tugas berstatus `draft`/`published` dengan batas waktu (`due_at` tidak boleh di masa lalu) dan opsi `allow_late`; mahasiswa mengumpulkan berkas dengan status otomatis (`belum` / `terkumpul` / `terlambat` dihitung jam server) serta revisi idempotent (`updateOrCreate`).
* **F7 — Penilaian:** Dosen pengampu memberikan nilai dan umpan balik secara idempotent (`updateOrCreate`); mahasiswa hanya melihat nilainya sendiri.
* **F8 — Rekap Nilai:** Halaman rekap nilai per mata kuliah (tampilan dosen & admin) dan riwayat nilai per mahasiswa (`GradeController@myGrades`).
* **F9 — Notifikasi:** Notifikasi in-app saat tugas dipublikasikan dan saat nilai keluar, diproses secara asinkron lewat *database queue* (`ShouldQueue`) dengan lonceng navbar, polling 30 detik, dan proteksi IDOR saat menandai dibaca.
* **F10 — Dashboard:** Ringkasan akademik sesuai peran masing-masing pengguna dengan caching statistik (`Cache::remember`) dan invalidasi otomatis via lifecycle hook model.

### Diferensiasi
* **Ekspor & Impor Nilai Massal CSV (`GradeExport`):** Dosen dapat mengekspor rekap nilai seluruh mahasiswa per mata kuliah ke CSV (dengan proteksi CSV formula injection) dan mengimpor nilai/feedback massal per tugas, disertai pencatatan riwayat ke tabel `grade_exports`.
* **Monitoring Pengumpulan Tugas Dosen:** Rekap status pengumpulan (`Sudah mengumpulkan`, `Terlambat`, `Belum mengumpulkan`) dengan pencarian nama/NIM, filter status, serta pratinjau berkas inline di browser.

---

## Teknologi

Laravel 12 (`^12.0`), PHP (`^8.2`, produksi `8.4`), MySQL 8 (produksi) / SQLite (pengembangan lokal & test), **Blade** (Blade Template + Tailwind CSS + Vite), **Laravel Sanctum** (Bearer token `/api/v1`), **queue database** (`QUEUE_CONNECTION=database`), PHPUnit (`^11.5`), Laravel Pint (`^1.13`), dan Laravel Debugbar (`^4.4`).

---

## Instalasi lokal

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/LvynePaz/kampuslms-kelompok-A07.git
   cd kampuslms-kelompok-A07
   ```
2. **Install dependensi PHP dan Node.js:**
   ```bash
   composer install
   npm install && npm run build
   ```
3. **Konfigurasi file `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Secara default `.env.example` memakai `DB_CONNECTION=sqlite`, `APP_TIMEZONE=Asia/Makassar`, `APP_LOCALE=id`, dan `QUEUE_CONNECTION=database`. Pastikan berkas `database/database.sqlite` tersedia jika memakai SQLite.)*
4. **Jalankan migrasi dan seeder:**
   ```bash
   php artisan migrate:fresh --seed
   ```
5. **Jalankan server lokal dan queue worker pada terminal terpisah:**
   ```bash
   php artisan serve
   php artisan queue:work --tries=3 --backoff=10
   ```

---

## Akun demo

Seluruh akun demo di bawah ini dibuat oleh `DemoAccountSeeder` untuk pengujian lokal dan demo:

| Peran | Email | Kata Sandi |
|---|---|---|
| Admin | `admin@kampuslms.test` | `password` |
| Dosen | `dosen@kampuslms.test` | `password` |
| Mahasiswa | `mahasiswa@kampuslms.test` | `password` |

Seeder khusus 3 akun demo (aman dijalankan ulang):
```bash
php artisan db:seed --class=DemoAccountSeeder --force
```

*(Catatan: untuk lingkungan produksi nyata, kredensial default wajib diganti melalui environment atau manajemen user Admin; lihat [`docs/deployment.md`](docs/deployment.md).)*

---

## Menjalankan test

Pengujian otomatis PHPUnit menggunakan SQLite in-memory (diatur di `phpunit.xml`):

```bash
php artisan test
```

Pemeriksaan gaya kode dengan Laravel Pint:
```bash
./vendor/bin/pint --test
```

Skrip pengujian otorisasi & REST API (saat server berjalan):
```bash
chmod +x scripts/test-authz.sh scripts/test-api.sh
./scripts/test-authz.sh
./scripts/test-api.sh
```

---

## Deployment

Aplikasi dideploy ke **Railway.app** menggunakan container Docker (**Apache + PHP 8.4**), database **MySQL 8**, terminasi HTTPS penuh (`trustProxies(at: '*')`), serta loop worker `php artisan queue:work --sleep=3 --tries=3 --memory=128` di startup container untuk memproses antrean latar belakang.

* **URL Produksi:** [https://kampuslms-kelompok-a07-production.up.railway.app](https://kampuslms-kelompok-a07-production.up.railway.app)
* **Panduan & Analisis Kendala:** [`docs/deployment.md`](docs/deployment.md)

---

## Struktur dokumentasi

- [`docs/api.md`](docs/api.md) — kontrak endpoint RESTful API `/api/v1` dan contoh request/response
- [`docs/keamanan.md`](docs/keamanan.md) — titik rawan IDOR, storage privat, dan mekanisme pengamanan
- [`docs/performa.md`](docs/performa.md) — pengukuran sebelum/sesudah optimasi N+1, `EXPLAIN`, indexing, dan strategi cache
- [`docs/deployment.md`](docs/deployment.md) — arsitektur server produksi Railway, langkah deployment, dan kendala
- [`docs/debugging.md`](docs/debugging.md) — catatan investigasi bug nyata dan test regresi
- [`docs/integrasi.md`](docs/integrasi.md) — hasil uji alur penuh di server produksi serta catatan perbaikannya
