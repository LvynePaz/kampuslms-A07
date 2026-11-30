# Catatan Individu Minggu - 10 - Patra Ananda (10241061)

**Mata Kuliah:** SI2514024 - Pemrograman Web  
**Proyek:** KampusLMS (Kelompok A07)  
**Topik:** Realtime, Event, Queue, dan Notifikasi  

---

## 10.1 Konsep Event, Listener, Queue, dan Notifikasi

Pada aplikasi KampusLMS, pengiriman notifikasi kepada banyak mahasiswa tidak boleh dijalankan langsung di dalam siklus request HTTP utama karena memperlambat respons halaman. Oleh karena itu, controller cukup memicu event (`AssignmentPublished::dispatch()` atau `SubmissionGraded::dispatch()`), lalu Listener yang mengimplementasikan `ShouldQueue` meletakkan pekerjaan ke antrean database (`jobs`) agar dikerjakan di latar belakang oleh worker (`php artisan queue:work`).

---

## 10.3 Read, Break

### READ: Mengikuti Jejak Satu Job di Sistem (30 Menit)

#### 1. Matikan worker, buat satu tugas baru, lalu buka tabel `jobs`. Apa isinya?

**Jawab:**  
Ketika proses `php artisan queue:work` tidak dijalankan dan dosen mempublikasikan tugas baru dengan `QUEUE_CONNECTION=database`, halaman web tetap merespons sukses dan redirect normal, namun muncul 1 baris baru di tabel `jobs`:
- `queue`: `default`
- `attempts`: `0`
- `reserved_at`: `NULL`
- `available_at` & `created_at`: timestamp UNIX saat tugas dibuat.

#### 2. Baca kolom `payload`. Bisakah Anda mengenali nama Listener dan ID tugasnya?

**Jawab:**  
Ya, kolom `payload` berisi JSON terstruktur yang memuat:
- `"displayName"`: `App\Listeners\SendAssignmentPublishedNotification`
- `"maxTries"`: `3` dan `"backoff"`: `10`
- Di dalam objek `"data"."command"` (data model yang diserialisasi oleh `SerializesModels`), terlihat class event `App\Events\AssignmentPublished` beserta ID model `Assignment` yang dikirim.

#### 3. Jalankan `php artisan queue:work`, amati keluarannya, lalu periksa tabel `jobs` lagi.

**Jawab:**  
Saat perintah `php artisan queue:work` dijalankan di terminal:
- Terminal menampilkan log pemrosesan:  
  `App\Listeners\SendAssignmentPublishedNotification ........ RUNNING`  
  `App\Listeners\SendAssignmentPublishedNotification ........ DONE`
- Ketika tabel `jobs` diperiksa ulang, baris antrean tersebut **sudah hilang (0 baris)** karena job selesai dikerjakan dan otomatis dihapus dari antrean oleh worker.

#### 4. Periksa tabel `notifications`. Berapa baris yang muncul? Cocok dengan jumlah mahasiswa?

**Jawab:**  
Ketika dicek di database melalui Tinker (`DB::table('notifications')->count()`), jumlah baris yang muncul di tabel `notifications` **sama persis dengan jumlah mahasiswa yang terdaftar** di mata kuliah tersebut (`$assignment->course->students`). Setiap mahasiswa menerima 1 baris notifikasi unik dengan `id` UUID dan `notifiable_id` sesuai ID masing-masing mahasiswa.

![Kotak Masuk Notifikasi Mahasiswa di Produksi](images/live-m10-notifications.png)

#### 5. Baca kolom `data` pada satu notifikasi. Adakah yang tidak seharusnya tersimpan di situ?

**Jawab:**  
Ketika dicek di `App\Notifications\NewAssignmentNotification::toDatabase()`, kolom `data` hanya berisi:
```json
{
  "assignment_id": 1,
  "title": "Tugas 1: Pemodelan Database"
}
```
Dan pada `GradeReleasedNotification::toDatabase()`, kolom `data` hanya berisi `submission_id` dan `title`. **Tidak ada data sensitif** seperti skor nilai atau catatan feedback dosen yang tersimpan di payload tabel `notifications`.

---

### BREAK: Menguji Delapan Skenario Kerusakan (50 Menit)

#### 1. Set `QUEUE_CONNECTION=database`, jangan jalankan worker, buat tugas baru

