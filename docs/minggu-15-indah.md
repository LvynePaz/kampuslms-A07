# Catatan Individu Minggu 15 - Nova Kartika Candra (10241057)

**Kelompok:** A07  
**Peran yang tercatat:** UI/UX & Testing / QA  
**Fokus kontribusi:** Notifikasi berbasis event, keamanan dan pembersihan berkas submission, optimasi hitungan relasi, serta QA.

> Catatan ini merangkum kontribusi Nova berdasarkan atribusi di `README.md`, dokumentasi tim, implementasi yang ada saat ini, dan test terkait. Keberadaan test membuktikan perilaku yang dicakup oleh test, tetapi bukan bukti bahwa seluruh alur telah diuji di Railway.

---

## 15.1 Implementasi Notifikasi Berbasis Event

### A. Notifikasi tugas baru

Ketika tugas dipublikasikan, event `AssignmentPublished` membawa model tugas. Listener `SendAssignmentPublishedNotification` memuat relasi mata kuliah dan mahasiswa terdaftar, lalu mengirim `NewAssignmentNotification` kepada mahasiswa dalam kelas tersebut.

Payload notifikasi database dibatasi pada `assignment_id` dan `title`. Dengan demikian, notifikasi hanya menyimpan informasi yang diperlukan untuk mengenali tugas, bukan detail penilaian atau data lain yang tidak diperlukan.

### B. Notifikasi nilai

Ketika submission dinilai, event `SubmissionGraded` membawa submission. Listener `SendSubmissionGradedNotification` memuat mahasiswa pemilik submission dan relasi tugas, lalu mengirim `GradeReleasedNotification` kepada mahasiswa tersebut.

Payload notifikasi nilai berisi `submission_id` dan judul tugas. Nilai dan feedback tidak disalin ke payload notifikasi. Notifikasi nilai juga menggunakan judul cadangan `"Tugas"` jika relasi tugas tidak tersedia ketika payload dibuat.

### C. Bukti test yang tersedia

- `tests/Unit/NotificationListenerTest.php` memeriksa penerima notifikasi tugas hanya mahasiswa terdaftar dan penerima notifikasi nilai hanya pemilik submission.
- `tests/Unit/NotificationPayloadTest.php` memeriksa isi payload kedua jenis notifikasi secara spesifik.
- `tests/Feature/NotificationEventIntegrationTest.php` memeriksa dispatch event ketika tugas dipublikasikan atau nilai disimpan, serta integrasi pemrosesan queue.

Test-test tersebut merupakan bukti otomatis untuk skenario yang dicakupnya; jangan menyimpulkan semua kemungkinan konfigurasi queue produksi sudah diuji hanya dari test tersebut.

---

## 15.2 Penyimpanan Privat dan Proteksi Submission

Submission mahasiswa disimpan pada disk privat `local`, di dalam direktori berdasarkan ID tugas. Nama fisik file dibuat oleh Laravel, sedangkan nama asli disimpan sebagai metadata. Download dilakukan melalui controller setelah `Gate::authorize('view', $submission)` memeriksa izin, bukan dengan memberikan URL publik langsung ke file.

`tests/Feature/SubmissionSecurityTest.php` memakai `Storage::fake('local')` agar operasi berkas berjalan pada storage palsu yang terisolasi dan tidak mengubah file sungguhan. Test memeriksa bahwa:

- file berada di disk `local` dan tidak muncul di disk `public`;
- nilai `is_late` dihitung di server berdasarkan tenggat;
- submission setelah tenggat ditolak ketika `allow_late` bernilai `false`;
- mahasiswa di luar kelas menerima penolakan `403`;
- mahasiswa dapat mengumpulkan ulang dan file versi lama dihapus;
- pemilik, dosen pengampu, dan admin dapat mengunduh sesuai izin, sedangkan mahasiswa lain ditolak `403`.

Skenario penolakan penting untuk memastikan pengguna tidak dapat menembus batas akses dengan mengubah ID atau mengirim request langsung, meskipun halaman normalnya tidak menampilkan tombol tersebut.

---

## 15.3 Pembersihan File Fisik Saat Data Dihapus

Foreign key database dapat menghapus record terkait, tetapi tidak menghapus file yang tersimpan di filesystem. Untuk mencegah file submission yatim:

1. `Submission` memiliki hook `deleting` yang menghapus file pada disk `local`. Jika operasi penghapusan file gagal, model melempar `RuntimeException` agar record submission tidak ikut terhapus secara diam-diam.
2. `Assignment` menghapus setiap submission melalui model Eloquent, sehingga hook penghapusan file pada `Submission` tetap dijalankan.
3. Jalur penghapusan mata kuliah menghapus assignment turunannya melalui model sebelum menghapus mata kuliah.

