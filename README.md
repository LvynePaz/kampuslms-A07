# KampusLMS - Kelompok A07

Aplikasi Learning Management System (LMS) perkuliahan berbasis **Laravel 12** untuk mata kuliah **SI2514024 - Pemrograman Web** (Semester 5, Ganjil 2026/2027).

**Aplikasi Live (HTTPS):** [https://kampuslms-kelompok-a07-production.up.railway.app](https://kampuslms-kelompok-a07-production.up.railway.app)

---

## Anggota

Pembagian kontribusi berikut disusun sesuai riwayat commit di repositori (`git shortlog -sn`):

| Nama | NIM | Akun Git (`git shortlog`) | Bagian yang Dikerjakan |
|---|---|---|---|
| **Patra Ananda** | 10241061 | `Traa897`, `Patralysne` | Arsitektur deployment Railway (`Dockerfile`, HTTPS proxy, worker loop), fitur penilaian idempotent & diferensiasi ekspor/impor CSV (`GradeExport`), optimasi N+1 rekap nilai, otorisasi API Policy/Gate, seeder akademik, halaman login & error kustom (`403`, `404`, `419`, `500`), perbaikan notifikasi ganda/link detail & flash banner ganda |
| **Nabil Hafidz Mubarok** | 10241055 | `10241055-cpu`, `nabilh4fidz-png`, `Nabil Barok` | Lonceng notifikasi navbar, kotak masuk notifikasi & polling `unread-count` (`NotificationController`), caching statistik dashboard (`DashboardController`), konfigurasi database queue & benchmark performa, toggle `allow_late` web, konsistensi istilah/tanggal, serta dokumentasi kontrak API (`docs/api.md`) |
| **Nur Diah Indah Claryza** | 10241059 | `winniendah`, `Indah_59`, `Nur Diah Indah Claryza` | Halaman monitoring pengumpulan tugas dosen (`AssignmentController@submissions` + pencarian & filter status), penanganan retry & logging error pada queue listener (`$tries`, `$backoff`, `failed()`), migrasi index performa database, serta dokumentasi keamanan deployment & performa |
| **Nova Kartika Candra** | 10241057 | `novakrtkaa`, `Nova Kartika Candra` | Event, listener, dan notifikasi database (`AssignmentPublished`, `SubmissionGraded`, `NewAssignmentNotification`, `GradeReleasedNotification`), pembersihan berkas fisik aman pada penghapusan submission/assignment/course (anti storage leak), optimasi query `withCount` course/assignment, QA navigasi mobile, dan feature test keamanan (`SubmissionSecurityTest`) |

---

## Fitur

### Wajib
1. **Autentikasi & Kontrol Akses 3 Peran (`admin`, `dosen`, `mahasiswa`):**
   - Manajemen pengguna dan mata kuliah terpusat oleh Admin (registrasi mandiri publik dinonaktifkan).
   - Otorisasi berbasis middleware role, Gate, dan Policy (`CoursePolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`) untuk mencegah IDOR.
2. **Manajemen Materi & Tugas Perkuliahan:**
   - Unggah materi bertipe berkas privat atau tautan eksternal (`MaterialController`).
   - Pembuatan tugas berstatus `draft`/`published`, batas waktu (`due_at`), dan kebijakan keterlambatan (`allow_late`).
3. **Pengumpulan Berkas Privat & Penilaian Idempotent:**
   - Penyimpanan berkas di disk privat `local` (`storage/app/private/`) dengan nama acak hash (anti path traversal dan kebocoran URL publik) serta validasi MIME.
   - Perhitungan `is_late` mutlak di sisi server (`now()->gt($assignment->due_at)`).
   - Pengumpulan ulang dan pemberian nilai bersifat idempotent (`updateOrCreate`) dan langsung membersihkan berkas lama di disk.
4. **Notifikasi In-App Asinkron (Queue):**
   - Pengiriman notifikasi tugas dipublikasikan dan nilai dirilis secara asinkron lewat `ShouldQueue` (`QUEUE_CONNECTION=database`), dilengkapi lonceng navbar + polling 30 detik dan proteksi IDOR saat menandai dibaca.
5. **RESTful API (`/api/v1`) dengan Laravel Sanctum:**
   - Autentikasi Bearer token, API Resource terstandar, dan rate limiting pada login serta endpoint API.
6. **Halaman Error Kustom & Ketahanan Produksi:**
   - Tampilan error seragam untuk `403`, `404`, `419`, dan `500` tanpa query database tambahan.

### Diferensiasi
1. **Ekspor & Impor Nilai Massal CSV (`GradeExport`):**
   - Dosen dapat mengekspor rekap nilai seluruh mahasiswa per mata kuliah ke CSV dan mengimpor nilai/feedback massal per tugas dengan pencatatan riwayat ke tabel `grade_exports`.
2. **Monitoring Pengumpulan Tugas Dosen & Rekap Nilai:**
   - Rekap status pengumpulan (`Tepat Waktu`, `Terlambat`, `Belum Kumpul`) dengan pencarian nama/NIM dan filter status, serta tampilan rekap nilai per mata kuliah bebas N+1 query.

---

## Teknologi

- **Backend:** PHP 8.2+ (produksi container PHP 8.4), Laravel 12.x
- **Database:** SQLite (pengembangan lokal & pengujian) / MySQL 8 (server produksi Railway)
- **Frontend:** Laravel Blade, Tailwind CSS, Vite
- **API & Auth:** Laravel Breeze (session web), Laravel Sanctum (Bearer token `/api/v1`)
- **Background Job & Cache:** Queue driver `database` (`jobs`, `failed_jobs`, `notifications`), Cache driver `database`

---

## Instalasi Lokal

1. Clone repositori dan masuk ke direktori proyek:
   ```bash
   git clone https://github.com/LvynePaz/kampuslms-kelompok-A07.git
   cd kampuslms-kelompok-A07
   ```
2. Pasang dependensi PHP dan frontend:
   ```bash
   composer install
   npm install
   npm run build
   ```
3. Salin konfigurasi environment dan buat application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Secara default `.env.example` memakai `DB_CONNECTION=sqlite`, `APP_TIMEZONE=Asia/Makassar`, `APP_LOCALE=id`, dan `QUEUE_CONNECTION=database`. Pastikan file `database/database.sqlite` sudah tersedia jika memakai SQLite.)*
4. Jalankan migrasi dan seeder data demo/akademik:
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan server lokal dan worker antrean pada terminal terpisah agar notifikasi diproses:
   ```bash
   php artisan serve
   php artisan queue:work --tries=3 --backoff=10
   ```
   *(Atau ubah sementara `QUEUE_CONNECTION=sync` di `.env` lokal jika ingin menguji notifikasi tanpa menyalakan worker.)*

