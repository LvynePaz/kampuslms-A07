# Laporan Deployment Server Produksi (Final — Minggu 15)

**Proyek:** KampusLMS — Kelompok A07  
**Mata Kuliah:** SI2514024 - Pemrograman Web (Semester 5)  
**URL Railway yang dicatat:** [KampusLMS](https://kampuslms-kelompok-a07-production.up.railway.app)

Keterjangkauan URL dan status deployment saat ini belum diverifikasi dalam pembaruan dokumentasi ini.

---

## 1. Anggota Kelompok & Pembagian Tugas

| Nama | NIM | Peran | Tugas Utama |
|---|---|---|---|
| **Patra Ananda** | 10241061 | Lead Deployment & Docker | Membuat file `Dockerfile`, skrip `deploy.sh`, dan menangani proses deployment ke Railway. |
| **Nabil Hafidz Mubarok** | 10241055 | Database & Antrean Worker | Menyiapkan MySQL Railway, mengatur koneksi database internal, dan memeriksa antrean notifikasi. |
| **Nur Diah Indah Claryza** | 10241059 | Server & Keamanan | Mengatur Document Root `/public`, mengamankan file rahasia seperti `.env`, dan melakukan pengujian keamanan. |
| **Nova Kartika Candra** | 10241057 | QA & Dokumentasi | Menguji fungsi aplikasi berdasarkan role, memeriksa tampilan mobile, menguji pengunduhan materi, dan melengkapi dokumentasi hasil pengujian. |

---

## 2. Arsitektur Deployment & Spesifikasi Lingkungan Produksi

Catatan deployment sebelumnya menyebut penggunaan arsitektur container cloud berbasis **Railway.app**, sesuai panduan asisten dosen ([PANDUAN_DEPLOY_RAILWAY.md](https://github.com/ZakiZaidan/kampuslms/blob/main/docs/PANDUAN_DEPLOY_RAILWAY.md)). Repository berisi konfigurasi Docker, tetapi tidak membuktikan bahwa service Railway masih aktif atau bahwa konfigurasi produksi saat ini sama dengan catatan tersebut.

Berikut konfigurasi image dan catatan lingkungan deployment. Informasi Railway di bawah ini merupakan catatan terdahulu atau konfigurasi yang pernah digunakan, bukan verifikasi lingkungan produksi saat ini:

- **Platform Hosting yang tercatat:** Railway Cloud Platform (PaaS); status service saat ini belum diverifikasi.
- **Base Image Container:** `php:8.4-apache` berbasis Debian.
- **Web Server:** Apache 2.4 dengan modul `mpm_prefork` dan `mod_rewrite` aktif.
- **Document Root:** `/var/www/html/public`, sehingga file aplikasi dan konfigurasi di luar folder `public` tidak menjadi bagian dari document root.
- **Bahasa & Runtime:** PHP 8.4 dengan ekstensi `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, dan `zip`.
- **Basis Data pada contoh konfigurasi:** MySQL dengan variable reference seperti `${{MySQL.MYSQLHOST}}`; database aktif dan koneksi produksi saat ini tidak dapat dipastikan dari repository.
- **Pengelola Paket:** Composer dan NPM/Vite.
- **Port Layanan:** Menggunakan port dinamis dari Railway melalui variabel `$PORT`, dengan nilai default `8080` pada Dockerfile.
- **HTTPS:** HTTPS tercantum pada URL deployment terdahulu; domain dan sertifikat aktif saat ini belum diverifikasi.
- **Timezone default repository:** `.env.example` dan fallback di `config/app.php` menggunakan `Asia/Makassar`. Environment produksi dapat meng-override nilai default tersebut.

Versi database aktif, spesifikasi CPU/RAM, konfigurasi persistent volume, status server, dan pengaturan dashboard Railway tidak dapat disimpulkan dari repository. Informasi tersebut perlu diperiksa pada layanan yang aktif.

---

## 3. Langkah Deployment Produksi di Railway.app

### Langkah 1: Penyiapan Berkas Dockerfile

Berkas `Dockerfile` diletakkan pada direktori utama (*root*) proyek. Konfigurasi ini digunakan untuk menyiapkan lingkungan PHP, Apache, dependency aplikasi, serta pengaturan port yang digunakan Railway.

Berikut konfigurasi Dockerfile yang digunakan:

```dockerfile
FROM php:8.4-apache

# 1. Install ekstensi sistem & library PHP yang dibutuhkan Laravel
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    curl \
    libzip-dev \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 2. Konfigurasi Apache
RUN a2enmod rewrite \
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# 3. Atur Document Root ke /var/www/html/public
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 4. Install Composer resmi
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. Salin seluruh kode proyek ke container
WORKDIR /var/www/html
COPY . .

# 6. Install dependensi Composer untuk mode produksi
RUN composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-reqs

# 7. Berikan hak akses ke folder storage dan cache
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80 8080

# 8. Script startup: pastikan hanya mpm_prefork aktif, atur PORT dinamis Railway, clear cache, jalankan migrasi & seed, lalu jalankan queue worker dan Apache
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* && export PORT=\"${PORT:-8080}\" && sed -i \"s/Listen .*/Listen $PORT/\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:.*>/<VirtualHost \\*:$PORT>/\" /etc/apache2/sites-available/000-default.conf && php artisan config:clear && php artisan route:clear && php artisan view:clear && (php artisan migrate --force || true) && (php artisan db:seed --force || true) && (sh -c 'while true; do php artisan queue:work --sleep=3 --tries=3 --memory=128; sleep 2; done' &) && exec apache2-foreground"]
```

Pada proses startup, aplikasi membersihkan cache konfigurasi, route, dan view, lalu mencoba menjalankan migrasi dan seeder (`|| true`), menyalakan background worker `queue:work` dalam loop restart otomatis (`--sleep=3 --tries=3 --memory=128`), dan menjalankan `apache2-foreground`. Karena migrasi/seeder memakai `|| true`, status eksekusinya tetap perlu dipantau melalui deployment logs Railway.

Dockerfile menjalankan `COPY . .` dan tidak menjalankan proses build NPM/Vite. Aset hasil build yang sudah tersedia di repository, termasuk `public/build/manifest.json`, ikut disalin ke image. Jika aset frontend berubah, aset perlu dibangun sebelum image dibuat agar hasil terbaru tersedia di image.

### Langkah 2: Pembuatan Project Baru di Railway

1. Masuk ke dashboard [Railway.app](https://railway.app) menggunakan akun GitHub.
2. Pilih **New Project** atau **Create a New Project**.
3. Siapkan project yang akan digunakan untuk menjalankan aplikasi KampusLMS.

### Langkah 3: Penambahan Database MySQL

1. Pilih layanan **Provision MySQL** pada project Railway.
2. Railway menyediakan layanan database yang dapat dihubungkan dengan aplikasi.
3. Database digunakan untuk menyimpan data aplikasi seperti pengguna, mata kuliah, tugas, materi, submission, dan nilai.
4. Tabel aplikasi dibuat melalui proses migrasi Laravel.

### Langkah 4: Menghubungkan Repository GitHub

1. Pilih opsi untuk menambahkan repository GitHub pada project Railway.
2. Pilih repository `kampuslms-kelompok-A07`.
3. Tentukan branch yang digunakan untuk deployment.
4. Aktifkan Auto Deploy jika proses deployment otomatis digunakan.

### Langkah 5: Konfigurasi Environment Variables di Railway

Pada service aplikasi KampusLMS, konfigurasi environment variables dilakukan melalui tab **Variables** pada dashboard Railway.

Default repository untuk timezone adalah `Asia/Makassar` pada `.env.example` dan fallback `config/app.php`. Nilai `Asia/Jakarta` pada contoh di bawah merupakan kemungkinan override environment produksi, bukan bukti bahwa nilai tersebut sedang dipakai pada Railway saat ini. Nilai aktual perlu diperiksa di dashboard Railway.

Contoh nama variabel yang digunakan:

```env
APP_NAME=KampusLMS
APP_ENV=production
APP_KEY=<diatur secara privat di Railway>
APP_DEBUG=false
APP_URL=https://kampuslms-kelompok-a07-production.up.railway.app
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=<diatur secara privat di Railway>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Nilai `APP_KEY` dan `DB_PASSWORD` merupakan informasi rahasia sehingga tidak dicantumkan dalam repository atau dokumentasi.

**Catatan Private Network:** Variable reference seperti `${{MySQL.MYSQLHOST}}` digunakan untuk menghubungkan aplikasi dengan layanan database Railway melalui konfigurasi internal antarlayanan.

### Langkah 6: Pembuatan Domain Publik (HTTPS)

1. Buka pengaturan service aplikasi pada dashboard Railway.
2. Masuk ke bagian **Settings** dan **Networking**.
3. Atur domain publik yang akan digunakan oleh aplikasi.
4. Pastikan port layanan sesuai dengan konfigurasi aplikasi pada Dockerfile.
5. Gunakan URL HTTPS untuk mengakses aplikasi.

URL Railway yang dicatat sebelumnya:

https://kampuslms-kelompok-a07-production.up.railway.app

Status akses URL tersebut saat ini belum diperiksa ulang.

### Langkah 7: Verifikasi Migrasi dan Data Demo

Dockerfile menjalankan dua perintah berikut saat container dimulai:

```bash
php artisan migrate --force
php artisan db:seed --force
```

Perintah migrasi digunakan untuk menerapkan perubahan struktur database berdasarkan file migrasi Laravel. Sementara itu, perintah seeder digunakan untuk menjalankan proses pengisian data awal aplikasi.

Kedua perintah menggunakan `|| true`, sehingga kegagalannya tidak selalu menghentikan proses startup container. Oleh karena itu, keberhasilan migrasi dan seeding perlu diperiksa melalui deployment logs Railway.

---

## 4. Skrip Otomasi Deployment (`deploy.sh`)

Repository juga menyediakan skrip otomatisasi [deploy.sh](../deploy.sh). Skrip ini merupakan bagian dari alat bantu deployment yang tersedia di repository dan bukan perintah startup yang dijalankan langsung oleh Dockerfile Railway.

Beberapa fungsi yang terdapat dalam skrip tersebut antara lain:

- **Fail-Fast (`set -e`):** Menghentikan proses apabila terjadi kesalahan pada salah satu perintah.
- **Maintenance Mode:** Menampilkan halaman pemeliharaan selama proses pembaruan aplikasi.
- **Pembersihan dan Pembaruan Cache:** Mengompilasi konfigurasi, route, dan view untuk membantu meningkatkan performa aplikasi.
- **Worker Restart:** Menjalankan `php artisan queue:restart` agar worker memuat kode terbaru.
- **Pemeriksaan Kesehatan Mandiri (Self-Healthcheck):** Memeriksa respons HTTP pada endpoint lokal sebelum aplikasi dibuka kembali.

---

## 5. Audit Keamanan Pasca-Deployment (Pengujian Anti-Bocor)

Pengujian keamanan dilakukan untuk memeriksa apakah file sensitif dan konfigurasi internal aplikasi dapat diakses secara langsung dari luar server.

Beberapa alamat yang digunakan untuk pengujian adalah:

```bash
# 1. Uji proteksi file .env
curl -I https://kampuslms-kelompok-a07-production.up.railway.app/.env

# 2. Uji proteksi log internal
curl -I https://kampuslms-kelompok-a07-production.up.railway.app/storage/logs/laravel.log

# 3. Uji proteksi file Composer
curl -I https://kampuslms-kelompok-a07-production.up.railway.app/composer.json

# 4. Uji pengalihan HTTP ke HTTPS
curl -I http://kampuslms-kelompok-a07-production.up.railway.app/
```

Dokumentasi sebelumnya mencatat hasil respons berupa `404 Not Found` untuk file sensitif dan `301 Moved Permanently` untuk pengalihan HTTP ke HTTPS.

Hasil tersebut merupakan catatan pengujian sebelumnya dan perlu diuji ulang pada URL produksi yang digunakan saat ini sebelum dinyatakan sebagai hasil verifikasi terbaru.

---

## 6. Rangkuman Troubleshooting & Solusi Kendala

Berdasarkan catatan pengerjaan deployment kelompok, terdapat beberapa kendala yang pernah ditemukan dan ditangani.

1. **Konflik Modul Apache (`More than one MPM loaded`)**
   - Gejala: Container mengalami kegagalan dengan pesan `AH00534: Configuration error: More than one MPM loaded`.
   - Solusi: Menghapus modul `mpm_event` dan `mpm_worker`, kemudian mengaktifkan `mpm_prefork` agar Apache hanya menggunakan satu MPM.

2. **Kesesuaian Versi PHP 8.4**
   - Gejala: Proses `composer install` mengalami kendala karena beberapa dependency membutuhkan versi PHP tertentu.
   - Solusi: Menggunakan image dasar `php:8.4-apache` dan opsi `--ignore-platform-reqs` pada Composer. Opsi tersebut melewati pemeriksaan persyaratan platform sehingga kompatibilitas dependency tetap perlu diperhatikan.

3. **Konflik Nilai Enum Status Mata Kuliah**
   - Gejala: Terjadi error `SQLSTATE[01000]: 1265 Data truncated for column 'status'` ketika seeder menggunakan status yang tidak sesuai dengan skema database.
   - Solusi: Menyesuaikan status mata kuliah menjadi `active` sesuai definisi skema tabel `courses`.

4. **Railway Application Failed to Respond**
   - Gejala: Railway menampilkan pesan `Application failed to respond`.
   - Solusi: Memeriksa konfigurasi port Apache dan memastikan aplikasi mendengarkan port yang sesuai dengan variabel `$PORT` dari Railway.

5. **Aset Frontend Vite Tidak Terbaca**
   - Gejala: Tampilan web tidak memiliki styling CSS yang seharusnya.
   - Penanganan: Dockerfile menyalin aset yang sudah tersedia di repository ke image, tetapi tidak menjalankan NPM/Vite. Skrip `deploy.sh` menjalankan `npm ci` dan `npm run build`. Untuk build melalui Dockerfile, pastikan aset `public/build/` sudah dibangun sebelum image dibuat.

6. **Catatan Sebelumnya: Unduh Submission Menghasilkan 404 pada Container Ephemeral**
   - Hasil yang pernah dicatat: Setelah container Railway di-redeploy atau di-restart, berkas submission pada disk `local` dilaporkan tidak tersedia sehingga unduhan menghasilkan `404`.
   - Konteks: Catatan tersebut dikaitkan dengan penyimpanan lokal (`storage/app/private`) pada container tanpa *persistent volume*. Test lokal seperti `SubmissionSecurityTest` memeriksa penyimpanan dan otorisasi aplikasi, bukan retensi berkas di Railway.
   - Tindak lanjut verifikasi: Kondisi storage dan keberadaan *persistent volume* di Railway saat ini belum dipastikan. Periksa kembali setelah deployment; volume pada `/var/www/html/storage/app/private` pernah direkomendasikan untuk retensi lintas redeploy.

Catatan kendala di atas berasal dari dokumentasi dan proses pengerjaan sebelumnya. Hasil deployment terbaru tetap perlu diperiksa melalui Railway logs dan pengujian langsung pada aplikasi produksi.

---

## 7. Verifikasi Akun Pengujian Demo

Akun demo yang disediakan melalui seeder digunakan untuk kebutuhan pengujian lokal/testing. Akun tersebut terdiri dari:

- **Admin:** `admin@kampuslms.test`
- **Dosen:** `dosen@kampuslms.test`
- **Mahasiswa:** `mahasiswa@kampuslms.test`

Password tidak dicantumkan dalam dokumentasi.

Berdasarkan konfigurasi Dockerfile saat ini, perintah seeder dicoba secara otomatis ketika container dimulai. Namun, keberadaan dan keberhasilan pembuatan akun demo di Railway tetap perlu dikonfirmasi melalui deployment logs dan pengujian login pada aplikasi produksi.

---

## 8. Pengujian Quality Assurance (QA)

Pengujian dilakukan untuk memastikan fitur aplikasi berjalan sesuai dengan hak akses masing-masing pengguna serta tampilan aplikasi dapat digunakan melalui perangkat mobile.

### 8.1 Pengujian Fungsional

Pengujian dilakukan secara lokal (localhost) menggunakan akun Admin, Dosen, dan Mahasiswa.

- **Admin:** Login berhasil, dashboard dapat dibuka, serta halaman pengelolaan mata kuliah dan pengguna dapat diakses.
- **Dosen:** Login berhasil, dashboard, daftar dan detail mata kuliah, halaman materi, tugas, submission, serta rekap nilai dapat dibuka.
- **Mahasiswa:** Login berhasil, dashboard, daftar dan detail mata kuliah, halaman materi, tugas, serta halaman nilai dapat dibuka.
- **Pengunduhan Materi:** Mahasiswa berhasil mengunduh materi dan membuka file yang diunduh.
- **Impor dan Ekspor Nilai:** Fitur impor dan ekspor nilai telah dicoba dan dilaporkan berhasil.

### 8.2 Pengujian Tampilan Mobile

Pengujian dilakukan dengan memeriksa tampilan aplikasi melalui browser pada perangkat mobile. Pada pemeriksaan awal ditemukan bahwa beberapa bagian tampilan belum menyesuaikan ukuran layar dengan baik.

Perbaikan kemudian dilakukan pada navbar agar menu lebih mudah digunakan melalui layar HP. Setelah perubahan dilakukan, tampilan mobile diperiksa kembali melalui localhost dan hasilnya terlihat lebih rapi.

Pengujian ulang melalui URL produksi masih diperlukan untuk memastikan perubahan sudah diterapkan dengan benar.

### 8.3 Catatan Pengujian Produksi

Catatan pengujian sebelumnya tentang unduhan submission yang menghasilkan `404` dan penyimpanan container ephemeral dijelaskan pada bagian 6. Catatan tersebut bukan hasil verifikasi kondisi Railway saat ini. Pengujian produksi setelah redeploy tetap diperlukan untuk memastikan berkas submission dan materi tersedia.

---

## 9. Ringkasan Pembaruan Final Minggu 15

1. **Timezone & Bahasa Aplikasi:** Default repository pada `.env.example` dan fallback `config/app.php` adalah `Asia/Makassar`, dengan locale `id`. Environment produksi Railway dapat memakai override; nilai yang aktif perlu diperiksa langsung di dashboard.
2. **Halaman Error Kustom Produksi:** Halaman `403`, `404`, `419`, dan `500` telah diseragamkan melalui `resources/views/errors/_page.blade.php` bebas query database.
3. **Antrean Worker:** `Dockerfile` menjalankan loop worker `php artisan queue:work --sleep=3 --tries=3 --memory=128`. Ini membuktikan worker dicoba dijalankan oleh startup Docker, bukan bahwa queue produksi selalu berhasil diproses. `NotificationEventIntegrationTest` memeriksa tidak terjadinya duplikasi pada skenario publikasi tugas dan pemberian nilai yang diuji; test tersebut tidak membuktikan penyebab historisnya.
4. **CI & Pengujian Otomatis:** Workflow `.github/workflows/ci.yml` menjalankan `php artisan test` pada event `push` dan `pull_request` yang ditargetkan ke branch `main` atau `develop`, bukan semua branch. Status keberhasilan run terbaru tidak dinyatakan di sini.
