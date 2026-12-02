# Dokumentasi Debugging KampusLMS — Kelompok A07

Dokumen ini mencatat investigasi dan diagnosis sistematis terhadap bug nyata yang dihadapi selama pengembangan KampusLMS (Laravel 12), sesuai instruksi BUILD Minggu 14. Setiap catatan mencakup:
1. **Gejala** yang teramati pada aplikasi.
2. **Cara menemukan dan mempersempit penyebabnya** (metode diagnosis).
3. **Solusi perbaikan** pada basis kode.
4. **Test otomatis terkait** sebagai pemeriksaan regresi, jika tersedia.

---

## Bug 1: Tugas Berstatus `draft` Bocor dan Dapat Diakses oleh Mahasiswa

### 1. Gejala
**Catatan historis:** Saat pengujian dahulu, mahasiswa yang mengetahui atau menebak ID tugas berstatus `draft` dilaporkan dapat membuka detail instruksi serta mengunduh lampiran soal melalui URL web `/courses/{course}/assignments/{assignment}` maupun endpoint API `/api/v1/assignments/{id}`. Jalur tersebut dicatat sebagai kondisi pada saat pengujian, bukan sebagai route aktif saat ini.

**Kondisi route saat ini:** Route web assignment berada di grup `/dosen` dan `/mahasiswa`. API menyediakan daftar assignment melalui `GET /api/v1/courses/{id}/assignments`; tidak ditemukan route `GET` untuk detail assignment di API. Route download yang tersedia saat ini adalah `/submissions/{submission}/download` dan digunakan untuk mengunduh berkas submission, bukan lampiran assignment.

### 2. Cara Menemukan dan Mempersempit Penyebabnya
1. **Reproduksi:** Login sebagai akun mahasiswa, lalu lakukan *direct URL browsing* ke URL penugasan berstatus draft milik mata kuliah yang diikutinya. Halaman detail tugas berhasil terbuka dengan status HTTP `200 OK`.
2. **Mempersempit Layer Otorisasi:**
   * Diperiksa `AssignmentPolicy@view`: ditemukan bahwa Policy hanya memverifikasi apakah mahasiswa terdaftar di mata kuliah terkait (`$course->students()->whereKey($user->id)->exists()`), tanpa memeriksa kolom `status` penugasan.
   * Diperiksa query controller: query tidak menyaring `where('status', 'published')` saat request datang dari mahasiswa.
3. **Kesimpulan pada saat pengujian:** Terdapat kebocoran otorisasi berbasis status objek. Mahasiswa berhak mengakses mata kuliah, tetapi tidak berhak melihat tugas yang belum berstatus `published`.

**Status saat ini:** `AssignmentPolicy@view` hanya mengizinkan mahasiswa terdaftar melihat assignment berstatus `published`. Query daftar assignment mahasiswa pada controller web dan endpoint daftar API juga memfilter status tersebut.

### 3. Solusi Perbaikan
Perbaikan yang tercatat:
1. Memperbarui `AssignmentPolicy@view`:
   * Jika user adalah dosen pengampu atau admin: izinkan melihat tugas berstatus `draft` maupun `published`.
   * Jika user adalah mahasiswa: hanya izinkan jika `$assignment->status === 'published'`. Jika masih `draft`, kembalikan `403 Forbidden`.
2. Memperbarui query daftar assignment di controller agar mahasiswa hanya memperoleh assignment berstatus `published`.

### 4. Test Pembukti Pencegah Regresi
- **Berkas Uji:** `tests/Feature/RoleMiddlewareTest.php` menguji akses mahasiswa ke assignment draft di web. `tests/Feature/NotificationEventIntegrationTest.php` menguji dispatch event pada transisi draft ke published; test ini bukan test otorisasi.
- **Assertion Kunci:**
  Memastikan request mahasiswa ke tugas draft mengembalikan `403 Forbidden`:
  ```php
  $this->actingAs($student)
      ->get(route('mahasiswa.assignments.show', $draftAssignment))
      ->assertForbidden();
  ```
  Serta memastikan transisi draft ke published mendispatch event dengan benar:
  `test_web_transition_from_draft_to_published_dispatches_event()`

