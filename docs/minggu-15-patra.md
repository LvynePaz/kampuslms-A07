# Catatan Individu Minggu 15 - Patra Ananda (10241061)

**Mata Kuliah:** SI2514024 - Pemrograman Web  
**Proyek:** KampusLMS (Kelompok A07)  
**Topik:** Integrasi Proyek, Uji Ketahanan, Konsistensi, Audit Kode, dan Persiapan UAS  

---

## 15.1 READ - Mempelajari Fitur yang Ditulis Ketiga Anggota Kelompok

Sesuai instruksi Minggu 15 dan persiapan wawancara UAS agar menguasai keseluruhan sistem di luar bagian yang saya tulis sendiri, saya membaca dan menelusuri alur kode fitur milik **ketiga anggota kelompok A07** (Nabil, Indah, dan Nova).

### A. Fitur yang Ditulis Nabil Hafidz Mubarok (10241055)
**Fitur:** Lonceng Notifikasi In-App (`NotificationController`) dan Caching Dashboard (`DashboardController`)

**Berkas sumber yang dibaca:**
- `app/Http/Controllers/NotificationController.php`
- `app/Http/Controllers/DashboardController.php`
- `resources/views/notifications/index.blade.php`
- `resources/views/components/layout.blade.php`

**Alur kerja yang dipahami:**
1. **Polling & Kotak Masuk Notifikasi:**
   - Di `components/layout.blade.php`, skrip JavaScript memanggil route `notifications.unread_count` (`NotificationController@unreadCount`) setiap 30 detik secara background untuk memperbarui angka badge merah pada ikon lonceng tanpa refresh halaman.
   - Halaman kotak masuk (`NotificationController@index`) mengambil notifikasi milik user yang sedang login dengan paginasi 10 item (`$user->notifications()->latest()->paginate(10)`).
2. **Proteksi Anti-IDOR pada Mark as Read:**
   - Pada `NotificationController@markAsRead`, pencarian notifikasi dilakukan melalui relasi `$request->user()->notifications()->findOrFail($id)`. Jika user mencoba mengirim UUID notifikasi milik mahasiswa lain, Laravel otomatis mengembalikan `404 Not Found`.
3. **Strategi Cache & Invalidasi di Dashboard:**
   - `DashboardController@index` membungkus `Course::count()` dan `User::count()` dengan `Cache::remember()` (TTL global `3600` detik / 60 menit) dan jumlah mata kuliah personal per user (`10` menit / `600` detik).
   - Invalidasi dilakukan melalui static helper `DashboardController::invalidateGlobalStats()` yang dipanggil pada lifecycle hooks `saved` dan `deleted` di model `Course` dan `User`.

**Pertanyaan wawancara yang disiapkan:**
- *Bagaimana menjaga cache dashboard agar angkanya tidak basi setelah admin menambah mata kuliah?*  
  **Jawaban:** Model `Course` memanggil `DashboardController::invalidateGlobalStats()` di `booted()` (`static::saved` dan `static::deleted`), sehingga cache `dashboard.course_count` dan `dashboard.user_count` langsung dihapus saat data berubah.

---

### B. Fitur yang Ditulis Nur Diah Indah Claryza (10241059)
**Fitur:** Monitoring Pengumpulan Tugas Dosen, Queue Retry Listener, dan Index Performa Database

**Berkas sumber yang dibaca:**
- `app/Http/Controllers/AssignmentController.php` (method `submissions()`)
- `resources/views/assignments/submissions.blade.php`
- `app/Listeners/SendAssignmentPublishedNotification.php`
- `app/Listeners/SendSubmissionGradedNotification.php`
- `database/migrations/2026_11_01_000090_add_performance_indexes.php`

**Alur kerja yang dipahami:**
1. **Monitoring Pengumpulan Tugas (`AssignmentController@submissions`):**
   - Memeriksa otorisasi lewat `Gate::authorize('update', $assignment)` sehingga hanya dosen pengampu mata kuliah terkait atau admin yang dapat melihat daftar pengumpulan seluruh mahasiswa di kelas tersebut.
   - Mengambil seluruh mahasiswa kelas (`$assignment->course->students()`) dengan eager loading `submissions` yang disaring khusus untuk `$assignment->id` beserta relasi `grade`, lalu menghitung statistik `total`, `submitted` (tepat waktu), `late` (terlambat), dan `missing` (belum kumpul).
   - Mendukung pencarian nama/NIM (`search`) dan filter status (`status`), serta menampilkan preview/unduh berkas submission per mahasiswa.
