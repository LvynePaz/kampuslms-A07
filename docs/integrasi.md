# Catatan Integrasi & Uji Alur Produksi (Minggu 15) — Kelompok A07

Dokumen ini mencatat temuan bug/masalah ketidakkonsistenan yang ditemukan saat melakukan **Uji Alur Produksi** (termasuk skenario **BREAK #3** dan **BREAK #8**) pada aplikasi **KampusLMS**, beserta langkah perbaikan langsung pada basis kode.

---

## Ringkasan Temuan & Perbaikan

| No | Temuan Masalah Saat Uji Alur Produksi | Dampak Jika Tidak Diperbaiki | Lokasi & Cara Perbaikan (FIX) |
|---|---|---|---|
| **1** | **Form Web Buat & Edit Tugas tidak memiliki pengaturan `allow_late`** | Saat menguji BREAK #3 (tugas deadline kemarin), dosen tidak bisa menonaktifkan pengumpulan terlambat (`allow_late = false`) lewat antarmuka web karena field tidak tersedia di form dan controller web, sehingga seluruh tugas baru dari web selalu jatuh ke default database `allow_late = true`. | - Tambahkan validasi & penyimpanan `allow_late` pada `AssignmentController@store` dan `AssignmentController@update` ([app/Http/Controllers/AssignmentController.php](../app/Http/Controllers/AssignmentController.php)).<br>- Tambahkan input checkbox `allow_late` (beserta hidden input `0`) pada [resources/views/assignments/create.blade.php](../resources/views/assignments/create.blade.php) dan [resources/views/assignments/edit.blade.php](../resources/views/assignments/edit.blade.php).<br>- Tampilkan status kebijakan keterlambatan (`Diizinkan` / `Ditutup`) pada halaman detail tugas ([resources/views/assignments/show.blade.php](../resources/views/assignments/show.blade.php)). |
| **2** | **`SendSubmissionGradedNotification` memicu `LazyLoadingViolationException` saat diproses `queue:work` asinkron** | Saat menguji BREAK #8 (`QUEUE_CONNECTION=database`, worker sempat dimatikan lalu dijalankan kembali), `SerializesModels` mengambil ulang model `Submission` dari database tanpa relasi `assignment`. Karena `SendSubmissionGradedNotification::handle()` hanya memanggil `loadMissing('student')`, pemanggilan `$this->submission->assignment->title` di `GradeReleasedNotification::toDatabase()` memicu `LazyLoadingViolationException` (akibat `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider`) sehingga job masuk ke `failed_jobs` di lingkungan lokal/staging. | - Ubah `SendSubmissionGradedNotification::handle()` agar memanggil `loadMissing(['student', 'assignment'])` saat `$event->submission->exists` ([app/Listeners/SendSubmissionGradedNotification.php](../app/Listeners/SendSubmissionGradedNotification.php)).<br>- Pastikan relasi `assignment` dimuat bila belum ter-load dan tambahkan null-safe fallback pada `GradeReleasedNotification::toDatabase()` (`$this->submission->assignment?->title ?? 'Tugas'`) agar worker tidak crash apabila tugas terhapus sebelum job dieksekusi ([app/Notifications/GradeReleasedNotification.php](../app/Notifications/GradeReleasedNotification.php)). |
| **3** | **Label `"Deadline"` / `"Batas Waktu"`, tanggal `date('d F Y')` di Dashboard, dan teks paginasi pengguna masih berbahasa Inggris / belum seragam** | Setelah penyeragaman bahasa Minggu 15 menjadi `"Tenggat"`, masih tersisa `"Batas Waktu (Deadline)"` di view tugas, `"Deadline"` / `"Batas Waktu"` di tabel nilai, `date('d F Y')` di `dashboard.blade.php` yang menampilkan nama bulan bahasa Inggris, serta `"Showing ... to ... of ... results"` di paginasi `users/index.blade.php`. | - Seragamkan label menjadi `"Batas Waktu (Tenggat)"` dan `"Tenggat"` pada [resources/views/assignments/create.blade.php](../resources/views/assignments/create.blade.php), [resources/views/assignments/edit.blade.php](../resources/views/assignments/edit.blade.php), [resources/views/assignments/show.blade.php](../resources/views/assignments/show.blade.php), [resources/views/courses/show.blade.php](../resources/views/courses/show.blade.php), dan [resources/views/grades/my-grades.blade.php](../resources/views/grades/my-grades.blade.php).<br>- Ganti `date('d F Y')` menjadi `now()->translatedFormat('d F Y')` di [resources/views/dashboard.blade.php](../resources/views/dashboard.blade.php) dan terjemahkan teks paginasi di [resources/views/users/index.blade.php](../resources/views/users/index.blade.php). |
| **4** | **Flash banner sukses/status muncul ganda pada beberapa halaman** | Karena [resources/views/components/layout.blade.php](../resources/views/components/layout.blade.php) sudah merender `session('success')` dan `session('status')` secara global, halaman yang juga menulis ulang alert lokal menampilkan dua banner notifikasi sekaligus; di sisi lain `session('warning')` belum ditangani di `layout.blade.php`. | - Tambahkan dukungan `session('warning')` (`.alert-warning`) pada [resources/views/components/layout.blade.php](../resources/views/components/layout.blade.php).<br>- Hapus blok flash lokal duplikat pada `users/index.blade.php`, `courses/index.blade.php`, `courses/show.blade.php`, `materials/show.blade.php`, dan `assignments/show.blade.php`. |

---

## Catatan Uji Alur Produksi Tambahan

1. **Konsistensi API vs Web pada Pengumpulan Tugas:**
   - Endpoint API `POST /api/v1/assignments/{assignmentId}/submissions` menerima ukuran berkas hingga `10240` KB (10 MB) dan menolak pengumpulan ulang dengan status `409 Conflict`, sedangkan form Web (`StoreSubmissionRequest` + `SubmissionController@store`) membatasi ukuran berkas `5120` KB (5 MB) dan mengizinkan pengumpulan ulang melalui `updateOrCreate` sambil menghapus berkas fisik lama. Kedua perilaku tersebut telah terdokumentasi eksplisit pada [docs/api.md](api.md).
2. **Ketahanan Aplikasi Utama saat Queue Worker Mati (BREAK #8):**
   - Ketika `QUEUE_CONNECTION=database` dan proses `php artisan queue:work` dihentikan, aksi pengumpulan tugas (`SubmissionController@store`), publikasi tugas (`AssignmentPublished`), maupun pemberian nilai (`SubmissionGraded`) **tetap mengembalikan respons sukses tanpa crash**.
   - Pengumpulan tugas tidak bergantung pada queue worker sama sekali sehingga langsung tersimpan ke tabel `submissions` dan disk privat `local`, sementara event notifikasi aman mengantre di tabel `jobs` untuk dieksekusi segera setelah worker dijalankan kembali.

## Pemeriksaan Empty State (BUILD #2)

Pemeriksaan kode berikut dilakukan pada 1 Desember 2026. Ini memastikan template memiliki pesan untuk kondisi kosong, tetapi tidak menggantikan pemeriksaan visual setiap halaman pada Railway.

| Halaman / kondisi kosong | Perilaku yang tersedia |
|---|---|
| Daftar mata kuliah | Pesan menyesuaikan peran mahasiswa, dosen, atau admin. Hasil pencarian kosong memberi opsi reset filter. |
| Daftar pengguna admin | Menampilkan pesan bahwa belum ada pengguna terdaftar. |
| Detail mata kuliah | Memiliki pesan terpisah untuk tugas, materi, mahasiswa, dan nilai yang belum tersedia. |
| Pemantauan pengumpulan tugas | Jika belum ada mahasiswa terdaftar, menampilkan pesan khusus. Jika mahasiswa terdaftar tetapi belum mengumpulkan, status ditampilkan pada baris mahasiswa sebagai “Belum mengumpulkan”. |
| Rekap nilai dosen dan mahasiswa | Menjelaskan jika belum ada tugas, mahasiswa, mata kuliah, atau nilai yang tersedia. |
| Kotak masuk notifikasi | Menampilkan empty state dengan penjelasan sesuai peran pengguna. |

Screenshot dashboard yang dibagikan saat pemeriksaan menunjukkan akun mahasiswa memiliki **0 Mata Kuliah Diikuti** dan menyediakan tautan “Lihat Mata Kuliah Saya”. Ini membuktikan jumlah mata kuliah untuk akun tersebut nol, bukan bahwa seluruh aplikasi atau database kosong; screenshot dashboard juga menunjukkan total pengguna tidak nol.

### Status Verifikasi Live

Pengujian manual penuh di Railway—termasuk membuka setiap empty state, menguji tampilan seluler, dan menjalankan alur admin → dosen → mahasiswa—belum tercatat sebagai selesai dalam pemeriksaan ini. Lakukan dengan akun dan data demo yang disepakati tim, lalu tambahkan hasil aktual dan bukti screenshot sebelum menyatakan BUILD #1 dan pemeriksaan visual BUILD #2 selesai. Jangan menghapus atau mengosongkan data produksi untuk menghasilkan kondisi kosong.
