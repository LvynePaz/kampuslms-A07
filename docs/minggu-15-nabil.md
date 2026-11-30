# Catatan Individu Minggu 15 - Nabil Hafidz Mubarok (10241055)

**Mata Kuliah:** SI2514024 - Pemrograman Web  
**Proyek:** KampusLMS (Kelompok A07)  
**Topik:** Integrasi Proyek, Uji Ketahanan, Konsistensi, dan Dokumentasi Akhir  

## 15.1 READ - Membaca Kode Anggota Lain (Berpasangan dengan Patra Ananda)

Sesuai instruksi wajib Minggu 15, saya berpasangan dengan **Patra Ananda (10241061)** dan membaca serta menelusuri fitur REST API v1 yang disusun dan diperketat oleh Patra agar memahami arsitektur API dan keamanan endpoint secara menyeluruh.

### Fitur yang Dipelajari: REST API v1 (`/api/v1`) — Autentikasi Sanctum, Policy, Resource Contract & Exception Handling

**Berkas Sumber yang Dibaca:**
- `routes/api.php`
- `app/Http/Controllers/Api/V1/AuthController.php`
- `app/Http/Controllers/Api/V1/CourseController.php`
- `app/Http/Controllers/Api/V1/AssignmentController.php`
- `app/Http/Controllers/Api/V1/SubmissionController.php`
- `app/Http/Controllers/Api/V1/NotificationController.php`
- `app/Http/Resources/UserResource.php`, `CourseResource.php`, `MaterialResource.php`, `AssignmentResource.php`, `SubmissionResource.php`, `GradeResource.php`
- `app/Support/ApiResponse.php`
- `bootstrap/app.php` dan `app/Providers/AppServiceProvider.php`
- `tests/Feature/ApiV1Test.php`

### Pemahaman Alur Kerja Fitur:
1. **Autentikasi Bearer Token Sanctum & Rate Limiting:**
   - `POST /api/v1/auth/login` dilindungi `throttle:login` (5 percobaan/menit per kombinasi `lowercase(email)|IP`) dan menerbitkan token lewat `$user->createToken('api')->plainTextToken`.
   - Seluruh endpoint terproteksi berada dalam grup `throttle:api` (60 permintaan/menit) dan `auth:sanctum`. `POST /api/v1/auth/logout` mencabut token aktif melalui `$request->user()->currentAccessToken()?->delete()`.
2. **Prinsip *Authorization Before Validation*:**
   - Pada `Api\V1\AssignmentController::store()`, `Gate::authorize('create', Assignment::class)` dipanggil **di baris pertama sebelum `$request->validate(...)`**. Mahasiswa yang mengirim payload kosong tetap langsung menerima `403 Forbidden` (bukan `422`), sehingga skema validasi tidak bocor ke role yang tidak berhak.
3. **Scope Data & Pencegahan IDOR di API:**
   - `Api\V1\CourseController::index()` menyaring mata kuliah berdasarkan `lecturer_id` (dosen) atau relasi `students` (mahasiswa), dan memaksa filter `status = published` pada `assignments()` untuk mahasiswa.
   - Endpoint `GET /api/v1/users/{id}` dan `POST /api/v1/notifications/{id}/read` memverifikasi kepemilikan objek sehingga akses lintas pengguna diblokir (`403` untuk profil user lain, `404` untuk notifikasi milik user lain).
4. **Standar Respons & Penanganan Exception JSON:**
   - `App\Support\ApiResponse` menyeragamkan struktur `{ "data": ... }` untuk item tunggal dan `{ "data": [...], "meta": { current_page, last_page, total } }` untuk paginasi.
   - `bootstrap/app.php` mengatur `shouldRenderJsonWhen` untuk rute `api/*` serta merender `ValidationException` (`422`), `HttpExceptionInterface` `403`, dan `TokenMismatchException` (`419`) dalam format JSON yang konsisten.

### Pertanyaan yang Muncul Saat Diskusi Berpasangan:
1. *Mengapa endpoint API `POST /api/v1/assignments/{assignmentId}/submissions` mengembalikan `409 Conflict` saat mahasiswa sudah pernah mengumpulkan, sedangkan versi Web mengizinkan unggah ulang (`updateOrCreate`)?*  
   **Jawaban:** Di API, operasi `POST` dibuat idempotent-reject (`409`) agar klien eksternal/mobile tidak menimpa berkas secara tidak sengaja, sedangkan di Web mahasiswa memiliki UI konfirmasi khusus (`Unggah Ulang Berkas Tugas`) sebelum menimpa berkas lama.
2. *Bagaimana cara memastikan klien API tidak pernah menerima halaman HTML error Laravel ketika validasi gagal atau akses ditolak?*  
   **Jawaban:** Melalui konfigurasi `$exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson())` beserta custom renderer `ValidationException` dan `HttpExceptionInterface` di `bootstrap/app.php`.

