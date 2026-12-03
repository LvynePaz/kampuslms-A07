# Dokumentasi Keamanan & Matriks Pencegahan IDOR — KampusLMS (Kelompok A07)

Dokumen ini merangkum beberapa titik rawan **Insecure Direct Object Reference (IDOR)** dan otorisasi pada aplikasi **KampusLMS (Laravel 12)**. Tabel membedakan route web yang memakai prefix role dari route API yang memakai prefix `/api/v1`. Kolom test hanya menyebut pengujian yang ditemukan untuk skenario terkait, bukan bukti bahwa seluruh kemungkinan sudah diuji.

---

## 1. Definisi & Bahaya IDOR pada Sistem LMS

**Insecure Direct Object Reference (IDOR)** terjadi ketika aplikasi menerima parameter identifikasi objek (seperti `id` pada URL `/courses/{id}` atau `/submissions/{id}`) dan langsung menampilkan atau memodifikasi objek tersebut tanpa memverifikasi apakah pengguna yang sedang login memiliki hak atas objek tersebut.

Pada sistem LMS kampus:
* Mahasiswa nakal dapat mengganti angka ID pada URL untuk membaca jawaban tugas atau nilai mahasiswa lain.
* Dosen dapat secara tidak sengaja atau sengaja mengedit materi atau mengubah nilai pada mata kuliah yang diampu oleh dosen lain.

---

## 2. Tabel Matriks Titik Rawan IDOR & Solusi Penutupnya

| No | Titik Rawan / Endpoint Web | Endpoint API | Risiko yang diperiksa | Mekanisme otorisasi/query pada implementasi | Test terkait yang ditemukan | Catatan status |
|:--:|---|---|---|---|---|---|
| **1** | `GET /admin/courses`, `GET /dosen/courses`, `GET /mahasiswa/courses` | `GET /api/v1/courses` | Mahasiswa melihat mata kuliah yang tidak diikutinya. | Web: `CourseController@index` menyaring course dosen/mahasiswa di query; API: `Api\V1\CourseController@index` menyaring berdasarkan role. | `ApiV1Test::test_course_collections_are_scoped_and_paginated` menguji koleksi API. `RoleMiddlewareTest` menguji pembatasan role pada route dosen, bukan penyaringan koleksi web. | Query web/API terlihat di kode; cakupan koleksi API diuji. |
| **2** | `GET /dosen/courses/{course}`, `GET /mahasiswa/courses/{course}` | `GET /api/v1/courses/{id}` | Pengguna membuka detail course yang tidak berhak dilihat. | `CoursePolicy@view`: admin, dosen pengampu, atau mahasiswa terdaftar. | Test akses langsung ke detail course nonanggota tidak ditemukan pada test yang diperiksa. | Policy tersedia; test khusus akses detail belum dibuktikan. |
| **3** | `PUT/PATCH /admin/courses/{course}` | — (tidak tersedia) | Pengguna non-admin mencoba mengubah data course melalui route web. | Route berada dalam middleware `role:admin`; controller juga memanggil `CoursePolicy@update`. Tidak ada route edit course dosen atau API update course. | `RoleMiddlewareTest::test_admin_routes_require_an_admin_role` menguji middleware pada route admin, bukan update course secara langsung. | Route web admin-only; tidak ada endpoint update API. |
| **4** | `DELETE /admin/courses/{course}` | — (tidak tersedia) | Dosen atau mahasiswa mencoba menghapus course. | Middleware `role:admin` dan `CoursePolicy@delete` yang hanya mengizinkan admin. | `RoleMiddlewareTest::test_admin_routes_require_an_admin_role` menguji beberapa route admin, bukan DELETE course secara langsung. | Route dan policy admin-only. |
| **5** | `GET /dosen/materials/{material}`, `GET /mahasiswa/materials/{material}`, `GET /materials/{material}/file`, `GET /materials/{material}/download` | `GET /api/v1/courses/{id}/materials` (daftar materi course; tidak ada API unduh satu materi) | Mahasiswa mengakses materi course yang tidak diikutinya. | Web: `MaterialPolicy@view` untuk tampilan/berkas dan `MaterialPolicy@download` untuk unduh; API daftar materi memakai `CoursePolicy@view`. | `MaterialFeatureTest::test_unenrolled_student_is_forbidden_from_downloading_material` menguji unduh oleh mahasiswa yang tidak terdaftar. | Test unduh nonanggota tersedia; API hanya menyediakan daftar materi. |
| **6** | `POST /dosen/courses/{course}/materials` | — (tidak tersedia) | Mahasiswa atau dosen lain mencoba menambahkan materi ke course. | `MaterialController@store` memanggil `Gate::authorize('update', $course)`; `CoursePolicy@update` membatasi ke admin atau dosen pengampu. Route web berada di grup `role:dosen`. | `MaterialFeatureTest` menguji dosen dapat mengunggah materi; test penolakan dosen lain pada route ini tidak ditemukan. | Otorisasi terlihat di kode; test positif ada, test lintas dosen belum dibuktikan. |
| **7** | `GET /dosen/assignments/{assignment}`, `GET /mahasiswa/assignments/{assignment}` | `GET /api/v1/courses/{id}/assignments` (daftar; tidak ada API detail assignment) | Mahasiswa membuka tugas draft atau tugas dari course lain. | Web detail memakai `AssignmentPolicy@view`. API daftar memakai `CoursePolicy@view` dan memaksa filter `published` untuk mahasiswa. | `RoleMiddlewareTest::test_student_cannot_see_or_view_draft_assignment` menguji tugas draft pada web. | Test draft tersedia; API tidak menyediakan endpoint detail assignment. |
| **8** | `POST /dosen/courses/{course}/assignments` | `POST /api/v1/assignments` | Mahasiswa mencoba membuat assignment. | Web: `CoursePolicy@update` pada course. API: `AssignmentPolicy@create`, lalu `CoursePolicy@update` pada course yang dipilih. | `ApiV1Test::test_students_cannot_create_assignments_and_forbidden_response_matches_contract` menguji penolakan mahasiswa pada API. | Test penolakan API tersedia; test web khusus tidak ditemukan. |
| **9** | `GET /submissions/{submission}/download` | — (tidak tersedia) | Mahasiswa mencoba mengunduh submission milik mahasiswa lain. | `SubmissionPolicy@view` mengizinkan pemilik, dosen pengampu, atau admin. | `SubmissionSecurityTest::test_idor_protection_student_cannot_download_other_student_submission` menguji pemblokiran mahasiswa lain. | Route download dan test IDOR tersedia. |
| **10** | `POST /assignments/{assignment}/submissions` (pengumpulan dan pengumpulan ulang) | `POST /api/v1/assignments/{assignmentId}/submissions` | Pengguna yang tidak berhak mengirim submission; kemungkinan perubahan submission setelah dinilai. | Keduanya memeriksa `AssignmentPolicy@submit` (mahasiswa terdaftar dan tugas published). API menolak submission yang sudah ada dengan `409`; web menggunakan `updateOrCreate`, dan tidak memanggil `SubmissionPolicy@update`. | `SubmissionSecurityTest` menguji mahasiswa di luar course ditolak dan pengumpulan ulang web menimpa record. Test pengumpulan ulang setelah submission dinilai tidak ditemukan. | Akses role/pendaftaran diperiksa; larangan pengumpulan ulang setelah dinilai tidak terbukti pada route web. |
| **11** | `POST /dosen/submissions/{submission}/grades` | `PUT /api/v1/submissions/{id}/grade` | Mahasiswa menilai submission sendiri atau dosen lain menilai submission di luar course ampuannya. | Keduanya memakai `SubmissionPolicy@grade`, bukan `GradePolicy@create`. | `GradingFeatureTest` menguji dosen lain dan mahasiswa ditolak pada route web. `ApiV1Test` menguji grading API berhasil oleh dosen pemilik course, bukan penolakan pengguna lain. | Policy sesuai; test negatif web tersedia, test negatif API tidak ditemukan. |
| **12** | `PATCH /profile` | — (tidak tersedia) | Payload mengirim `role=admin` saat pengguna memperbarui profil. | `ProfileUpdateRequest` hanya memvalidasi `name` dan `email`; controller mengisi model dari data tervalidasi. | `ProfileTest` menguji pembaruan profil biasa; test payload perubahan `role` tidak ditemukan. | Kode tidak menerima `role` dari request tervalidasi; test khusus perubahan role belum dibuktikan. |

