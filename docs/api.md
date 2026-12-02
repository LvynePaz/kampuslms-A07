# Dokumentasi Kontrak REST API v1 — KampusLMS (Kelompok A07)

**Status Dokumen:** Final (Minggu 15)  

Dokumen ini mendefinisikan kontrak seluruh endpoint **REST API `/api/v1`** pada aplikasi **KampusLMS (Laravel 12 + Laravel Sanctum)** berdasarkan implementasi aktual pada `routes/api.php`, `app/Http/Controllers/Api/V1/`, `app/Http/Resources/`, `app/Support/ApiResponse.php`, dan `bootstrap/app.php`.

## 1. Informasi Umum & Autentikasi

- **Base URL:**
  - Lokal: `http://localhost:8000/api/v1`
  - URL Railway yang tercatat/pernah digunakan: `https://kampuslms-kelompok-a07-production.up.railway.app/api/v1` (status produksi dan keterjangkauannya saat ini belum diverifikasi)
- **Format Data:**
  - Umum: `Accept: application/json` dan `Content-Type: application/json`
  - Unggah berkas tugas: `Accept: application/json` dan `Content-Type: multipart/form-data`
- **Skema Autentikasi (Bearer Token):**
  Seluruh endpoint selain `POST /auth/login` dilindungi middleware `auth:sanctum`. Klien wajib mengirimkan header:
  ```http
  Authorization: Bearer <plainTextToken>
  Accept: application/json
  ```
- **Pembatasan Laju Permintaan (Rate Limiting):**
  - **Global API (`throttle:api`):** Maksimal **60 permintaan per menit** per `user_id` (atau per IP jika belum terautentikasi).
  - **Login (`throttle:login`):** Maksimal **5 percobaan per menit** per kombinasi `lowercase(email)|IP`.

## 2. Format Standar Respons & Status Error

### A. Format Sukses (Item & Koleksi)
Seluruh endpoint resource menggunakan pembungkus `App\Support\ApiResponse`:

- **Single Item:**
  ```json
  {
    "data": { ... }
  }
  ```
- **Paginated Collection (15 item per halaman):**
  ```json
  {
    "data": [ ... ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "total": 1
    }
  }
  ```

### B. Daftar Status Error Standar

| Status HTTP | Makna | Contoh Struktur Respons |
|---|---|---|
| `401 Unauthorized` | Token tidak dikirim, tidak valid, atau sudah dicabut (`logout`) | `{"message": "Unauthenticated."}` |
| `403 Forbidden` | Terautentikasi, tetapi role/Policy menolak akses ke resource | `{"message": "Anda tidak memiliki akses ke sumber daya ini."}` |
| `404 Not Found` | Resource dengan `id` terkait tidak ditemukan (termasuk proteksi IDOR notifikasi) | `{"message": "No query results for model [...] ..."}` |
| `409 Conflict` | Konflik data bisnis (mis. mahasiswa sudah pernah mengumpulkan tugas lewat API) | `{"message": "Pengumpulan untuk tugas ini sudah ada."}` |
| `419 Page Expired` | `bootstrap/app.php` menyediakan handler JSON untuk `TokenMismatchException`, tetapi route API yang diperiksa tidak tampak menggunakan middleware CSRF; karena itu, ini bukan respons umum endpoint API. | `{"message": "CSRF token mismatch."}` jika handler tersebut menerima exception |
| `422 Unprocessable Content` | Validasi input gagal, atau pengumpulan ditolak karena melewati tenggat saat `allow_late = false` | Bentuk respons bergantung pada penyebabnya; lihat contoh di bawah |
| `429 Too Many Requests` | Melebihi batas `throttle:login` (5/menit) atau `throttle:api` (60/menit) | `{"message": "Too Many Attempts."}` |

Untuk kegagalan validasi biasa, respons berisi `message` dan `errors`. Contoh struktur:

```json
{
  "message": "Data yang diberikan tidak valid.",
  "errors": {
    "field": ["Pesan validasi."]
  }
}
```

Penolakan pengumpulan tugas karena tenggat sudah lewat dan `allow_late = false` dikembalikan langsung oleh endpoint pengumpulan. Respons ini berisi `message` saja, tanpa `errors`:

```json
{
  "message": "Batas waktu pengumpulan tugas telah berakhir dan tugas ini tidak menerima pengumpulan terlambat."
}
```

