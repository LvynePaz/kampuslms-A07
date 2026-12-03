# KampusLMS — Kelompok A07

**KampusLMS (Learning Management System)** adalah aplikasi web manajemen pembelajaran akademik berbasis **Laravel 12** untuk mata kuliah **SI2514024 - Pemrograman Web** (Semester 5, Ganjil 2026/2027) yang menangani pengelolaan pengguna, mata kuliah, distribusi materi privat, pengumpulan dan penilaian tugas, notifikasi asinkron, serta REST API untuk integrasi eksternal.

* **Tautan aplikasi live:** [https://kampuslms-kelompok-a07-production.up.railway.app](https://kampuslms-kelompok-a07-production.up.railway.app)
* **Status:** Live (HTTPS / SSL aktif di Railway.app)

---

## Anggota

Tabel berikut mencerminkan pembagian peran dan kontribusi nyata berdasarkan riwayat repositori (`git shortlog -sn --branches` / `git shortlog -sn HEAD`):

| No | Nama & NIM | Akun Git / GitHub | Peran Utama | Bagian yang Dikerjakan |
|:--:|---|---|---|---|
| 1 | **Patra Ananda**<br>`10241061` | `Traa897` / `Patralysne` | **Backend, Keamanan & Deployment** | • **Deployment & Server:** Setup Railway (`Dockerfile`, Apache + PHP 8.4, HTTPS proxy, worker antrean), perbaikan `419 page expired`, redirect dashboard tamu, zona waktu `Asia/Makassar`, test di CI, seeder > 100 data (`AcademicSeeder`), dan `docs/deployment.md`.<br>• **Fitur & Validasi:** Ekspor/impor CSV nilai (`GradeExport`), rekap nilai admin, kelola mahasiswa oleh dosen (`enrollStudent`/`removeStudent`), validasi tenggat tugas & email `@kampuslms.test`, serta sapaan login pertama (`last_login_at`).<br>• **Keamanan & Tampilan:** Policy/Gate API, halaman login & lupa kata sandi split-screen, error page kustom (`403`–`500`), perbaikan notifikasi/flash ganda, pagination rata tengah, konsistensi lebar tabel/form, dan responsivitas HP serta desktop (`docs/keamanan.md`, `docs/debugging.md`, `docs/integrasi.md`). |
| 2 | **Nabil Hafidz Mubarok**<br>`10241055` | `10241055-cpu` / `nabilh4fidz-png` / `Nabil Barok` | **Backend, API & Performa** | • **Notifikasi & Cache:** Lonceng notifikasi navbar, inbox & polling `unread-count`, cache statistik dashboard, serta setup database queue.<br>• **Performa & Konsistensi:** Benchmark query (`docs/performa.md`), opsi `allow_late` di form tugas, dan penyeragaman istilah/tanggal.<br>• **REST API:** Penyusunan dan dokumentasi kontrak API `/api/v1` (`docs/api.md`). |
| 3 | **Nur Diah Indah Claryza**<br>`10241059` | `winniendah` / `Indah_59` / `Nur Diah Indah Claryza` | **Backend, Antrean & Keamanan** | • **Monitoring Tugas:** Halaman status pengumpulan tugas dosen beserta pencarian dan filter status.<br>• **Antrean & Database:** Penanganan retry & log error pada queue listener (`$tries`, `$backoff`, `failed()`) dan migrasi indeks performa.<br>• **Dokumentasi:** Penyusunan `docs/keamanan.md` dan audit performa. |
| 4 | **Nova Kartika Candra**<br>`10241057` | `novakrtkaa` / `Nova Kartika Candra` | **Notifikasi, Keamanan Berkas & Pengujian** | • **Event & Notifikasi:** Event, listener, dan notifikasi database untuk tugas baru dan rilis nilai.<br>• **Keamanan Berkas:** Penghapusan berkas fisik aman saat submission/tugas/matkul dihapus serta optimasi `withCount`.<br>• **Pengujian & QA:** Feature test keamanan (`SubmissionSecurityTest`) dan pengecekan tampilan mobile. |

> **Catatan `git shortlog -sn --branches`:**  
   117  Traa897
    49  10241055-cpu
    40  Patralysne
    35  winniendah
    29  novakrtkaa
    20  nabilh4fidz-png
    14  Indah_59
    14  Nabil Barok
    10  Nur Diah Indah Claryza
     8  Nova Kartika Candra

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
