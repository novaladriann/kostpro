# KOSTPRO

Aplikasi manajemen kost berbasis Laravel 12 untuk pengelolaan kamar, penghuni, penghunian, tagihan, pembayaran, komplain kerusakan, dan portal penghuni.

## Requirements

- PHP 8.2+
- Composer
- Node.js 20+ & npm (untuk build bundle Alpine.js via Vite)
- TiDB Cloud Starter / MySQL (atau SQLite untuk pengembangan lokal)

## Instalasi

```bash
git clone <url-repository>
cd kostpro
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di file `.env`, lalu jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

## Akun Demo (Hasil Seeder)

Masuk melalui satu portal terpadu di `/login` — sistem otomatis mengarahkan ke Dashboard Pemilik atau Portal Penghuni sesuai role akun:

| Role | Email | Kata Sandi | Keterangan |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@gmail.com` | `password123` | Akses penuh Dashboard, Denah, Pembayaran, Komplain, Penyewa, dan Pengaturan Sewa |
| **Penghuni** | `penghuni@kostpro.test` | `penghuni123` | Terhubung ke **Teh Erin** (Kamar 02 aktif, lengkap dengan contoh DP & laporan komplain) |
| **Penghuni 2** | `azizah@kostpro.test` | `penghuni123` | Terhubung ke **Teh Azizah** (Kamar 04 aktif, untuk pengujian isolasi data anti-IDOR) |

Untuk menautkan akun penghuni pada database yang sudah ter-seed sebelumnya tanpa `migrate:fresh`:

```bash
php artisan db:seed --class=AkunPenghuniSeeder
```

## Konfigurasi Database

### TiDB Cloud Starter (MySQL-compatible + TLS)

Salin kredensial cluster TiDB Cloud Starter ke `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=gateway01.<region>.prod.aws.tidbcloud.com
DB_PORT=4000
DB_DATABASE=kostpro
DB_USERNAME=<prefix>.root
DB_PASSWORD=<password>
MYSQL_ATTR_SSL_CA=storage/certs/isrgrootx1.pem
```

Sertifikat CA `storage/certs/isrgrootx1.pem` sudah tersedia di repositori. Untuk MySQL lokal tanpa TLS, kosongkan atau hapus baris `MYSQL_ATTR_SSL_CA`.

### Pengujian

`php artisan test` secara otomatis menggunakan **SQLite in-memory** sesuai konfigurasi di `phpunit.xml`, sehingga tidak mengubah data pada database MySQL/TiDB.

## Menjalankan Aplikasi & Pengujian

```bash
php artisan serve
php artisan test
```
