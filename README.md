# Sistem Informasi Manajemen Beasiswa

Aplikasi pengelolaan beasiswa dengan PHP native dan MySQL. Aplikasi yang aktif berada di folder `native`; tidak perlu menjalankan Laravel, Composer, Artisan, Node.js, atau proses build.

## Fitur

- Login, logout, dan pendaftaran akun mahasiswa.
- Profil mahasiswa dan dashboard untuk mahasiswa/admin.
- Pengelolaan program dan periode beasiswa.
- Pengajuan beasiswa dengan unggah dokumen PDF/JPG/PNG.
- Pemeriksaan dokumen dan penilaian seleksi.
- Penetapan penerima, pembatasan kuota, dan pencatatan penyaluran dana.
- Pencarian mahasiswa dan riwayat pengajuan.

## Menjalankan dengan XAMPP

1. Jalankan **Apache** dan **MySQL** dari XAMPP.
2. Buat database dengan mengimpor [`database/database.sql`](./database/database.sql) melalui phpMyAdmin. File ini membuat `db_beasiswa`, tabel aplikasi, serta prosedur, function, dan trigger.
   - Jika tabel database sudah ada dan berisi data, jangan impor ulang. Buat cadangan lebih dulu.
3. Pastikan pengaturan database di [`native/config.php`](./native/config.php) sesuai. XAMPP di komputer ini memakai host `127.0.0.1`, port `3307`, database `db_beasiswa`, username `root`, dan password kosong. Jika port MySQL berbeda di komputer lain, sesuaikan nilai `port`.
4. Buka <http://localhost/beasiswa/>. Halaman utama mengarahkan ke aplikasi native. URL langsungnya <http://localhost/beasiswa/native/>.
5. Dokumen pengajuan tersimpan di `native/uploads`.

Jika MySQL memakai password, ubah nilai `password` di `native/config.php`. Koneksi memakai PDO dan prepared statement.

## Membuat akun admin

1. Daftarkan akun melalui halaman **Daftar akun**.
2. Di phpMyAdmin, pilih database `db_beasiswa`, buka tab SQL, lalu ubah peran akun tersebut:

   ```sql
   UPDATE pengguna
   SET role = 'admin'
   WHERE username = 'username-yang-didaftarkan';
   ```

3. Keluar, lalu masuk kembali menggunakan akun tersebut.

Jangan memakai password contoh untuk aplikasi yang dipasang di server publik.

## Bagian kode yang mudah dijelaskan

- [`index.php`](./index.php) — mengarahkan pengunjung ke aplikasi native.
- [`native/index.php`](./native/index.php) — membaca halaman yang diminta, memeriksa akses, mengambil data, dan menampilkan halaman.
- [`native/actions.php`](./native/actions.php) — memproses formulir POST seperti login, registrasi, pengajuan, dan aksi admin.
- [`native/functions.php`](./native/functions.php) — koneksi PDO, escaping HTML, sesi, CSRF, redirect, dan helper umum.
- [`native/config.php`](./native/config.php) — pengaturan koneksi database.
- [`native/views/layout.php`](./native/views/layout.php) — layout bersama dan navigasi.
- [`native/views/pages/`](./native/views/pages/) — tampilan tiap halaman, ditulis sebagai PHP biasa.
- [`database/database.sql`](./database/database.sql) — struktur dan aturan database.
- [`public/css/portal.css`](./public/css/portal.css) dan [`public/js/portal.js`](./public/js/portal.js) — tampilan dan menu responsif.

Form dikirim dengan metode POST, token CSRF diperiksa sebelum diproses, query database menggunakan PDO prepared statement, dan output teks HTML di-escape.

## Catatan migrasi

Kode Laravel, tes Laravel, dependensi Composer, dan aset build yang tidak dipakai sudah dibersihkan. File `.env`, cadangan database, dan dokumen lama sengaja dipertahankan agar konfigurasi atau data lokal tidak hilang. Aplikasi native memakai `native/config.php`, bukan `.env`.

PHP yang digunakan adalah PHP 8.2 atau lebih baru dengan ekstensi PDO MySQL dan Fileinfo aktif.
