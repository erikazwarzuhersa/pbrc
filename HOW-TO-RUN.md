# Menjalankan PBRC di Mac lokal

Aplikasi utama PBRC sekarang berada di `apps/laravel` dan menggunakan Laravel 13 + MySQL. Folder `apps/web` adalah website lama yang dipertahankan sebagai referensi tampilan.

## Prasyarat

- PHP 8.4.1 atau lebih baru, dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `xml`, dan `gd`
- Composer
- MySQL 8+
- Node.js dan npm hanya jika mengubah aset Vite

## Jalankan aplikasi

Di Terminal, dari folder proyek ini:

```sh
cd apps/laravel
composer install
cp .env.example .env
php artisan key:generate
```

Atur kredensial MySQL dan Midtrans di `.env`. Database workspace bernama `pbrc_local` pada port 3306. Salinan XAMPP memakai database `pbrc_run` pada port 3307. Jangan salin `.env` antar salinan karena setiap file menunjuk database yang berbeda. Untuk uji lokal, set `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, dan `SESSION_SECURE_COOKIE=false`. Jangan gunakan setelan debug atau cookie HTTP ini di server produksi.

Pastikan perintah `php -v` menunjukkan PHP minimal 8.4.1. Di komputer ini `php` default dari Herd adalah PHP 8.5.13 dan menjalankan server `127.0.0.1:8000`; PHP internal XAMPP masih 8.3.37. XAMPP saat ini menyediakan layanan MariaDB untuk database `pbrc_run`, jadi jangan mengganti instalasi XAMPP tanpa memindahkan serta memverifikasi database terlebih dahulu.

Lalu siapkan struktur dan data contoh:

```sh
php artisan migrate --seed
```

Seed ini hanya mengisi event contoh bila `APP_ENV=local`. Event contoh tidak membuka penjualan. Jika Anda hanya ingin memperbarui schema, gunakan `php artisan migrate`.

Buka tiga Terminal dari `apps/laravel` dan jalankan:

```sh
php artisan serve --host=127.0.0.1 --port=8000
```

```sh
php artisan queue:work --tries=5 --backoff=60
```

```sh
php artisan schedule:work
```

Website ada di <http://127.0.0.1:8000>. Panel Admin ada di <http://127.0.0.1:8000/admin>. Petugas race pack masuk melalui <http://127.0.0.1:8000/rpc/scan>.

## Membuat akses internal

Belum ada akun Admin atau petugas contoh. Buat akun Admin pertama dari terminal:

```sh
php artisan pbrc:user:create --role=admin
```

Perintah meminta nama, email, dan kata sandi sementara secara tersembunyi. Simpan kata sandi itu dengan aman. Setelah login pertama, Admin wajib menautkan aplikasi authenticator TOTP dan menyimpan recovery codes. Admin dapat membuat petugas RPC dari panel admin atau menggunakan:

```sh
php artisan pbrc:user:create --role=rpc_staff
```

Registrasi publik menghasilkan akun peserta saja.

## Integrasi pembayaran dan email

Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_SIGNATURE_KEY` di `.env` untuk checkout sandbox dan validasi notifikasi. Pertahankan `MIDTRANS_PRODUCTION=false` selama pengembangan. Ambil ketiganya dari Access Keys di dashboard Midtrans; jangan masukkan nilai produksi ke lingkungan lokal. Atur kredensial SMTP untuk mengirim email verifikasi, pemulihan kata sandi, dan tiket. Nilai `MAIL_MAILER=log` menyimpan email lokal di `storage/logs/laravel.log`, bukan mengirimkannya keluar.

Untuk foto event yang diunggah, jalankan `php artisan storage:link` sekali setelah instalasi. Setelah menambahkan fitur baru, backup database lalu jalankan `php artisan migrate`.

## Database

Database MySQL berada pada service MySQL yang sudah terpasang di komputer. Lihat tabel di database `pbrc_local` memakai MySQL Workbench/DBeaver atau CLI `mysql`. Jangan bagikan `.env`; berkas itu berisi APP_KEY dan kredensial layanan. Backup sebelum mereset schema.