**Jawab:**  
- **Yang diamati:** Aplikasi tetap menampilkan pesan sukses ("Tugas berhasil dibuat"), **tidak ada satu pun pesan error di layar**, tetapi lonceng notifikasi mahasiswa tetap kosong (0 notifikasi).
- **Penyebab:** Karena antrean hanya ditulis ke tabel `jobs`, tetapi tidak ada proses worker yang mengambil dan mengeksekusi job tersebut. Kegagalan senyap ini merupakan pelajaran utama karena jauh lebih sulit didiagnosis daripada error HTTP 500.

#### 2. Hapus `implements ShouldQueue` dari Listener, buat tugas untuk 40 mahasiswa

**Jawab:**  
- **Yang diamati:** Proses simpan tugas di browser dosen terasa melambat (blocking) karena PHP harus membuat dan menyisipkan 40 baris `notifications` secara sinkron di dalam request HTTP sebelum halaman selesai dimuat.

#### 3. Ganti `QUEUE_CONNECTION=sync`, ulangi nomor 2

**Jawab:**  
- **Yang diamati:** Meskipun Listener masih memakai `implements ShouldQueue`, driver `sync` memaksa job langsung dieksekusi saat itu juga di thread request web yang sama. Hasilnya identik dengan nomor 2: notifikasi langsung masuk ke tabel `notifications` tanpa perlu worker, tetapi respon browser menunggu seluruh pengiriman selesai.

#### 4. Buat Notification melempar exception, jalankan worker

**Jawab:**  
- **Yang diamati:** Worker mencoba menjalankan `SendAssignmentPublishedNotification` sebanyak 3 kali sesuai properti `public int $tries = 3;` dengan jeda `public int $backoff = 10;` detik. Setelah percobaan ke-3 tetap gagal, job dipindahkan ke tabel **`failed_jobs`** dan method `failed()` mencatat detail exception ke `storage/logs/laravel.log`.

#### 5. Hentikan worker di tengah pemrosesan job

**Jawab:**  
- **Yang diamati:** Job **tidak hilang**. Selama `reserved_at` melewati batas `retry_after` di `config/queue.php`, Laravel mengembalikan status job ke antrean agar bisa diproses ulang ketika worker kembali dinyalakan.

#### 6. Masukkan nilai mahasiswa ke payload notifikasi, lalu buka tabel `notifications` sebagai admin

**Jawab:**  
- **Yang diamati:** Terjadi kebocoran data permanen karena isi kolom `data` pada tabel `notifications` disimpan sebagai teks JSON biasa yang bisa dibaca langsung di database maupun log audit. Oleh sebab itu, `GradeReleasedNotification` hanya menyimpan `submission_id` dan `title` tugas, bukan angka nilai atau feedback.

#### 7. Panggil endpoint "tandai dibaca" dengan ID notifikasi orang lain

**Jawab:**  
- **Yang diamati:** Permintaan ditolak dengan status **`404 Not Found`**. Pada `App\Http\Controllers\NotificationController::markAsRead()`, pencarian notifikasi dibatasi ketat lewat relasi pengguna yang sedang login (`$request->user()->notifications()->findOrFail($id)`), sehingga celah IDOR tertutup rapat.

#### 8. Jika memakai Reverb: ganti `PrivateChannel` menjadi `Channel`, langganan channel orang lain

**Jawab:**  
- **Catatan implementasi A07:** Kelompok A07 menggunakan mekanisme polling database setiap 30 detik (`/notifications/unread-count`) yang dilindungi middleware `auth`, bukan WebSocket Reverb. Jika menggunakan WebSocket dengan `Channel` publik tanpa otorisasi `PrivateChannel`, siapa pun dapat berlangganan channel user lain dan menyadap notifikasi secara real-time.

#### Pelajaran Paling Kritis dari Eksperimen Break:

Poin **Nomor 1 dan 7** menegaskan dua hal utama:
1. Kegagalan yang **tidak menghasilkan pesan error** (worker antrean mati) wajib diwaspadai dengan pemantauan tabel `jobs`, `failed_jobs`, dan proses worker otomatis di server produksi.
2. Keamanan notifikasi harus dijaga di sisi query kepemilikan (`$request->user()->notifications()`) dan payload seminimal mungkin tanpa menyertakan angka nilai sensitif.