## 3. Ringkasan Endpoint `/api/v1`

| Method | Endpoint | Auth | Role / Otorisasi | Keterangan |
|---|---|---|---|---|
| `POST` | `/api/v1/auth/login` | Publik (`throttle:login`) | Semua | Login & terbitkan Bearer token Sanctum |
| `POST` | `/api/v1/auth/logout` | Bearer | Pengguna login | Cabut token aktif saat ini |
| `GET` | `/api/v1/me` | Bearer | Pengguna login | Profil pengguna yang sedang login |
| `GET` | `/api/v1/users/{id}` | Bearer | `admin` atau pemilik `id` | Detail pengguna (`UserResource`) |
| `GET` | `/api/v1/courses` | Bearer | `dosen`, `mahasiswa` (`admin` -> `403`) | Daftar mata kuliah terpaginasi |
| `GET` | `/api/v1/courses/{id}` | Bearer | `CoursePolicy@view` | Detail mata kuliah |
| `GET` | `/api/v1/courses/{id}/materials` | Bearer | `CoursePolicy@view` | Daftar materi mata kuliah |
| `GET` | `/api/v1/courses/{id}/assignments` | Bearer | `CoursePolicy@view` | Daftar tugas mata kuliah |
| `POST` | `/api/v1/assignments` | Bearer | `AssignmentPolicy@create` + `CoursePolicy@update` | Buat tugas baru |
| `PUT/PATCH` | `/api/v1/assignments/{id}` | Bearer | `AssignmentPolicy@update` | Perbarui tugas |
| `DELETE` | `/api/v1/assignments/{id}` | Bearer | `AssignmentPolicy@delete` | Hapus tugas beserta submission & berkas fisiknya |
| `GET` | `/api/v1/assignments/{id}/submissions` | Bearer | `AssignmentPolicy@update` | Daftar submission mahasiswa pada tugas |
| `POST` | `/api/v1/assignments/{assignmentId}/submissions` | Bearer | `AssignmentPolicy@submit` | Unggah pengumpulan tugas (mahasiswa) |
| `PUT` | `/api/v1/submissions/{id}/grade` | Bearer | `SubmissionPolicy@grade` | Beri atau perbarui nilai submission (dosen/admin) |
| `GET` | `/api/v1/notifications` | Bearer | Pengguna login | Kotak masuk notifikasi pengguna |
| `POST` | `/api/v1/notifications/{id}/read` | Bearer | Pemilik notifikasi | Tandai 1 notifikasi telah dibaca |

## 4. Spesifikasi Detail Tiap Endpoint

### 4.1 Autentikasi & Profil

#### 1) `POST /api/v1/auth/login`
Mengautentikasi pengguna dan menerbitkan Sanctum personal access token.
- **Autentikasi:** Tidak diperlukan (dibatasi `throttle:login` = 5/menit).
- **Request Body (`application/json`):**
  ```json
  {
    "email": "mahasiswa@kampuslms.test",
    "password": "password"
  }
  ```
  - `email`: `required|email`
  - `password`: `required|string`
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": {
      "user": {
        "id": 3,
        "name": "Budi Santoso",
        "email": "mahasiswa@kampuslms.test",
        "role": "mahasiswa",
        "nim_nip": "10241001"
      },
      "token": "1|abcdefghijklmnopqrstuvwxyz..."
    }
  }
  ```
- **Error:**
  - `422`: Kredensial salah atau format email/password tidak valid. Untuk kredensial salah, respons validasi memiliki bentuk:
    ```json
    {
      "message": "Data yang diberikan tidak valid.",
      "errors": {
        "email": ["Kredensial yang diberikan tidak cocok dengan data kami."]
      }
    }
    ```
  - `429`: Melebihi 5 percobaan per menit.

#### 2) `POST /api/v1/auth/logout`
Menghapus `currentAccessToken()` yang digunakan pada request ini.
- **Autentikasi:** `Bearer <token>`
- **Request Body:** Tidak ada.
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": {
      "message": "Berhasil logout."
    }
  }
  ```
- **Error:** `401`.

