
# Minggu 15 — Nova Kartika Candra

## 1. READ — Mempelajari Fitur Anggota Kelompok

**Anggota yang dipelajari:** Nur Diah Indah Claryza (10241059)  
**Fitur:** Daftar Pengumpulan Tugas Dosen (Monitoring Pengumpulan Tugas)

### Gambaran Umum Fitur

Fitur Daftar Pengumpulan Tugas digunakan dosen untuk melihat status pengumpulan tugas mahasiswa dalam satu mata kuliah. Dosen dapat membuka halaman ini melalui tombol **Lihat Pengumpulan** pada halaman detail tugas.

Halaman ini menampilkan seluruh mahasiswa yang terdaftar di mata kuliah, termasuk mahasiswa yang belum mengumpulkan tugas. Setiap mahasiswa akan memiliki status pengumpulan, yaitu Sudah mengumpulkan, Terlambat, atau Belum mengumpulkan.

### File yang Terlibat

Beberapa file yang digunakan dalam fitur ini antara lain:

- `routes/web.php`: Mengatur rute untuk membuka halaman monitoring pengumpulan tugas.
- `AssignmentController.php`: Mengambil data mahasiswa dan pengumpulan tugas, menghitung statistik, serta menampilkan halaman monitoring.
- `assignments/show.blade.php`: Menampilkan tombol Lihat Pengumpulan pada halaman detail tugas.
- `assignments/submissions.blade.php`: Menampilkan daftar mahasiswa, status pengumpulan, pencarian, filter, dan informasi nilai.
- `Course.php`: Mengatur relasi mata kuliah dengan mahasiswa yang terdaftar.
- `Assignment.php`: Mengatur relasi tugas dengan mata kuliah dan data pengumpulan.
- `Submission.php`: Mengatur data pengumpulan tugas, termasuk atribut `is_late`.
- `AssignmentPolicy.php`: Mengatur izin pengguna untuk mengelola tugas.
- `EnsureUserHasRole.php`: Memeriksa role pengguna melalui middleware.
- `SubmissionController.php`: Menyimpan pengumpulan tugas dan menentukan apakah pengumpulan terlambat.
- Migration `course_user`: Membuat tabel penghubung antara mata kuliah dan pengguna.
- Migration `submissions`: Membuat tabel untuk menyimpan data pengumpulan tugas.
- `RoleMiddlewareTest.php`: Menguji tampilan status pengumpulan dan pembatasan akses dosen.

### Alur Kerja Fitur

1. Dosen membuka halaman detail tugas.
2. Sistem menampilkan tombol Lihat Pengumpulan jika dosen memiliki izin untuk mengakses tugas tersebut.
3. Tombol mengarahkan dosen ke halaman monitoring melalui rute `dosen.assignments.submissions`.
4. Middleware `role:dosen` memeriksa role pengguna.
5. Controller menjalankan pemeriksaan izin menggunakan `Gate::authorize('update', $assignment)`.
6. Jika pengguna memiliki izin, sistem mengambil data mahasiswa yang terdaftar beserta data pengumpulan tugas dan nilainya.
7. Data tersebut kemudian ditampilkan dalam bentuk tabel pada halaman monitoring.

### Cara Data Mahasiswa dan Pengumpulan Ditampilkan

Data mahasiswa diambil melalui relasi `Course::students()` yang menggunakan tabel penghubung `course_user`. Setelah mendapatkan daftar mahasiswa, controller mencari data pengumpulan berdasarkan tugas yang sedang dibuka.

Dengan cara ini, mahasiswa yang belum mengumpulkan tugas tetap ditampilkan karena daftar utama berasal dari data pendaftaran mata kuliah, bukan hanya dari tabel `submissions`.

Jika mahasiswa belum memiliki data pengumpulan, sistem akan menampilkan status Belum mengumpulkan.

### Cara Penentuan Status Pengumpulan

Status pengumpulan ditentukan berdasarkan ada atau tidaknya data submission dan nilai `is_late`.

