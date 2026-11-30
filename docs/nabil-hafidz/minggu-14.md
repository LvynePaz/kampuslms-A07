*READ*

1. **Hasil menjalankan `php artisan test`:**
   Saat menjalankan `php artisan test` pada repositori KampusLMS, tercatat ada **114 test** (terdiri dari **5 Unit test** di `tests/Unit/` dan **109 Feature test** di `tests/Feature/`) dengan total **468 assertions**. **Seluruh 114 test lolos (`114 passed`)** dengan durasi eksekusi sekitar **4,36–6,20 detik** menggunakan basis data SQLite `:memory:` sesuai `phpunit.xml`.

2. **Membuat satu test sengaja gagal (`tests/Feature/ExampleTest.php`):**
   Pada `tests/Feature/ExampleTest.php` baris 19, assertion `$response->assertRedirect(route('login'));` diubah sementara menjadi `$response->assertStatus(200);` lalu dijalankan `php artisan test --filter=Tests\Feature\ExampleTest`. Output yang muncul:
   ```text
      FAIL  Tests\Feature\ExampleTest
     ⨯ the application returns a successful response

     Expected response status code [200] but received 302.
     Failed asserting that 302 is identical to 200.

     at tests\Feature\ExampleTest.php:19
        15▕     public function test_the_application_returns_a_successful_response(): void
        16▕     {
        17▕         $response = $this->get('/');
        18▕
     ➜  19▕         $response->assertStatus(200);
        20▕     }
   ```
   Baris keluaran yang menyebut berkas kita secara langsung adalah **`at tests\Feature\ExampleTest.php:19`** (disertai penunjuk panah `➜  19▕`), sehingga kita langsung tahu file dan baris assertion mana yang gagal. *(Perubahan uji pada `ExampleTest.php` sudah dikembalikan lagi setelah pengamatan).*

3. **Menelusuri exception lama di `storage/logs/laravel.log` sampai baris pertama di `app/`:**
   Pada `storage/logs/laravel.log` (entri tanggal `[2026-11-05 03:30:04]`, baris 13227–13294), ditemukan exception `Illuminate\View\ViewException` yang membungkus `[previous exception]`:
   ```text
   Illuminate\Database\LazyLoadingViolationException(code: 0): Attempted to lazy load [course] on model [App\Models\Material] but lazy loading is disabled. at .../HasAttributes.php:610
   ```
   Jika ditelusuri dari atas stack trace `[previous exception]`:
   - `#0` s.d. `#2` masih berada di dalam `vendor/laravel/framework/...` (`HasAttributes.php:569`, `HasAttributes.php:494`, `Model.php:2427`).
   - **Baris pertama yang berada di folder `app/` muncul pada frame `#3`:**
     ```text
     #3 C:/Sem5/Proweb/kampuslms-kelompok-A07/app/Policies/MaterialPolicy.php(35): Illuminate/Database/Eloquent/Model->__get('course')
     ```
   Frame `#4` memanggil `MaterialPolicy->update(User, Material)` saat view `resources/views/courses/show.blade.php` mengecek `@can('update', $material)`. Dari sini langsung terlihat akar masalahnya: baris 35 di `MaterialPolicy.php` mengakses `$material->course->lecturer_id` secara *lazy loading* padahal `Model::preventLazyLoading()` aktif.