## 15.2 BREAK - Uji Ketahanan Aplikasi (BREAK #3 & #8)

| # | Skenario yang Dicoba | Apa yang Terjadi & Tindak Lanjut |
|---|---|---|
| **3** | **Tugas dengan tenggat waktu kemarin (`due_at = now()->subDay()`)**, diuji dalam kondisi `allow_late = false` dan `allow_late = true` melalui Web dan API `/api/v1/assignments/{id}/submissions` | - Pada tugas dengan `allow_late = false`: halaman detail tugas Web menyembunyikan form unggah dan menampilkan peringatan penutupan, endpoint Web menolak dengan validation error `file`, dan endpoint API mengembalikan HTTP `422`.<br>- Pada tugas dengan `allow_late = true`: pengumpulan tetap diterima dengan status server `is_late = true` (label `Terlambat`).<br>- **Temuan & Perbaikan:** Form buat/edit tugas Web sebelumnya belum menyediakan checkbox `allow_late` sehingga dosen tidak bisa menonaktifkan pengumpulan terlambat dari UI web. Diperbaiki di `AssignmentController`, `create.blade.php`, `edit.blade.php`, dan `show.blade.php`, lalu diuji lewat `SubmissionSecurityTest`. |
| **8** | **Matikan queue worker (`php artisan queue:work` dihentikan saat `QUEUE_CONNECTION=database`)**, lalu mahasiswa mengumpulkan tugas dan dosen mempublikasikan tugas / memberi nilai | - **Aplikasi utama tidak crash:** pengumpulan tugas mahasiswa tidak bergantung pada queue sehingga berkas langsung tersimpan di disk privat `local` dan record masuk ke `submissions`. Aksi dosen mempublikasikan tugas atau menyimpan nilai juga tetap merespons sukses, sementara job notifikasi aman mengantre di tabel `jobs`.<br>- **Temuan & Perbaikan:** Saat worker dijalankan kembali pada lingkungan lokal (`Model::preventLazyLoading(! app()->isProduction())`), job `SendSubmissionGradedNotification` sempat memicu `LazyLoadingViolationException` karena hanya memanggil `loadMissing('student')` padahal `GradeReleasedNotification::toDatabase()` membaca `$this->submission->assignment->title`. Diperbaiki dengan `loadMissing(['student', 'assignment'])` dan null-safe fallback, serta diverifikasi lewat `NotificationEventIntegrationTest` (`112 passed, 464 assertions`). |

## 15.3 BUILD - Ringkasan Kontribusi Minggu 15 (BUILD #4 & #7)

1. **BUILD #4 — Konsistensi Bahasa, Istilah, Format Tanggal, Timezone & Pesan:**
   - Memastikan konfigurasi `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id` di `config/app.php` dan `.env.example`, serta mengganti `date('d F Y')` menjadi `now()->translatedFormat('d F Y')` di `resources/views/dashboard.blade.php` agar nama bulan terlokalisasi dalam bahasa Indonesia.
   - Menyeragamkan istilah `"Tenggat"` pada seluruh halaman tugas, mata kuliah, dan rekap nilai (`assignments/{create,edit,show}.blade.php`, `courses/show.blade.php`, `grades/my-grades.blade.php`), menerjemahkan info paginasi di `users/index.blade.php`, serta menambahkan status kebijakan pengumpulan terlambat (`allow_late`) di form web tugas.
   - Menghilangkan duplikasi banner flash `success`/`status` di 5 view yang sudah memakai `<x-layout>` dan menambahkan dukungan `.alert-warning` di `resources/views/components/layout.blade.php`.
2. **BUILD #7 — Finalisasi Dokumen API & Teknis:**
   - Menyusun kontrak lengkap REST API v1 hingga final pada `docs/api.md` (seluruh 16 endpoint `/api/v1`, Bearer token Sanctum, rate limiting, format payload, kode error, dan contoh alur `curl`).
   - Memfinalisasi `docs/performa.md` (menyelaraskan key cache `DashboardController` serta verifikasi `0` pemanggilan `env()` di luar `config/`).
   - Memfinalisasi `docs/deployment.md` (menyelaraskan skrip `CMD` `Dockerfile` dengan loop `queue:work`, variabel `APP_TIMEZONE`/`APP_LOCALE`/`CACHE_STORE` Railway, serta catatan storage container ephemeral).
3. **Dokumentasi Integrasi & Uji Regresi (FIX):**
   - Mencatat temuan dan perbaikan produksi pada `docs/integrasi.md`, memperbaiki bug lazy loading `SendSubmissionGradedNotification`, serta menambah test regresi di `tests/Feature/SubmissionSecurityTest.php` dan `tests/Feature/NotificationEventIntegrationTest.php`.