---

## Bug 2: Notifikasi Tugas Baru & Nilai Tidak Terkirim Meskipun Event Berhasil Di-dispatch

**Status catatan:** Gejala worker mati di bawah ini merupakan pengamatan terdahulu. Jangan menganggapnya sebagai konfigurasi environment produksi saat ini.

### 1. Gejala
Dosen mempublikasikan tugas baru atau selesai menilai submission mahasiswa. Menurut alur bisnis, mahasiswa seharusnya menerima notifikasi lonceng (*in-app notification*). Namun, tabel notifikasi tetap kosong dan mahasiswa tidak menerima pemberitahuan apa pun di antarmuka, meskipun tidak ada error HTTP 500 yang muncul di layar dosen.

### 2. Cara Menemukan dan Mempersempit Penyebabnya
1. **Pemeriksaan Database:**
   * Query ke tabel `notifications`: data kosong (`0 rows`).
   * Query ke tabel `jobs`: ditemukan banyak baris job yang tertahan dan status `attempts` bernilai `0`.
2. **Pemeriksaan Konfigurasi & Stack:**
   * Saat pengujian dahulu, berkas `.env` menggunakan `QUEUE_CONNECTION=database`.
   * Listener `SendAssignmentPublishedNotification` dan `SendSubmissionGradedNotification` keduanya mengimplementasikan interface `ShouldQueue`.
   * Saat pengamatan tersebut, proses `php artisan queue:work` belum dijalankan atau mati di background.
3. **Kesimpulan saat pengamatan:** Event listener memasukkan antrean ke tabel `jobs` (asinkron), tetapi saat itu tidak ada worker aktif untuk mengeksekusinya dan menulis data ke tabel `notifications`.

### 3. Solusi Perbaikan
1. **Pengujian:** `phpunit.xml` saat ini menetapkan `QUEUE_CONNECTION=sync`. Sebagian test memakai `Notification::fake()` untuk memeriksa pengiriman notifikasi tanpa menjalankan queue.
2. **Docker saat ini:** `Dockerfile` menjalankan worker di background dalam loop sebelum menjalankan Apache. Perintah worker di dalam loop adalah:
   ```sh
   while true; do
       php artisan queue:work --sleep=3 --tries=3 --memory=128
       sleep 2
   done
   ```
   Contoh singkat `(php artisan queue:work --sleep=3 --tries=3 &) && exec apache2-foreground` yang pernah digunakan merupakan catatan startup lama, bukan perintah lengkap Docker saat ini. Repository menetapkan koneksi queue default ke `database`, tetapi nilai environment produksi yang benar-benar digunakan tidak dapat dipastikan dari repository.

### 4. Test Pembukti Pencegah Regresi
- **Fungsi test:** `tests/Feature/NotificationFeatureTest.php` memeriksa inbox, polling, dan notifikasi yang sudah tersimpan. `tests/Unit/NotificationListenerTest.php` memeriksa listener mengirim notifikasi menggunakan `Notification::assertSentTo`. `tests/Feature/NotificationEventIntegrationTest.php` memeriksa pemrosesan queue.
- **Assertion listener di `NotificationListenerTest.php`:**
  ```php
  Notification::fake();
  Notification::assertSentTo($student, NewAssignmentNotification::class);
  ```

---

## Bug 3: Menghapus Tugas atau Mata Kuliah Meninggalkan Berkas Fisik Submission Yatim (Storage Leak)

**Status saat ini: perbaikan terverifikasi pada kode.** Gejala, langkah reproduksi, dan analisis penyebab berikut adalah catatan historis.

### 1. Gejala
Saat dosen menghapus tugas kuliah, seluruh data penugasan dan pengumpulan submission di database terhapus bersih karena constraint database `ON DELETE CASCADE`. Namun, kapasitas disk lokal pada `storage/app/private/submissions/` terus bertambah dan berkas PDF submission mahasiswa tetap tertinggal tanpa pemilik (*orphaned files*).

