# Catatan Individu Minggu 14 - Patra Ananda (10241061)
**Mata Kuliah:** SI2514024 - Pemrograman Web  
**Proyek:** KampusLMS (Kelompok A07)  
**Topik:** Debugging dan Testing  

---

## 14.1 READ - Analisis Kegagalan dan Eksekusi Test Suite

1. **Hasil Eksekusi Awal Test Suite Proyek:**
   - Menjalankan `php artisan test`: Teridentifikasi total 99 pengujian di seluruh basis kode proyek.
   - Bagian penugasan individu Patra Ananda mencakup **25 pengujian**:
     - `tests/Feature/Auth/AuthenticationTest.php` (4 pengujian)
     - `tests/Feature/Auth/RegistrationTest.php` (2 pengujian)
     - `tests/Feature/Auth/PasswordResetTest.php` (4 pengujian)
     - `tests/Feature/Auth/PasswordUpdateTest.php` (2 pengujian)
     - `tests/Feature/Auth/PasswordConfirmationTest.php` (3 pengujian)
     - `tests/Feature/Auth/EmailVerificationTest.php` (3 pengujian)
     - `tests/Feature/ApiV1Test.php` (7 pengujian)
   - Pada pengujian awal `ApiV1Test.php`, ditemukan 1 pengujian gagal: `test_students_cannot_create_assignments_and_forbidden_response_matches_contract` mengembalikan status 422 alih-alih 403.
2. **Penelusuran Stack Trace dan Log:**
   - Membaca baris error: Baris penunjuk pertama pada direktori `app/` mengarah ke `App\Http\Controllers\Api\V1\AssignmentController::store()`.
   - Ditemukan bahwa `$request->validate()` dieksekusi sebelum otorisasi Gate, sehingga payload kosong langsung dicegat oleh `ValidationException` (422) sebelum pengecekan izin (403).
   - Setelah diperbaiki dengan memindahkan `Gate::authorize('create', Assignment::class)` ke baris pertama, seluruh 25 pengujian lulus (100% hijau).

---

## 14.2 BREAK - Hasil Tujuh Percobaan Ketahanan Pengujian

| # | Skenario yang Dicoba | Pengamatan & Dampak Nyata pada Sistem |
|---|----------------------|---------------------------------------|
| **1** | Tulis test yang hanya `assertStatus(200)`, lalu hapus isi controller | **Test tetap hijau (False Positive).** Test menipu karena hanya memeriksa ketiadaan error HTTP 500, bukan kebenaran data atau integritas database. |
| **2** | Beri komentar `//` pada `Gate::authorize()` di `AssignmentController@store` | **Test langsung MERAH (FAILED).** Test `ApiV1Test` gagal dengan pesan `Expected 403 but received 422`. Membuktikan test kita benar-benar menjaga celah keamanan. |
| **3** | Hapus trait `RefreshDatabase`, jalankan test dua kali | **Test kedua MERAH.** Terjadi *database pollution* (data uji lama masih tertinggal dan memicu tabrakan unique constraint). |
| **4** | Tulis test yang bergantung pada data seeder, jalankan di CI | **Gagal di CI GitHub Actions.** Database pengujian di CI bersifat dinamis dan bersih, sehingga test wajib membuat datanya sendiri via factory. |
| **5** | Hapus `Storage::fake('local')` pada test unggah berkas | **Berkas sampah menumpuk di disk fisik.** Berkas dummy tersimpan nyata di `storage/app/private/submissions/` dan membebani storage server. |
| **6** | Rusak method `down()` pada salah satu file migrasi | **`RefreshDatabase` CRASH total.** Proses rollback migrasi gagal sehingga seluruh eksekusi pengujian otomatis terhenti. |
| **7** | Tinggalkan baris `dd()` di controller, lalu jalankan test | **Seluruh test setelahnya berantakan.** Eksekusi terhenti paksa di tengah jalan dan test menerima payload HTML dump alih-alih respons JSON yang sah. |

---

## 14.3 BUILD - Kontribusi Nyata pada Test Suite KampusLMS

1. **Perbaikan Otorisasi API V1 (`app/Http/Controllers/Api/V1/AssignmentController.php`):**
   - Menempatkan `Gate::authorize('create', Assignment::class)` di baris teratas method `store()` sebelum `$request->validate()`.
   - Menjamin prinsip *Authorization Before Validation*: mahasiswa langsung ditolak dengan status HTTP 403 Forbidden tanpa membocorkan pesan validasi formulir (422).
2. **Otomatisasi CI GitHub Actions (`.github/workflows/ci.yml`):**
   - Menambahkan ekstensi `pdo_sqlite` dan `sqlite3` pada konfigurasi PHP 8.4.
   - Menambahkan langkah `run: php artisan test` agar alur CI memvalidasi seluruh test suite secara otomatis di setiap push dan pull request.
3. **Penyusunan Dokumentasi Debugging (`docs/debugging.md`):**
   - Menyusun dokumentasi investigasi 4 bug nyata kelompok (Tugas Draft Bocor, Notifikasi Tertahan di Antrean Worker, File Fisik Yatim di Storage, dan API Error 422 vs 403).
4. **Pembaruan Matriks Keamanan (`docs/keamanan.md`):**
   - Melengkapi kolom **Test Pembukti** pada 12 baris titik rawan IDOR yang menghubungkan endpoint ke nama berkas test pembuktiannya.

![Bukti Halaman Error 404 Produksi dan Verifikasi Keamanan](images/live-m12-404.png)

---

## 14.4 Evaluasi Checkpoint Minggu 14

Seluruh panduan peragaan langsung dan jawaban evaluasi Checkpoint Minggu 14 telah dipisahkan ke berkas checkpoint resmi pada folder utama:
- Berkas Checkpoint: `CHECKPOINT/checkpoint-minggu-14.md` (mencakup panduan *Cara Coba* dan *Jawaban ke Dosen* untuk seluruh 6 pertanyaan checkpoint).