`tests/Feature/SubmissionFileDeletionTest.php` mencakup penghapusan submission beserta file, kegagalan penghapusan file, penghapusan assignment melalui Web/API, dan penghapusan mata kuliah dengan submission turunannya. Test ini memverifikasi keadaan database dan fake storage setelah operasi.

**Penjelasan singkat untuk presentasi:** jika hanya menjalankan penghapusan SQL secara massal, callback `deleting` tiap model tidak berjalan. Karena itu, berkas fisik dapat tertinggal meskipun record database sudah hilang. Menghapus record melalui setiap model Eloquent memastikan hook pembersihan storage ikut berjalan.

---

## 15.4 Optimasi Hitungan dan QA

README proyek mencatat kontribusi Nova pada penggunaan `withCount` untuk hitungan mahasiswa dan tugas dalam daftar mata kuliah. Implementasi saat ini di `CourseController@index` memakai `withCount(['students', 'assignments'])`, sehingga view tidak perlu memuat semua relasi hanya untuk menghitung jumlahnya.

Dokumentasi deployment mencatat QA aplikasi berdasarkan role Admin, Dosen, dan Mahasiswa, pengujian unduh materi, serta pemeriksaan tampilan mobile. Catatan tersebut menyebut navbar diperiksa dan dirapikan untuk layar ponsel melalui pengujian lokal. Pemeriksaan ulang di URL Railway tetap diperlukan untuk memastikan hasil yang ter-deploy sama.

---

## 15.5 Poin yang Perlu Dapat Dijelaskan

1. **Mengapa file submission disimpan pada disk privat?**  
   Karena file tugas hanya boleh diakses pengguna yang berhak. File privat tidak tersedia melalui URL publik biasa; setiap permintaan unduh dapat melewati pemeriksaan otorisasi.

2. **Apa yang dibuktikan `Storage::fake('local')`?**  
   Test memeriksa perilaku aplikasi terhadap disk tiruan, tanpa menulis atau menghapus file nyata. Assertion seperti `assertExists` dan `assertMissing` membuktikan hasil operasi storage yang diuji.

3. **Mengapa perlu test penolakan `403`?**  
   Test sukses membuktikan pengguna berhak dapat memakai fitur; test penolakan membuktikan pengguna yang tidak berhak benar-benar diblokir di backend, termasuk saat mencoba akses langsung.

4. **Mengapa payload notifikasi dibatasi?**  
   Payload disimpan di database. Menyimpan hanya ID dan judul yang diperlukan mengurangi duplikasi dan membatasi paparan informasi sensitif seperti nilai atau feedback.

5. **Mengapa hapus submission harus melalui model?**  
   Agar lifecycle hook model berjalan dan file terkait ikut dibersihkan. Penghapusan record saja tidak otomatis menghapus file pada filesystem.

---

## 15.6 Batas Bukti dan Tindak Lanjut

- Implementasi dan cakupan test di atas dapat diperiksa di repository. Untuk melaporkan hasil test terbaru, jalankan test terkait pada branch/commit yang akan dikumpulkan dan catat output aktual.
- Dokumentasi deployment melaporkan QA lokal dan meminta pengujian ulang di produksi setelah deployment. Jangan menyatakan alur mobile atau unduh file di Railway sudah berhasil pada rilis terbaru tanpa mengujinya langsung.
- Riwayat dan atribusi kontribusi individu perlu dicocokkan dengan pembagian kerja tim atau riwayat PR bila laporan ini akan dipakai sebagai bukti penilaian.

---

## Referensi Repository

- `README.md` — pembagian kontribusi anggota.
- `docs/deployment.md` — catatan QA role, unduh materi, dan tampilan mobile.
- `app/Listeners/SendAssignmentPublishedNotification.php`
- `app/Listeners/SendSubmissionGradedNotification.php`
- `app/Notifications/NewAssignmentNotification.php`
- `app/Notifications/GradeReleasedNotification.php`
- `app/Models/Submission.php` dan `app/Models/Assignment.php`
- `app/Http/Controllers/SubmissionController.php` dan `app/Http/Controllers/CourseController.php`
- `tests/Unit/NotificationListenerTest.php`
- `tests/Unit/NotificationPayloadTest.php`
- `tests/Feature/SubmissionSecurityTest.php`
- `tests/Feature/SubmissionFileDeletionTest.php`
- `tests/Feature/NotificationEventIntegrationTest.php`