### 2. Cara Menemukan dan Mempersempit Penyebabnya
1. **Langkah Reproduksi:**
   * Mahasiswa mengunggah file `tugas.pdf` ke sebuah penugasan. Sistem menyimpannya dengan nama hash acak di `storage/app/private/submissions/hash_name.pdf`.
   * Dosen menghapus penugasan tersebut melalui tombol hapus di dashboard.
   * Cek database: baris di tabel `assignments` dan `submissions` terhapus sukses.
   * Cek filesystem fisik: file `hash_name.pdf` masih ada di folder `storage/app/private/submissions/`.
2. **Analisis Penyebab:**
   Foreign key `ON DELETE CASCADE` di level MySQL hanya menghapus baris tabel relasi di database engine, tidak memiliki mekanisme untuk menghapus file fisik di storage server. Controller hapus hanya memanggil `$assignment->delete()` tanpa iterasi penghapusan berkas fisik.

### 3. Solusi Perbaikan
Perbaikan saat ini memakai event `deleting` pada kedua model. Submission menghapus berkas pada disk `local`; jika penghapusan gagal, kode melempar `RuntimeException` agar record tidak dihapus diam-diam:
   ```php
   static::deleting(function (Submission $submission) {
       if (empty($submission->file_path)) {
           return;
       }

       $disk = Storage::disk('local');
       if ($disk->exists($submission->file_path) && ! $disk->delete($submission->file_path)) {
           throw new RuntimeException("Failed to delete submission file [{$submission->file_path}].");
       }
   });
   ```
   Sebelum assignment dihapus, kodenya mengambil submission terkait dan memanggil `delete()` pada tiap model agar hook submission berjalan:
   ```php
   static::deleting(function (Assignment $assignment) {
       $assignment->submissions()->select('id', 'file_path')->get()->each(function ($submission) {
           $submission->delete();
       });
   });
   ```

### 4. Test Pembukti Pencegah Regresi
- **Berkas Uji:** `tests/Feature/SubmissionFileDeletionTest.php` menguji penghapusan submission beserta file, mempertahankan record jika penghapusan file gagal, dan penghapusan berjenjang melalui assignment (web/API) serta course.

---

## Bug 4: Endpoint API Pembuatan Tugas Mengembalikan Status HTTP 422 Alih-alih 403 untuk Mahasiswa

**Status saat ini: perbaikan terverifikasi pada kode dan assertion test yang tersedia.**

### 1. Gejala
Ketika mahasiswa mencoba melakukan request `POST /api/v1/assignments` dengan payload kosong `{}` atau tidak lengkap, server mengembalikan respon status `422 Unprocessable Content` (validasi form gagal), bukan `403 Forbidden`. Hal ini melanggar kontrak spesifikasi API dan prinsip keamanan *authorization first*.

### 2. Cara Menemukan dan Mempersempit Penyebabnya
1. **Hasil test saat bug ditemukan:** Test `tests/Feature/ApiV1Test.php` gagal pada method `test_students_cannot_create_assignments_and_forbidden_response_matches_contract`:
   ```text
   Expected response status code [403] but received 422.
   Failed asserting that 422 is identical to 403.
   ```
2. **Inspeksi saat pengujian:** Pada saat masalah ditemukan, validasi dijalankan sebelum otorisasi.
3. **Kesimpulan saat pengujian:** Urutan tersebut membuat request mahasiswa menerima respons validasi sebelum aksesnya ditolak.

### 3. Solusi Perbaikan
Kode saat ini memanggil otorisasi sebelum validasi pada method `store()`:
```php
public function store(Request $request): JsonResponse
{
    Gate::authorize('create', Assignment::class);

    $data = $request->validate([
        'course_id' => ['required', 'integer', 'exists:courses,id'],
        // ...
    ]);
}
```

### 4. Test Pembukti Pencegah Regresi
- **Berkas Uji:** `tests/Feature/ApiV1Test.php`
- **Method Uji:** `test_students_cannot_create_assignments_and_forbidden_response_matches_contract()`
- **Assertion yang tersedia:** Test mengirim payload kosong sebagai mahasiswa dan memeriksa respons `403 Forbidden` serta isi pesannya. Test ini menunjukkan kontrak yang diharapkan dari implementasi saat ini; audit ini tidak menjalankan test.
