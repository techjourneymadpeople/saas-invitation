# Panduan Instalasi — SaaS Undangan Digital

Dokumen ini memandu pembeli memasang aplikasi di **hosting PHP biasa (cPanel/DirectAdmin)** maupun **VPS (Ubuntu + Nginx + PHP-FPM + Supervisor)**.

---

## 1. Persyaratan Sistem

- **PHP**: `^8.3` (wajib ekstensi: `bcmath`, `ctype`, `dom`, `fileinfo`, `gd` dengan dukungan WebP, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`).
- **Database**: MySQL 8.0+ atau MariaDB 10.6+.
- **Web Server**: Apache (`mod_rewrite`) atau Nginx.
- **Tooling Build** *(dapat dijalankan di lokal sebelum unggah ke shared hosting)*: Composer 2.x dan Node.js 20+ (`npm run build`).

---

## 2. Persiapan Konfigurasi (`.env`)

Salin `.env.example` menjadi `.env`, lalu sesuaikan nilai utama berikut:

```env
APP_NAME="Nama Brand Anda"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

# Opsional: Cloudflare R2 untuk penyimpanan media & WebP
CLOUDFLARE_R2_ACCESS_KEY_ID=
CLOUDFLARE_R2_SECRET_ACCESS_KEY=
CLOUDFLARE_R2_BUCKET=
CLOUDFLARE_R2_URL=
CLOUDFLARE_R2_ENDPOINT=

# Gateway Pembayaran Midtrans
MIDTRANS_MERCHANT_ID=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SERVER_KEY=
MIDTRANS_IS_PRODUCTION=true
```

> [!IMPORTANT]
> Pastikan `APP_DEBUG=false` dan `APP_KEY` terisi (dihasilkan melalui `php artisan key:generate`).

---

## 3. Skenario A — Hosting PHP Biasa (cPanel / Shared Hosting)

1. **Siapkan Paket di Lokal** *(jika hosting tidak menyediakan SSH/Node.js)*:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```
2. **Unggah Berkas**:
   - Unggah seluruh proyek ke folder di luar `public_html` (misalnya `/home/user/saas-invitation`).
   - Arahkan **Document Root** domain ke folder `/home/user/saas-invitation/public` (atau salin isi `public/` ke `public_html/` dan sesuaikan path `vendor/autoload.php` serta `bootstrap/app.php` di `index.php`).
3. **Migrasi & Seeder Awal**:
   - Jalankan via Terminal cPanel (atau SSH):
     ```bash
     php artisan key:generate --force
     php artisan storage:link
     php artisan migrate --force
     php artisan db:seed --force
     php artisan optimize
     ```
4. **Cron Job untuk Scheduler & Antrean** *(di menu Cron Jobs cPanel)*:
   - Scheduler harian (retensi & pembersihan):
     ```bash
     * * * * * cd /home/user/saas-invitation && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
     ```
   - Worker antrean (import CSV/XLSX & notifikasi):
     ```bash
     * * * * * cd /home/user/saas-invitation && /usr/local/bin/php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
     ```

---

## 4. Skenario B — VPS (Ubuntu 22.04/24.04 + Nginx + PHP-FPM 8.3 + Supervisor)

1. **Clone & Build Aplikasi**:
   ```bash
   cd /var/www
   git clone <repo-anda> saas-invitation
   cd saas-invitation
   cp .env.example .env
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --force
   php artisan db:seed --force
   php artisan optimize
   chown -R www-data:www-data storage bootstrap/cache
   ```

2. **Konfigurasi Nginx** (`/etc/nginx/sites-available/saas-invitation.conf`):
   ```nginx
   server {
       listen 80;
       server_name domain-anda.com;
       root /var/www/saas-invitation/public;

       index index.php;
       charset utf-8;
       client_max_body_size 25M;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           include fastcgi_params;
       }

       location ~ /\.(?!well-known).* {
           deny all;
       }
   }
   ```
   Aktifkan SSL HTTPS menggunakan Certbot (`certbot --nginx -d domain-anda.com`).

3. **Supervisor untuk Queue Worker** (`/etc/supervisor/conf.d/saas-worker.conf`):
   ```ini
   [program:saas-worker]
   process_name=%(program_name)s_%(process_num)02d
   command=php /var/www/saas-invitation/artisan queue:work --sleep=3 --tries=3 --max-time=3600
   autostart=true
   autorestart=true
   user=www-data
   numprocs=2
   redirect_stderr=true
   stdout_logfile=/var/www/saas-invitation/storage/logs/worker.log
   ```
   Lalu jalankan: `supervisorctl reread && supervisorctl update && supervisorctl start saas-worker:*`.

4. **Crontab Scheduler**:
   ```bash
   * * * * * www-data cd /var/www/saas-invitation && php artisan schedule:run >> /dev/null 2>&1
   ```

---

## 5. Verifikasi Pasca-Instalasi

1. Buka `https://domain-anda.com/up` — pastikan status HTTP `200`.
2. Login ke `/admin` dengan akun seeder default (`admin@example.com` / `password`) dan **segera ubah kata sandi serta aktifkan 2FA**.
3. Di dashboard Midtrans, set **Payment Notification URL** ke `https://domain-anda.com/api/public/webhooks/midtrans`.
4. (Opsional) Jalankan `php artisan db:seed --class=TemplateSampleSeeder` jika ingin menyediakan 3 template contoh bawaan.