- **Sudah mengumpulkan:** Mahasiswa memiliki submission dan nilai `is_late` bernilai false.
- **Terlambat:** Mahasiswa memiliki submission dan nilai `is_late` bernilai true.
- **Belum mengumpulkan:** Mahasiswa belum memiliki submission untuk tugas tersebut.

Nilai `is_late` ditentukan saat mahasiswa mengirim tugas melalui `SubmissionController`. Sistem membandingkan waktu pengumpulan dengan batas waktu tugas (`due_at`). Jika tugas tidak mengizinkan pengumpulan terlambat, sistem akan menolak pengumpulan yang melewati tenggat.

### Cara Pembatasan Akses Diterapkan

Pembatasan akses menggunakan dua mekanisme, yaitu middleware dan policy.

- Middleware `role:dosen` memastikan pengguna yang membuka rute monitoring memiliki role dosen.
- `AssignmentPolicy` memeriksa apakah dosen merupakan pengampu mata kuliah dari tugas tersebut melalui `lecturer_id`.

Dengan demikian, dosen yang bukan pengampu mata kuliah tidak dapat membuka halaman monitoring tersebut.

### Hasil Pembelajaran dan Temuan

Dari fitur yang dipelajari, terdapat beberapa hal yang perlu diperhatikan:

1. Daftar mahasiswa diambil dari tabel pendaftaran mata kuliah sehingga mahasiswa yang belum mengumpulkan tugas tetap dapat ditampilkan.
2. Query monitoring belum memeriksa role `mahasiswa` secara khusus. Sistem mengandalkan data pada tabel `course_user` hanya berisi mahasiswa.
3. Jika pencarian atau filter tidak menemukan hasil, pesan yang ditampilkan masih berupa "Belum ada mahasiswa terdaftar". Pesan ini kurang sesuai jika sebenarnya mahasiswa sudah terdaftar tetapi tidak cocok dengan pencarian atau filter.
4. Statistik pengumpulan dihitung dari seluruh daftar mahasiswa sebelum pencarian dan filter diterapkan.
5. Pengujian yang tersedia mencakup ketiga status pengumpulan serta penolakan akses untuk dosen yang bukan pengampu. Pengujian tersebut dibaca sebagai bagian dari proses READ, tetapi tidak dijalankan.

Dari kegiatan READ ini, saya memahami bagaimana Laravel menggunakan relasi antarmodel untuk mengambil data, bagaimana controller mengolah data sebelum dikirim ke Blade, serta bagaimana middleware dan policy digunakan untuk membatasi akses berdasarkan role dan kepemilikan tugas.

## 2. BREAK — Analisis Hasil Pengujian

### BREAK #2 — Mata Kuliah Tanpa Mahasiswa

**Lulus**

Pengujian dilakukan dengan membuat mata kuliah baru tanpa mendaftarkan mahasiswa, kemudian membuka halaman rekap nilai mata kuliah tersebut.

Hasil pengujian:

- Mata kuliah berhasil dibuat tanpa mahasiswa.
- Halaman rekap nilai berhasil dibuka.
- Tidak muncul error meskipun jumlah mahasiswa masih nol.

**Kesimpulan:** Halaman rekap nilai dapat dibuka secara normal meskipun mata kuliah belum memiliki mahasiswa. Tidak ditemukan masalah pada kondisi tersebut.

### BREAK #4 — Input Karakter Panjang

**Lulus**

Pengujian dilakukan dengan mencoba memasukkan nama mata kuliah sepanjang 200 karakter dan mengunggah file dengan nama yang sangat panjang.

Hasil pengujian:

1. **Nama mata kuliah 200 karakter:** Sistem menolak penyimpanan dan menampilkan pesan validasi bahwa nama mata kuliah maksimal 150 karakter. Hal ini merupakan perilaku yang benar karena sistem sudah membatasi panjang input.
2. **Nama file sangat panjang:** File berhasil ditampilkan pada halaman tanpa menyebabkan tampilan melebar, berantakan, atau mengalami kerusakan layout.

**Kesimpulan:** Validasi nama mata kuliah berjalan dengan baik dan tampilan halaman tetap rapi ketika menggunakan nama file yang sangat panjang. Tidak ditemukan masalah pada kedua pengujian tersebut.