2. **Ketahanan Antrean (Retry & Failed Logging):**
   - Pada `SendAssignmentPublishedNotification` dan `SendSubmissionGradedNotification`, ditetapkan `$tries = 3` dan `$backoff = 10` (mencoba ulang maksimal 3 kali dengan jeda 10 detik jika gagal sementara), serta method `failed()` untuk mencatat error ke `Log::error(...)`.
3. **Indexing Database Tambahan:**
   - Migrasi `2026_11_01_000090_add_performance_indexes.php` menambahkan composite index pada `courses (status, lecturer_id)`, `course_user (user_id, course_id)`, `materials (course_id, created_at)`, `submissions (user_id, assignment_id)`, dan `grades (graded_by)` agar filter dan join tidak melakukan full table scan.

**Pertanyaan wawancara yang disiapkan:**
- *Mengapa di `AssignmentController@submissions` kita mengambil daftar dari `$assignment->course->students()` bukan langsung `Submission::where('assignment_id', ...)`?*  
  **Jawaban:** Karena dosen perlu melihat mahasiswa yang **belum mengumpulkan (`missing`)** juga. Jika query dimulai dari tabel `submissions`, mahasiswa yang belum pernah upload tidak akan punya baris untuk ditampilkan.

---

### C. Fitur yang Ditulis Nova Kartika Candra (10241057)
**Fitur:** Event/Payload Notifikasi Aman, Pembersihan Berkas Fisik Anti-Storage Leak, dan Automated Security Test

**Berkas sumber yang dibaca:**
- `app/Events/AssignmentPublished.php` dan `app/Events/SubmissionGraded.php`
- `app/Notifications/NewAssignmentNotification.php` dan `app/Notifications/GradeReleasedNotification.php`
- `app/Models/Submission.php` (`booted()` deleting hook) dan `app/Models/Assignment.php` (`booted()` deleting hook)
- `tests/Feature/SubmissionFileDeletionTest.php` dan `tests/Feature/SubmissionSecurityTest.php`

**Alur kerja yang dipahami:**
1. **Minimalisasi Data Sensitif pada Payload Notifikasi:**
   - `NewAssignmentNotification::toDatabase()` hanya menyimpan `['assignment_id', 'title']` dan `GradeReleasedNotification::toDatabase()` hanya menyimpan `['submission_id', 'title']`. Nilai (`score`) dan catatan feedback sengaja tidak disimpan ke kolom JSON `notifications.data`.
2. **Pembersihan Berkas Fisik Berjenjang (Anti-Orphan File / Storage Leak):**
   - Di `Submission::booted()`, event `static::deleting` mengecek `Storage::disk('local')->exists($submission->file_path)` lalu menghapus berkas fisiknya. Jika penghapusan file di disk gagal, dilempar `RuntimeException` agar transaksi database batal dan record `submissions` tidak terhapus sebelum filenya bersih.
   - Di `Assignment::booted()`, event `static::deleting` melakukan iterasi `$assignment->submissions()->select('id', 'file_path')->get()->each->delete()` agar setiap submission dihapus melalui Eloquent model event (bukan mass SQL delete yang melewati hook), sehingga seluruh berkas fisik di disk `local` ikut bersih saat tugas atau mata kuliah dihapus.
3. **Verifikasi Keamanan Otomatis:**
   - `SubmissionFileDeletionTest` menguji penghapusan submission, rollback ketika hapus berkas gagal (`Mockery` + `RuntimeException`), serta penghapusan berjenjang dari Assignment dan Course.
   - `SubmissionSecurityTest` menguji penyimpanan di disk `local` (bukan `public`), perhitungan `is_late` di server, penolakan deadline ketika `allow_late = false`, overwrite berkas lama saat resubmission, dan proteksi IDOR antar mahasiswa.

**Pertanyaan wawancara yang disiapkan:**
- *Mengapa di `Assignment::booted()` tidak langsung memanggil `$assignment->submissions()->delete()` saat tugas dihapus?*  
  **Jawaban:** Karena pemanggilan `->delete()` langsung pada query builder SQL melewatkan Eloquent model event `static::deleting` milik `Submission`, sehingga berkas fisik PDF/DOCX di `storage/app/private/` akan tertinggal sebagai berkas yatim (*storage leak*).

---

## 15.2 BREAK & Audit Menyeluruh - Uji Ketahanan & Temuan Sendiri

