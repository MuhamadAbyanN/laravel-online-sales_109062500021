# Laravel Online Sales
Aplikasi praktikum penjualan online (Admin dan Pelanggan) berbasis Laravel 13.

## Production Deployment (Milestone M11)
- **Production URL:** https://laravel-online-sales-109062500021-7.vercel.app
- **Platform Hosting & Database:** Vercel (Docker Container + Caddy) & Railway (MySQL)

## Kebutuhan
- PHP 8.3 atau lebih baru, Composer, MySQL/MariaDB, Git

## Instalasi
```bash
git clone [https://github.com/MuhamadAbyanN/laravel-online-sales_109062500021.git](https://github.com/MuhamadAbyanN/laravel-online-sales_109062500021.git) laravel-online-sales
cd laravel-online-sales
composer install
copy .env.example .env (di Linux/macOS: cp .env.example .env)
php artisan key:generate
# (buat database laravel_online_sales lalu atur DB_* pada .env)
php artisan migrate --seed
php artisan storage:link
php artisan serve