4. **Memasang `DB::listen()` di `AppServiceProvider` dan membuka halaman rekap nilai:**
   Saat `DB::listen()` dipasang sementara di `app/Providers/AppServiceProvider.php` (`boot()`) untuk mencatat setiap SQL beserta *bindings* dan `time_ms` ke `storage/logs/laravel.log`, lalu halaman rekap nilai dosen dibuka (`GET /dosen/courses/1/grades` -> `GradeController@courseGrades`, mata kuliah `SI2514021` dengan 23 mahasiswa dan 3 tugas), log query yang tercatat menunjukkan:
   - Query `sessions` (baca/tulis sesi request) dan 2 query `select count(*) as aggregate from "notifications" ...` untuk badge notifikasi di navbar.
   - Dari logika **Rekap Nilai (`GradeController@courseGrades`)** sendiri, hanya tereksekusi **6 query SQL** terarah:
     1. `select * from "courses" where "id" = ? limit 1` (`bindings: ["1"]`, `0.12 ms`) — route model binding.
     2. `select "id", "name" from "users" where "users"."id" in (5)` (`0.19 ms`) — eager load dosen pengampu.
     3. `select "id", "course_id", "title", "max_score", "due_at" from "assignments" where "assignments"."course_id" in (1) order by "due_at" asc` (`0.53 ms`).
     4. `select "users"."id", "users"."name", "users"."nim_nip", ... from "users" inner join "course_user" on ... where "course_user"."course_id" in (1) order by "name" asc` (`0.39 ms`) — 23 mahasiswa.
     5. `select "id", "assignment_id", "user_id", "submitted_at" from "submissions" where "submissions"."user_id" in (4, 10, ..., 39) and "assignment_id" in (?, ?, ?)` (`bindings: [1, 2, 3]`, `0.61 ms`).
     6. `select "id", "submission_id", "score", "feedback" from "grades" where "grades"."submission_id" in (1, 2, ..., 18)` (`0.33 ms`).
   Hal ini membuktikan optimasi *eager loading* dari Minggu 11 berjalan bersih tanpa query N+1 berulang di dalam loop mahasiswa/tugas. *(Hook `DB::listen()` di `AppServiceProvider.php` sudah dihapus kembali setelah pengamatan).*


*BREAK*