---

## 3. Prinsip Pertahanan Berlapis (Defense in Depth)

1. **Bukan Sekadar Menyembunyikan Tombol di Blade (`@can`):**  
   Penyembunyian tombol di antarmuka web hanya bertujuan untuk pengalaman pengguna (*UX*). Keamanan sesungguhnya ditegakkan di backend controller menggunakan:
   ```php
   Gate::authorize('view', $course);
   Gate::authorize('update', $assignment);
   ```
2. **Penyaringan Sejak di Database (Bukan di View):**  
   Daftar koleksi mata kuliah disaring sejak query SQL menggunakan klausa `where('lecturer_id', ...)` untuk dosen dan `whereHas('students', ...)` untuk mahasiswa, mencegah beban memori berlebih dan kebocoran data.
3. **Pemberian Status HTTP yang Tepat:**  
   Penolakan oleh middleware role atau `Gate`/Policy pada route yang diperiksa umumnya dikembalikan sebagai **HTTP 403 Forbidden**. Tidak semua pembatasan akses menghasilkan `403`: beberapa endpoint membatasi pencarian melalui relasi milik pengguna, sehingga objek yang bukan miliknya tidak ditemukan dan menghasilkan **HTTP 404 Not Found**. Contohnya, API mencari notifikasi melalui `$request->user()->notifications()`; UUID notifikasi milik pengguna lain tidak ditemukan oleh query tersebut. Karena itu, status respons perlu dijelaskan sesuai mekanisme endpoint, bukan dianggap selalu `403`.

---

## 4. Pengujian yang Terkait

Test berikut mencakup sebagian skenario di tabel; test tersebut tidak membuktikan setiap route atau setiap kemungkinan penyalahgunaan:

* `tests/Feature/RoleMiddlewareTest.php`: pembatasan role pada route admin/dosen, akses mahasiswa ke tugas draft, dan beberapa alur dosen.
* `tests/Feature/ApiV1Test.php`: scope koleksi course API, penolakan mahasiswa membuat assignment melalui API, serta skenario pengumpulan dan grading API.
* `tests/Feature/MaterialFeatureTest.php`: akses unduh materi oleh mahasiswa terdaftar dan penolakan mahasiswa yang tidak terdaftar.
* `tests/Feature/SubmissionSecurityTest.php`: penolakan submission mahasiswa di luar course, unduh submission milik mahasiswa lain, dan pengumpulan ulang web.
* `tests/Feature/GradingFeatureTest.php`: penolakan grading web oleh dosen lain dan mahasiswa.
* `tests/Feature/ProfileTest.php`: pembaruan profil biasa; test ini tidak menguji payload yang mencoba mengubah `role`.

Skrip `scripts/test-authz.sh` juga tersedia sebagai alat bantu pengujian. Keberadaan skrip saja tidak menunjukkan bahwa semua skenario pada matriks telah dijalankan atau lulus.