| # | Skenario yang Dicoba | Kondisi yang Diamati & Tindak Lanjut |
|---|---|---|
| **1** | Akses `/dashboard` secara langsung tanpa login (mode penyamaran di lokal dan Railway) | Middleware `auth` otomatis mengalihkan (*302 Redirect*) ke `/login`, tidak membocorkan dashboard dan tidak memicu Error 500. |
| **2** | Publish tugas & beri nilai di lokal (`QUEUE_CONNECTION=database`) tanpa worker, lalu saat worker dijalankan | Ketika worker mati, job aman tertahan di tabel `jobs`. Namun ketika worker dijalankan dengan `Model::preventLazyLoading(true)`, notifikasi nilai sempat rawan melempar `LazyLoadingViolationException` di `GradeReleasedNotification::toDatabase()`. |
| **3** | Klik tombol **Buka Detail** pada satu notifikasi nilai di `/notifications` | Sebelumnya tombol selalu diarahkan ke `/mahasiswa/grades` yang menampilkan seluruh nilai 6 mata kuliah. Sudah diperbaiki di `NotificationController@index` + `notifications/index.blade.php` agar mengarah langsung ke detail tugas terkait (`/mahasiswa/assignments/{id}`). |
| **4** | Simpan atau perbarui tugas/materi/mata kuliah/user | Alert sukses/status muncul ganda karena `<x-layout>` sudah merender `session('success')` & `session('status')` secara global sementara 5 view anak juga merendernya ulang. |
| **5** | Audit kode menyeluruh (Prompt A): cek `dd()`/`dump()`/`console.log`, route, controller/view yatim, komentar `TODO` | Nol `dd()`/`dump()`/`console.log`. Ditemukan 3 berkas yatim (`RegisteredUserController.php`, `auth/register.blade.php`, `courses/_form.blade.php`) dan 4 komentar `TODO (minggu 7)` yang sudah kedaluwarsa. |

---

## 15.3 FIX & BUILD - Perapian Akhir (Bagian Patra)

1. **Halaman Error Kustom (`403`, `404`, `419`, `500`) [BUILD #3]:**
   Menyatukan keempat halaman error di `resources/views/errors/` melalui partial `_page.blade.php` tanpa query database agar tetap tampil aman ketika sesi habis atau server bermasalah.
2. **Perbaikan Notifikasi Nilai & Flash Message Ganda:**
   - Menambahkan pengecekan `$this->submission->relationLoaded('assignment')` di `GradeReleasedNotification::toDatabase()` dan resolusi `submissionAssignments` sekali query di `NotificationController@index` agar **Buka Detail** mengarah ke tugas terkait.
   - Menghapus blok alert flash duplikat di `courses/show.blade.php`, `courses/index.blade.php`, `materials/show.blade.php`, `assignments/show.blade.php`, dan `users/index.blade.php`.
3. **Penghapusan Kode Mati & Komentar Usang [BUILD #5]:**
   - Menghapus controller menganggur `app/Http/Controllers/Auth/RegisteredUserController.php` dan view yatim `resources/views/auth/register.blade.php` serta `resources/views/courses/_form.blade.php`.
   - Menghapus 4 komentar usang `TODO (minggu 7)` pada `StoreCourseRequest`, `UpdateCourseRequest`, `StoreUserRequest`, dan `UpdateUserRequest` karena otorisasi sudah terpasang.
   - Merapikan format kode menggunakan `./vendor/bin/pint` dan verifikasi `php artisan test`.
4. **Penyusunan `README.md` Lengkap [BUILD #6]:**
   Memperbarui `README.md` utama dengan tautan produksi Railway, tabel pembagian kerja jujur yang selaras dengan `git shortlog -sn`, daftar fitur wajib & diferensiasi, panduan instalasi lokal, akun demo, cara menjalankan test, deployment, serta indeks seluruh dokumen di `docs/`.
5. **Verifikasi CI & Produksi Railway [BUILD #9]:**
   Memastikan seluruh branch sudah ter-merge ke `main`, workflow CI GitHub Actions hijau, dan server produksi Railway (`https://kampuslms-kelompok-a07-production.up.railway.app`) live menggunakan rilis terbaru.

---

## 15.4 Checkpoint Minggu 15

- [x] Mempelajari dan mampu menjelaskan fitur di luar tulisan sendiri (fitur milik Nabil, Indah, dan Nova).
- [x] Kode bersih dari `dd()`, `dump()`, `console.log`, berkas yatim, dan komentar `TODO` usang.
- [x] `README.md` terisi lengkap dan cocok dengan `git shortlog`.
- [ ] Menjalankan `./vendor/bin/pint --test` dan `php artisan test` setelah merge seluruh PR ke `main` serta memastikan CI hijau dan Railway ter-deploy versi terbaru.
