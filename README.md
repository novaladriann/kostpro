# KOSTPRO

Aplikasi manajemen kost berbasis Laravel 12 untuk pengelolaan kamar, penghuni, penghunian, tagihan, dan pembayaran.

## Requirements

- PHP 8.2+
- Composer
- Node.js & npm (opsional, untuk build asset Vite/Tailwind)
- MySQL / TiDB atau SQLite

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

## Menjalankan Aplikasi & Pengujian

```bash
php artisan serve
php artisan test
```