#### 3) `GET /api/v1/me`
Mengembalikan data pengguna yang sedang terautentikasi.
- **Autentikasi:** `Bearer <token>`
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": {
      "id": 3,
      "name": "Budi Santoso",
      "email": "mahasiswa@kampuslms.test",
      "role": "mahasiswa",
      "nim_nip": "10241001"
    }
  }
  ```
- **Error:** `401`.

#### 4) `GET /api/v1/users/{id}`
Mengambil detail pengguna tertentu.
- **Otorisasi:** Hanya `admin` atau pengguna dengan `id` yang sama (`$currentUser->id === $id`).
- **Respons Sukses (`200 OK`):** Sama seperti `UserResource` pada `/me`.
- **Error:** `401`, `403` (bukan admin & mengakses user lain), `404` (user tidak ditemukan).

### 4.2 Mata Kuliah, Materi, dan Daftar Tugas

#### 5) `GET /api/v1/courses`
Mengambil daftar mata kuliah sesuai peran pengguna (diurutkan berdasarkan `id`, 15 item/halaman).
- **Otorisasi & Scope:**
  - `dosen`: hanya mata kuliah dengan `lecturer_id = user.id`.
  - `mahasiswa`: hanya mata kuliah yang diikuti melalui tabel pivot `course_user`.
  - `admin` / role lain: ditolak dengan `403`.
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": [
      {
        "id": 1,
        "code": "SI2514024",
        "name": "Pemrograman Web",
        "description": "Pengembangan aplikasi web modern dengan Laravel.",
        "sks": 3,
        "status": "active",
        "lecturer": {
          "id": 2,
          "name": "Dr. Aidil Saputra",
          "email": "dosen@kampuslms.test",
          "role": "dosen",
          "nim_nip": "198801012015041001"
        },
        "materials_count": 4,
        "assignments_count": 3
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "total": 1
    }
  }
  ```
- **Error:** `401`, `403`.

#### 6) `GET /api/v1/courses/{id}`
Mengambil detail satu mata kuliah.
- **Otorisasi (`CoursePolicy@view`):** `admin`, dosen pengampu, atau mahasiswa yang terdaftar pada mata kuliah tersebut.
- **Respons Sukses (`200 OK`):** `{ "data": <CourseResource> }` (memuat `lecturer`, `materials_count`, `assignments_count`).
- **Error:** `401`, `403`, `404`.

#### 7) `GET /api/v1/courses/{id}/materials`
Mengambil daftar materi pada mata kuliah (diurutkan `id` asc, 15 item/halaman).
- **Otorisasi:** `CoursePolicy@view`.
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": [
      {
        "id": 10,
        "course_id": 1,
        "title": "Modul Minggu 15",
        "description": "Integrasi dan uji ketahanan sistem",
        "type": "file",
        "original_name": "modul-15.pdf",
        "external_url": null,
        "created_at": "2026-11-25T08:00:00.000000Z",
        "uploader": {
          "id": 2,
          "name": "Dr. Aidil Saputra",
          "email": "dosen@kampuslms.test",
          "role": "dosen",
          "nim_nip": "198801012015041001"
        }
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "total": 1
    }
  }
  ```
- **Error:** `401`, `403`, `404`.

#### 8) `GET /api/v1/courses/{id}/assignments`
Mengambil daftar tugas pada mata kuliah (diurutkan `due_at` desc, 15 item/halaman).
- **Otorisasi:** `CoursePolicy@view`.
- **Query Parameters (opsional):**
  - `status`: `draft` atau `published` (untuk role `mahasiswa`, sistem **selalu memaksa** filter `status = published` sehingga tugas `draft` tidak pernah bocor).
  - `page`: integer minimal `1`.
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": [
      {
        "id": 5,
        "course_id": 1,
        "title": "Tugas 1 - ERD",
        "instructions": "Buat ERD sistem LMS.",
        "due_at": "2026-12-01T23:59:00.000000Z",
        "max_score": 100,
        "allow_late": true,
        "status": "published",
        "created_at": "2026-11-20T10:00:00.000000Z",
        "course": {
          "id": 1,
          "code": "SI2514024",
          "name": "Pemrograman Web",
          "description": "...",
          "sks": 3,
          "status": "active",
          "lecturer": { "...": "..." }
        }
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "total": 1
    }
  }
  ```
- **Error:** `401`, `403`, `404`, `422` (jika query `status`/`page` tidak valid).

### 4.3 Manajemen Tugas (Dosen / Admin)