---

## Akun Demo

Akun berikut tersedia dari `DemoAccountSeeder` untuk pengujian lokal dan demo:

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@kampuslms.test` | `password` |
| Dosen | `dosen@kampuslms.test` | `password` |
| Mahasiswa | `mahasiswa@kampuslms.test` | `password` |

*(Catatan: untuk lingkungan produksi nyata, kredensial default wajib diganti melalui environment atau manajemen user Admin; lihat `docs/deployment.md`.)*

---

## Menjalankan Test

Jalankan seluruh automated test suite PHPUnit:

```bash
php artisan test
```

Untuk memeriksa format kode PHP dengan Laravel Pint:

```bash
./vendor/bin/pint --test
```

Untuk memeriksa dan memproses job antrean yang gagal saat menjalankan queue worker:

```bash
php artisan queue:failed
php artisan queue:retry all
```

---

## Deployment

Aplikasi di-deploy ke **Railway** menggunakan `Dockerfile` berbasis `php:8.4-apache`:
- Document root diarahkan ke `/var/www/html/public` dengan `mpm_prefork` dan `mod_rewrite` aktif.
- Variabel proxy (`trustProxies(at: '*')`) dan deteksi `X-Forwarded-Proto` disiapkan untuk terminasi HTTPS Railway.
- Saat container menyala, startup script menjalankan `config:clear`, `route:clear`, `view:clear`, migrasi & seeder, loop worker `php artisan queue:work --sleep=3 --tries=3 --memory=128`, lalu `apache2-foreground`.

Detail konfigurasi lengkap tersedia di [docs/deployment.md](docs/deployment.md).

---

## Struktur Dokumentasi

- [docs/api.md](docs/api.md) - Kontrak endpoint RESTful API `/api/v1` dan contoh request/response
- [docs/keamanan.md](docs/keamanan.md) - Pemetaan titik rawan IDOR, storage privat, dan mekanisme pengamanan
- [docs/performa.md](docs/performa.md) - Pengukuran sebelum/sesudah optimasi N+1, `EXPLAIN`, indexing, dan strategi cache
- [docs/deployment.md](docs/deployment.md) - Arsitektur server produksi Railway, langkah deployment, dan kendala
- [docs/debugging.md](docs/debugging.md) - Catatan investigasi bug nyata dan test regresi
- [docs/integrasi.md](docs/integrasi.md) - Hasil uji alur penuh di server produksi serta catatan perbaikannya