| # | Yang dicoba | Yang harus Anda amati | Perilaku yang Terjadi | Penjelasan & Yang Dipelajari |
|---|---|---|---|---|
| 1 | Tulis test yang hanya `assertStatus(200)` pada `/dashboard`, lalu hapus seluruh isi method `DashboardController@index()` (`{}` kosong tanpa `return view(...)`) | Test tetap hijau | Saat `php artisan test --filter=ExampleTest` dijalankan, hasilnya tetap **`PASS` (`1 passed, 1 assertions`)** meskipun halaman `/dashboard` tidak lagi merender view, tidak mengambil data, dan hanya mengembalikan body kosong `""`. | Di Laravel, method controller yang kosong mengembalikan `null`, lalu `Router::toResponse()` mengubah `null` menjadi respons HTTP `200 OK` kosong. Test yang hanya memeriksa `assertStatus(200)` memberi rasa aman palsu (*false confidence*); minimal harus memeriksa isi teks/view (`assertViewIs`, `assertSee`), perubahan database (`assertDatabaseHas`), atau struktur JSON. |
| 2 | Hapus `Gate::authorize('viewGrades', $course)` dari `GradeController@courseGrades` (baris 68), lalu jalankan seluruh `php artisan test` | Apakah ada test yang merah? Kalau tidak, itu celah | Seluruh test suite tetap hijau: **`114 passed (468 assertions)` — tidak ada satu pun test yang merah!** Padahal saat `Gate::authorize('viewGrades', $course)` dihapus, dosen lain (yang bukan pengampu mata kuliah tersebut) bisa membuka rekap nilai seluruh mahasiswa di `GET /dosen/courses/{course}/grades`. | Ini adalah **celah keamanan nyata pada test suite kita**. `GradingFeatureTest` sudah menguji kasus positif (`test_lecturer_can_view_course_grades_recap`) dan `GradeController@store` sudah punya test negatif (`test_other_lecturer_cannot_grade_submission`), tetapi `courseGrades` belum memiliki test otorisasi negatif/IDOR (*other lecturer* harus mendapat `403 Forbidden`). Setiap endpoint yang memakai `Gate::authorize()` wajib punya pasangan test negatif (`403`) agar penghapusan proteksi langsung memicu test merah. |
| 3 | Hapus `use RefreshDatabase;` dari `UtsDemoFlowTest.php`, lalu jalankan test dua kali pada database SQLite uji yang sama | Test saling mengotori | Pada run pertama, test lolos (`1 passed, 65 assertions`). Pada run kedua, test langsung gagal dengan `UniqueConstraintViolationException: SQLSTATE[23000]: Integrity constraint violation: 19 UNIQUE constraint failed: users.email` pada email `admin@kampuslms.test`. | Tanpa `RefreshDatabase`, record yang dibuat oleh satu test (`admin@kampuslms.test`, `SI2514099`, dll.) menetap di database dan mengotori test berikutnya maupun eksekusi ulang. `RefreshDatabase` (yang membungkus tiap test dalam transaksi lalu melakukan rollback) menjaga setiap test tetap terisolasi dan *idempotent*. |
| 4 | Tulis test yang bergantung pada data seeder (`User::where('email', 'dosen@kampuslms.test')->firstOrFail()` tanpa `$this->seed()` atau factory), jalankan lewat `php artisan test` / CI | Gagal karena database CI berbeda | Test langsung gagal dengan `ModelNotFoundException: No query results for model [App\Models\User].` di baris query tersebut. Pada pipeline CI (`.github/workflows/ci.yml`), meski step awal sempat menjalankan `migrate:fresh --seed`, step berikutnya menjalankan `migrate:refresh --force` (menghapus semua data seed) lalu `php artisan test` berjalan di atas SQLite `:memory:` kosong sesuai `phpunit.xml`. | Test otomatis tidak boleh mengasumsikan database sudah berisi data seeder lokal. Setiap test harus menyiapkan datanya sendiri secara eksplisit lewat `Factory` atau `$this->seed()` di dalam test/setUp agar hasilnya deterministik baik di laptop lokal maupun di server CI. |
| 5 | Hapus `Storage::fake('local')` pada `MaterialFeatureTest::test_dosen_can_upload_pdf_material_to_private_disk_up_to_20mb`, lalu jalankan test | Berkas sungguhan menumpuk di `storage/` | Test tetap lolos (`1 passed, 9 assertions`), namun setelah diperiksa di `storage/app/private/materials/`, muncul berkas sungguhan baru `xIkEv0OQeJSqKg8e6BqmHtA6VYEXgnbCtTl97kEj.pdf` yang tertinggal permanen di disk lokal. *(Berkas uji sisa tersebut sudah dihapus kembali).* | Tanpa `Storage::fake('local')`, `UploadedFile::fake()` benar-benar ditulis ke filesystem proyek oleh Laravel `Storage::disk('local')`. Jika test dijalankan berkali-kali (apalagi pada test yang tidak menguji hapus file), folder `storage/app/private/` akan dipenuhi berkas sampah dan berpotensi mencampur data uji dengan berkas asli. |
| 6 | Rusak method `down()` pada migrasi `2026_10_29_000080_create_grade_exports_table.php` (`Schema::drop('tabel_tidak_ada')`), lalu jalankan test dan `migrate:refresh` | `RefreshDatabase` gagal | Saat menjalankan `php artisan test` (dengan `RefreshDatabase` bawaan Laravel 12), test ternyata tetap **lolos** karena `RefreshDatabase` menggunakan `migrate:fresh` (langsung drop seluruh tabel tanpa memanggil `down()`). Namun saat menjalankan `php artisan migrate:refresh --force` (yang juga dijalankan di `.github/workflows/ci.yml` baris 66), proses rollback langsung **gagal** dengan `QueryException: SQLSTATE[HY000]: General error: 1 no such table: tabel_tidak_ada`. | Method `down()` yang rusak tetap berisiko menggagalkan `migrate:rollback` / `migrate:refresh` maupun trait `DatabaseMigrations` serta step verifikasi rollback di CI. Menjaga `down()` tetap simetris dengan `up()` (misalnya `Schema::dropIfExists(...)`) penting agar rollback skema di staging/produksi maupun CI tidak macet. |
| 7 | Tinggalkan `dd('debug_break_7')` di `GradeController@courseGrades` (baris 67), lalu jalankan `php artisan test` | Seluruh test setelahnya berantakan | Saat eksekusi mencapai `GradingFeatureTest::test_lecturer_can_view_course_grades_recap`, terminal mencetak `"debug_break_7" // app\Http\Controllers\GradeController.php:67` lalu **proses PHPUnit langsung berhenti paksa (`exit 1`)**. Ringkasan hasil test tidak tercetak dan 10 berkas test setelahnya (`MaterialFeatureTest` sampai `UtsDemoFlowTest`) tidak pernah dijalankan sama sekali. | `dd()` (*dump and die*) memanggil `exit` sehingga langsung membunuh proses runner PHPUnit di tengah jalan (sedangkan `dump()` tanpa `die` mengacaukan header/body respons JSON atau HTML). Sisa kode debug seperti `dd()` atau `dump()` harus selalu dibersihkan sebelum commit (atau diperiksa lewat CI / `git diff`). |

