# Catatan Individu Minggu - 11 - Patra Ananda (10241061)

**Mata Kuliah:** SI2514024 - Pemrograman Web  
**Proyek:** KampusLMS (Kelompok A07)  
**Topik:** Optimisasi Performa Aplikasi dan Eliminasi N+1 Query  

---

## 11.3 Read, Break

### READ: Mengukur Aplikasi Sendiri (40 Menit)

Setelah menjalankan `php artisan migrate:fresh --seed` dan memeriksa setiap halaman utama menggunakan Laravel Debugbar (data lengkap tercatat pada `docs/performa.md`), diperoleh hasil pengukuran sebelum vs sesudah optimasi:

| Halaman | Query Sebelum | Query Sesudah | Waktu Sebelum | Waktu Sesudah | Memori Sesudah |
|---|---:|---:|---:|---:|---:|
| **Rekap nilai (Dosen)** *(Terburuk)* | **52 query** | **10 query** | 32.40 ms | **6.81 ms** | 31 MB |
| **Daftar mata kuliah** | 19 query | **4 query** | 25.10 ms | **7.19 ms** | 30 MB |
| **Detail mata kuliah** | 11 query | **6 query** | 14.86 ms | **9.40 ms** | 31 MB |
| **Daftar pengumpulan (Dosen)** | 5 query | **4 query** | 13.65 ms | **11.20 ms** | 31 MB |
| **Dashboard dosen** | 4 query | **1 query** | 4.99 ms | **1.15 ms** | 30 MB |
| **Dashboard mahasiswa** | 4 query | **1 query** | 4.74 ms | **1.20 ms** | 30 MB |
| **Daftar tugas** | 1 query | **1 query** | 1.65 ms | **1.40 ms** | 32 MB |

#### Analisis Halaman Terburuk & Query N+1:
1. Halaman terburuk sebelum optimasi adalah **Rekap Nilai Dosen** (`52 query`) karena perulangan matriks `mahasiswa x tugas` memanggil relasi `submissions` dan `grade` secara *lazy loading* satu per satu:
   ```sql
   select * from "submissions" where "submissions"."user_id" = ? and "assignment_id" = ? limit 1
   select * from "grades" where "grades"."submission_id" = ? limit 1
   ```
2. Hasil `EXPLAIN` pada query pencarian submission:
   - Kolom `type`: **`const` / `ref`** (menggunakan index unik `submissions_assignment_id_user_id_unique`).
   - Kolom `rows`: **`1`** (database langsung menemukan 1 baris tanpa memindai seluruh tabel).

#### Bukti Tampilan Halaman yang Dioptimasi di Produksi:

![Daftar Mata Kuliah Mahasiswa (Query Terarah)](images/live-m11-courses-mhs.png)

![Rekap Nilai Dosen: 31 Mahasiswa x 5 Tugas (Turun dari 52 ke 10 Query)](images/live-m11-rekap-nilai.png)

---

### BREAK: Tujuh Percobaan Optimisasi (45 Menit)

1. **Pasang `Model::preventLazyLoading()` di `AppServiceProvider`, buka seluruh halaman:**  
   Pada `app/Providers/AppServiceProvider.php` baris 32 (`Model::preventLazyLoading(! app()->isProduction());`), setiap kali ada relasi yang lupa di-eager-load langsung muncul `LazyLoadingViolationException`. Seluruh halaman yang sempat melanggar langsung diperbaiki menggunakan `with()` dan `load()`.
2. **Hapus semua `with()` dari controller, ukur ulang:**  
   Saat eager loading dimatikan di `CourseController` dan `GradeController`, jumlah query melonjak kembali (misal Rekap Nilai naik dari 10 query menjadi 52 query).
3. **Ganti `withCount('students')` menjadi `count($course->students)`:**  
   Memanggil `count($course->students)` menarik seluruh objek model `User` ke memori RAM PHP (tab Models Debugbar melonjak), sedangkan `withCount('students')` hanya menjalankan 1 subquery `COUNT(*)` di SQL dan mengembalikan angka integer saja.
4. **Hapus index pada kolom filter, jalankan `EXPLAIN`:**  
   Tanpa index, kolom `type` berubah menjadi **`ALL`** (*Full Table Scan*), di mana database harus membaca seluruh baris tabel dari awal sampai akhir.
5. **Naikkan data seeder dengan puluhan mahasiswa dan ratusan submission:**  
   Pada halaman Rekap Nilai tanpa optimasi, lonjakan query membengkak berbanding lurus dengan jumlah mahasiswa dikali jumlah tugas. Setelah optimasi `with()` dan seleksi kolom spesifik, jumlah query tetap konstan **di bawah 15 query**.
6. **Jalankan `php artisan config:cache`, lalu panggil `env('APP_NAME')` di controller:**  
   Fungsi `env()` mengembalikan **`null`** setelah `config:cache` aktif karena Laravel tidak lagi membaca file `.env` di setiap request. Seluruh konfigurasi wajib diambil lewat `config('app.name')`.
7. **Pasang cache 10 menit pada nilai mahasiswa, ubah nilainya, lalu muat ulang:**  
   Mahasiswa tetap melihat angka nilai lama (*stale data*) meskipun dosen sudah memperbarui nilainya. Karena itu, data nilai dan notifikasi **sengaja tidak di-cache**.

---

### BUILD: Optimisasi KampusLMS (Ringkasan Implementasi)

1. **Pencegahan N+1 & Strict Mode:** `Model::preventLazyLoading(! app()->isProduction())` aktif di `AppServiceProvider.php` dan seluruh halaman berjalan tanpa pelanggaran.
2. **Optimasi Rekap Nilai & Daftar Mata Kuliah:** `GradeController::courseGrades()` membatasi kolom dengan `select()` dan eager load terarah (`load([...])`), memangkas query dari **52 menjadi 10 query**.
3. **Migrasi Index Tambahan:** Berkas `database/migrations/2026_11_01_000090_add_performance_indexes.php` menambahkan 5 index strategis (`courses_status_lecturer_index`, `course_user_user_course_index`, `materials_course_created_index`, `submissions_user_assignment_index`, dan `grades_graded_by_index`).
4. **Cache Dashboard dengan Auto-Invalidation:** `DashboardController` meng-cache jumlah mata kuliah dan pengguna dengan `Cache::remember()`, serta membersihkannya otomatis lewat lifecycle hooks `saved`/`deleted` pada model `Course` dan `User`.
5. **Bebas `env()` di Luar `config/`:** Seluruh kode aplikasi memakai `config(...)` sehingga aman saat `php artisan config:cache` dijalankan di produksi.

---

## 11.4 Checkpoint Minggu 11

- [x] **Halaman terburuk sebelum optimasi:** Rekap Nilai Dosen (52 query) akibat *nested N+1 query* pada perulangan mahasiswa x tugas.
- [x] **Peragaan N+1:** Mematikan `with()` di controller langsung memicu lonjakan query pada tab Queries Debugbar.
- [x] **`withCount()` vs `count()`:** `withCount()` menghitung jumlah di SQL tanpa memuat model ke RAM PHP.
- [x] **Index & `EXPLAIN`:** Index komposit terpakai (`USING INDEX` / `ref`, bukan `ALL`).
- [x] **Data yang haram di-cache:** Nilai mahasiswa, status pengumpulan tugas, dan notifikasi belum dibaca (karena harus real-time).
- [x] **`env()` setelah `config:cache`:** Mengembalikan `null`, sehingga di produksi wajib memakai `config()`.
