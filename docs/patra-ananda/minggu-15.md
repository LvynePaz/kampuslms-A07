# Catatan Individu Minggu 15 - Patra Ananda (10241061)

**Mata Kuliah:** SI2514024 - Pemrograman Web  
**Proyek:** KampusLMS (Kelompok A07)  
**Topik:** Integrasi Proyek, Uji Ketahanan, Konsistensi, dan Perapian Akhir  

---

## 15.1 READ - Membaca Kode Anggota Lain (Berpasangan dengan Nabil Hafidz)

Sesuai instruksi wajib Minggu 15, saya membaca dan mendalami kode fitur yang ditulis oleh **Nabil Hafidz Mubarok (10241055)** agar menguasai minimal satu fitur di luar tulisan saya sendiri untuk persiapan wawancara UAS.

### Fitur yang Dipelajari: Sistem Notifikasi Antrean (Queue) & Caching Dashboard

**Berkas Sumber yang Dibaca:**
- `app/Listeners/SendAssignmentPublishedNotification.php`
- `app/Listeners/SendSubmissionGradedNotification.php`
- `app/Notifications/NewAssignmentNotification.php`
- `app/Notifications/GradeReleasedNotification.php`
- `app/Http/Controllers/NotificationController.php`
- `app/Http/Controllers/DashboardController.php`

### Pemahaman Alur Kerja Fitur:
1. **Pemisahan Proses Asinkron (Event -> Listener -> Queue):**
   - Ketika dosen mempublikasikan tugas atau memberi nilai, controller tidak langsung mengirim notifikasi satu per satu ke puluhan mahasiswa di request HTTP yang sama. Controller cukup memanggil `AssignmentPublished::dispatch($assignment)` atau `SubmissionGraded::dispatch($submission)`.
   - Kedua Listener mengimplementasikan `ShouldQueue` dengan `$tries = 3`, `$backoff = 10`, dan method `failed()` yang mencatat kegagalan ke log. Karena `QUEUE_CONNECTION=database`, pekerjaan antrean masuk ke tabel `jobs` dan dieksekusi di latar belakang oleh `php artisan queue:work`.
2. **Keamanan Payload Notifikasi:**
   - Pada `NewAssignmentNotification::toDatabase()` dan `GradeReleasedNotification::toDatabase()`, data yang disimpan ke kolom `data` tabel `notifications` **hanya berupa ID (`assignment_id` / `submission_id`) dan judul (`title`)**. Skor nilai dan feedback mahasiswa sengaja tidak dimasukkan ke payload notifikasi untuk mencegah kebocoran data sensitif.
3. **Pencegahan IDOR pada Fitur Tandai Dibaca:**
   - Pada `NotificationController::markAsRead()`, pencarian notifikasi tidak menggunakan `DatabaseNotification::findOrFail($id)`, melainkan selalu melalui relasi pengguna yang login:
     `$request->user()->notifications()->findOrFail($id)`
   - Jika pengguna menebak UUID notifikasi milik mahasiswa lain, Laravel langsung mengembalikan 404 Not Found.
4. **Strategi Cache & Invalidasi di Dashboard:**
   - `DashboardController` menyimpan agregat jumlah mata kuliah, jumlah pengguna, dan jumlah mata kuliah personal dengan `Cache::remember()` (TTL 60 menit untuk global, 10 menit untuk personal).
   - Cache dibersihkan otomatis setiap kali model `Course` atau `User` berubah lewat lifecycle hooks `static::saved` dan `static::deleted` yang memanggil `DashboardController::invalidateGlobalStats()`.

![Dashboard Produksi Railway: Statistik Cache (6 Mata Kuliah, 38 Pengguna) dan Lonceng Notifikasi](patra-ananda/images/live-m15-dashboard-mhs.png)

### Pertanyaan yang Muncul Saat Diskusi Berpasangan:
1. *Bagaimana jika worker `queue:work` di server produksi Railway berhenti mendadak karena kehabisan memori?*  
   **Jawaban/Tindak Lanjut:** Diperbaiki pada `Dockerfile` dengan membungkus worker dalam loop restart otomatis serta memberi batas `--memory=128`.
2. *Bagaimana lonceng navbar menampilkan angka belum dibaca secara langsung tanpa refresh halaman penuh?*  
   **Jawaban:** Frontend memanggil endpoint `/notifications/unread-count` secara berkala setiap 30 detik melalui JavaScript (`NotificationController::unreadCount()`).

---

## 15.2 BREAK - Uji Ketahanan Aplikasi 

| # | Skenario yang Dicoba | Kondisi yang Diamati & Tindak Lanjut |
|---|---|---|
| **6** | Akses URL `/dashboard` secara langsung tanpa login (via mode penyamaran / Incognito di lokal dan server produksi Railway) | Aplikasi **tidak** crash Error 500 dan tidak membocorkan halaman dashboard. Middleware `auth` otomatis mengalihkan (*302 Redirect*) pengunjung ke halaman `/login`. |
| **7** | Periksa `APP_TIMEZONE` dan seragamkan seluruh tampilan tanggal di halaman web | Ditemukan pada pemeriksaan awal bahwa `config/app.php` masih memakai `UTC`, `locale` masih `en`, sebagian view memakai `->format()`, dan ada tulisan `"Deadline:"` alih-alih `"Tenggat:"`. Sudah diperbaiki dan diseragamkan menjadi `Asia/Jakarta`, `id`, label `"Tenggat:"`, dan `translatedFormat('d M Y, H:i')`. |

![BREAK #6: Mengakses /dashboard Tanpa Login Langsung Dialihkan ke Halaman Login](patra-ananda/images/live-m12-login.png)

---

## 15.3 BUILD 

1. **Halaman Error Kustom (`403`, `404`, `419`, `500`):**  
   Menambahkan `419.blade.php` dan `500.blade.php`, serta menyatukan desain keempat halaman error lewat `resources/views/errors/_page.blade.php` yang bebas kueri basis data agar tetap aman tampil saat server mengalami gangguan.

![BUILD #3: Halaman Error Kustom 404 di Server Produksi Railway](patra-ananda/images/live-m12-404.png)
2. **Konsistensi Bahasa & Timezone:**  
   Mengatur `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id` di `config/app.php` serta `.env.example`, lalu menyeragamkan format tanggal Blade.
3. **Pembersihan Kode & Pint:**  
   Menghapus berkas bawaan tidak terpakai `resources/views/welcome.blade.php`, menghapus method mati `__invoke()` di `DashboardController`, memastikan nol `dd()`/`dump()`/`console.log`, dan merapikan format kode PHP dengan `./vendor/bin/pint`.
4. **Pembaruan `README.md` & Integrasi CI/Produksi:**  
   Menyiapkan dokumentasi lengkap sesuai riwayat `git shortlog`, memastikan seluruh automated test hijau di CI, dan memastikan server produksi Railway menggunakan rilis terbaru.