#### 9) `POST /api/v1/assignments`
Membuat tugas baru pada mata kuliah tertentu.
- **Otorisasi (dievaluasi SEBELUM validasi input):**
  1. `Gate::authorize('create', Assignment::class)` (`admin` atau `dosen`; mahasiswa langsung mendapat `403` meskipun payload kosong).
  2. `Gate::authorize('update', $course)` (`admin` atau dosen pengampu `course_id` terkait).
- **Request Body (`application/json`):**
  ```json
  {
    "course_id": 1,
    "title": "Tugas Akhir API",
    "instructions": "Kumpulkan laporan PDF.",
    "due_at": "2026-12-10 23:59:00",
    "max_score": 100,
    "allow_late": false,
    "status": "published"
  }
  ```
  - `course_id`: `required|integer|exists:courses,id`
  - `title`: `required|string|max:255`
  - `instructions`: `nullable|string`
  - `due_at`: `required|date`
  - `max_score`: `sometimes|integer|min:1|max:100` (default DB: `100`)
  - `allow_late`: `sometimes|boolean` (default DB: `true`)
  - `status`: `sometimes|in:draft,published` (default: `draft`)
- **Efek Samping:** Jika `status === 'published'`, memicu event `AssignmentPublished` untuk mengirim notifikasi antrean ke mahasiswa terdaftar.
- **Respons Sukses (`201 Created`):** `{ "data": <AssignmentResource> }`.
- **Error:** `401`, `403`, `422`.

#### 10) `PUT /api/v1/assignments/{id}` & `PATCH /api/v1/assignments/{id}`
Memperbarui atribut tugas yang ada.
- **Otorisasi:** `AssignmentPolicy@update` (`admin` atau dosen pengampu mata kuliah).
- **Request Body (`application/json`, semua field `sometimes`):**
  - `title`, `instructions`, `due_at`, `max_score`, `allow_late`, `status` (`draft|published`).
- **Efek Samping:** Jika status berubah dari selain `published` menjadi `published`, memicu event `AssignmentPublished`.
- **Respons Sukses (`200 OK`):** `{ "data": <AssignmentResource> }`.
- **Error:** `401`, `403`, `404`, `422`.

#### 11) `DELETE /api/v1/assignments/{id}`
Menghapus tugas beserta seluruh submission terkait dalam transaksi database (model hook `Submission::deleting` turut menghapus berkas fisik dari disk privat `'local'`).
- **Otorisasi:** `AssignmentPolicy@delete` (`admin` atau dosen pengampu).
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": {
      "message": "Tugas berhasil dihapus."
    }
  }
  ```
- **Error:** `401`, `403`, `404`.

#### 12) `GET /api/v1/assignments/{id}/submissions`
Mengambil daftar submission mahasiswa pada sebuah tugas (urut `submitted_at` desc, 15 item/halaman).
- **Otorisasi:** `AssignmentPolicy@update` (`admin` atau dosen pengampu).
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": [
      {
        "id": 12,
        "assignment_id": 5,
        "user_id": 3,
        "original_name": "answer.pdf",
        "file_size": 2097152,
        "file_size_human": "2.0 MB",
        "note": "Jawaban tugas",
        "submitted_at": "2026-11-28T14:20:00.000000Z",
        "is_late": false,
        "student": {
          "id": 3,
          "name": "Budi Santoso",
          "email": "mahasiswa@kampuslms.test",
          "role": "mahasiswa",
          "nim_nip": "10241001"
        },
        "grade": {
          "id": 7,
          "submission_id": 12,
          "graded_by": 2,
          "score": "90.00",
          "feedback": "Bagus",
          "graded_at": "2026-11-29T09:00:00.000000Z",
          "grader": { "...": "..." }
        }
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "total": 1
    }
  }
  ```
- **Error:** `401`, `403`, `404`.

### 4.4 Pengumpulan Tugas & Penilaian

#### 13) `POST /api/v1/assignments/{assignmentId}/submissions`
Mengunggah berkas jawaban tugas oleh mahasiswa.
- **Otorisasi (`AssignmentPolicy@submit`):** Hanya `mahasiswa` yang terdaftar pada mata kuliah terkait dan status tugas harus `published`.
- **Aturan Bisnis & Validasi (`multipart/form-data`):**
  1. Jika `! $assignment->allow_late && now()->gt($assignment->due_at)` -> ditolak `422`.
  2. `file`: `required|file|mimes:pdf,doc,docx|max:10240` (maksimal 10 MB melalui API; 5 MB melalui form web).
  3. `note`: `nullable|string`.
  4. Jika mahasiswa sudah memiliki submission pada tugas ini -> ditolak `409 Conflict` (pengumpulan ulang hanya melalui antarmuka web).
  5. `is_late` dihitung otomatis di server berdasarkan `$assignment->due_at->isPast()`. Berkas disimpan di disk privat `'local'` pada folder `submissions/{assignmentId}`.
