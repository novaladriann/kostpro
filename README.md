# KOSTPRO

Aplikasi manajemen kost berbasis Laravel 12 untuk pengelolaan kamar, penghuni, penghunian, tagihan, dan pembayaran.

## Requirements

- PHP 8.2+
- Composer
- Node.js & npm (opsional, untuk build asset Vite/Tailwind)
- TiDB Cloud Starter / MySQL (atau SQLite untuk pengembangan lokal)

## Instalasi

```bash
git clone <url-repository>
cd kostpro
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di file `.env`, lalu jalankan migrasi:

```bash
php artisan migrate --seed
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