- **Respons Sukses (`201 Created`):** `{ "data": <SubmissionResource> }` (memuat `student` dan `grade`).
- **Error:** `401`, `403`, `404`, `409`, `422`.

#### 14) `PUT /api/v1/submissions/{id}/grade`
Memberi atau memperbarui nilai dan feedback pada submission mahasiswa (`updateOrCreate`).
- **Otorisasi (`SubmissionPolicy@grade`):** `admin` atau dosen pengampu mata kuliah terkait.
- **Request Body (`application/json`):**
  ```json
  {
    "score": 85,
    "feedback": "Struktur kode rapi."
  }
  ```
  - `score`: `required|numeric|min:0|max:<assignment.max_score>`
  - `feedback`: `nullable|string`
- **Efek Samping:** Memicu event `SubmissionGraded` untuk mengirim notifikasi nilai ke pemilik submission.
- **Respons Sukses:**
  - `201 Created` jika nilai baru dibuat (`wasRecentlyCreated === true`).
  - `200 OK` jika nilai yang sudah ada diperbarui.
  ```json
  {
    "data": {
      "id": 7,
      "submission_id": 12,
      "graded_by": 2,
      "score": "85.00",
      "feedback": "Struktur kode rapi.",
      "graded_at": "2026-11-30T10:00:00.000000Z",
      "grader": {
        "id": 2,
        "name": "Dr. Aidil Saputra",
        "email": "dosen@kampuslms.test",
        "role": "dosen",
        "nim_nip": "198801012015041001"
      }
    }
  }
  ```
- **Error:** `401`, `403`, `404`, `422`.

### 4.5 Notifikasi

#### 15) `GET /api/v1/notifications`
Mengambil daftar notifikasi milik pengguna yang sedang login (urut terbaru, 15 item/halaman).
- **Autentikasi:** `Bearer <token>`
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": [
      {
        "id": "9d8a7b6c-1234-4567-89ab-0123456789ef",
        "type": "App\\Notifications\\NewAssignmentNotification",
        "data": {
          "assignment_id": 5,
          "title": "Tugas 1 - ERD"
        },
        "read_at": null,
        "created_at": "2026-11-28T09:00:00.000000Z"
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "total": 1
    }
  }
  ```
- **Error:** `401`.

#### 16) `POST /api/v1/notifications/{id}/read`
Menandai satu notifikasi milik pengguna yang sedang login sebagai telah dibaca (`read_at = now()`).
- **Proteksi IDOR:** Query dilakukan melalui `$request->user()->notifications()->whereKey($id)->firstOrFail()`, sehingga mengakses UUID notifikasi milik pengguna lain akan langsung mengembalikan `404 Not Found`.
- **Respons Sukses (`200 OK`):**
  ```json
  {
    "data": {
      "id": "9d8a7b6c-1234-4567-89ab-0123456789ef",
      "read_at": "2026-11-30T10:15:00.000000Z"
    }
  }
  ```
- **Error:** `401`, `404`.

---

## 5. Contoh Alur Pengujian Cepat (`curl`)

```bash
# 1. Login untuk mendapatkan Bearer token
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"mahasiswa@kampuslms.test","password":"password"}' \
  | php -r 'echo json_decode(file_get_contents("php://stdin"), true)["data"]["token"] ?? "";')

# 2. Cek profil pengguna aktif
curl -s http://localhost:8000/api/v1/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"

# 3. Lihat daftar mata kuliah & tugas (hanya published untuk mahasiswa)
curl -s http://localhost:8000/api/v1/courses \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"

# 4. Kumpulkan berkas tugas (multipart/form-data)
curl -s -X POST http://localhost:8000/api/v1/assignments/1/submissions \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -F "file=@jawaban.pdf" \
  -F "note=Pengumpulan via API"

# 5. Logout (mencabut token)
curl -s -X POST http://localhost:8000/api/v1/auth/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

