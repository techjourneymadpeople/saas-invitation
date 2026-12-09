# Tech Journey Mad People — Admin Panel Laravel Boilerplate

Modern, Secure, and Production-Ready Admin Panel Boilerplate dibangun di atas **Laravel 12**, **Tailwind CSS v4**, dan **Laravel Fortify**. Dirancang khusus untuk mempercepat pengembangan aplikasi web berskala enterprise dengan standar keamanan tinggi, arsitektur modular, dan performa optimal.

---

## 🚀 Fitur Utama

### 1. Autentikasi & Keamanan Enterprise
- **Laravel Fortify:** Autentikasi lengkap mencakup login, registrasi, pemulihan kata sandi, dan autentikasi dua faktor (**Two-Factor Authentication / 2FA** berbasis TOTP/Google Authenticator).
- **Proteksi Brute Force:** Pembatasan percobaan login dinamis yang dapat dikonfigurasi melalui panel pengaturan.
- **Role-Based Access Control (RBAC):** Manajemen peran (*Role*), hak akses (*Permission*), dan **Matriks Peran** dinamis berbasis `spatie/laravel-permission` dengan perlindungan khusus pada peran Super Administrator.
- **Defense in Depth:** Otorisasi ganda di level middleware rute dan otorisasi level fungsi pada Controller & FormRequest.
- **Keamanan Input & Sanitasi:**
  - **Anti-XSS:** Sanitasi SVG otomatis (menghapus skrip, event handler, dan XXE injection) serta filter regex pada input ikon dan kode sematan Google Maps.
  - **Anti-CSV Formula Injection:** Setiap ekspor spreadsheet otomatis di-escape untuk mencegah eksekusi formula arbitrer (`=`, `+`, `-`, `@`).
  - **Open Redirect Guard:** Validasi redirect URL pada pusat notifikasi untuk memastikan keamanan origin aplikasi.
  - **Maintenance Mode Terproteksi:** Bypass mode pemeliharaan via secret token cookie resmi Laravel.

### 2. Manajemen Konten & Artikel (CMS)
- **Editor Artikel:** Antarmuka penulisan blog/artikel dengan status publikasi (*Draft*, *Published*, *Archived*).
- **SEO & Meta Fields:** Dukungan kustom meta title, meta description, focus keyword, canonical URL, OG image, dan tag noindex.
- **Kategori Artikel:** Pengelompokan artikel multi-kategori dengan label warna kustom dan status aktif/nonaktif.

### 3. Media Library Terintegrasi
- **Konversi WebP Otomatis:** Setiap gambar JPG/PNG otomatis dikonversi ke format WebP untuk kompresi maksimal dan kecepatan muat situs.
- **Dukungan Multi-Storage:** Kompatibel dengan penyimpanan lokal (`public`) dan cloud object storage (**Cloudflare R2** / AWS S3).
- **Komponen Blade Modal Picker (`<x-media-picker>`):** Komponen pemilih media yang dapat dipasang langsung pada setiap formulir CRUD.
- **Sanitasi File SVG:** Pembersihan tag `<script>` dan deklarasi XML entity berbahaya sebelum berkas tersimpan ke disk.

### 4. Backup & Sinkronisasi Cloud
- **Pencadangan Database & Media:** Pembuatan arsip ZIP database MySQL dan berkas aset melalui `spatie/laravel-backup`.
- **Integrasi Google Drive:** Unggah otomatis berkas backup ZIP ke Google Drive melalui Google OAuth 2.0 dengan arsitektur *memory-safe streaming* (mencegah Out-Of-Memory pada file besar).
- **Pusat Unduhan & Hapus:** Antarmuka pengunduhan langsung dan penghapusan arsip backup lama dari server.

### 5. Google Analytics 4 (GA4) Reporting
- **Integrasi GA4 Data API v1beta:** Penarikan data pengunjung, sesi, tampilan halaman (*pageviews*), rasio pantulan (*bounce rate*), serta statistik perangkat dan halaman terpopuler.
- **OAuth JWT Assertion URL-Safe:** Autentikasi Google Service Account berbasis RFC 7519 Base64URL encoding.
- **Caching Cerdas:** Hasil kueri analitik disimpan pada cache aplikasi selama 1 jam dengan tombol *force refresh* instan.

### 6. Pusat Notifikasi & Audit Activity Log
- **Pusat Notifikasi:** Sistem notifikasi real-time berbasis *Database Channel* dengan tanda belum dibaca, baca semua, dan penghapusan notifikasi lama.
- **Audit Activity Log:** Pencatatan otomatis setiap aktivitas penting pengguna (login, logout, CRUD data, pembersihan riwayat) menggunakan `spatie/laravel-activitylog`.

### 7. Pengaturan Dinamis (Spatie Settings)
- **Identitas Bisnis:** Nama aplikasi, logo, favicon, informasi kontak, nomor rekening bank, media sosial, dan sematan peta.
- **Lokalisasi & Regional:** Pemilihan zona waktu, format tanggal dinamis, format jam (12/24 jam), mata uang, dan hari pertama dalam seminggu.
- **Sistem & Pemeliharaan:** Pengaturan mode *maintenance*, batasan percobaan login, masa aktif sesi (*session lifetime*), dan pemaksaan HTTPS.

---

## 🛠️ Arsitektur & Teknologi

| Komponen | Teknologi / Library |
|---|---|
| **Framework Backend** | [Laravel 12](https://laravel.com) (PHP >= 8.2) |
| **Styling & UI** | [Tailwind CSS v4](https://tailwindcss.com) + Blade Components |
| **Autentikasi & 2FA** | [Laravel Fortify](https://laravel.com/docs/fortify) |
| **Otorisasi & RBAC** | [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission) |
| **Audit Logging** | [Spatie Laravel Activitylog](https://spatie.be/docs/laravel-activitylog) |
| **Konfigurasi Dinamis** | [Spatie Laravel Settings](https://spatie.be/docs/laravel-settings) |
| **Backup Sistem** | [Spatie Laravel Backup](https://spatie.be/docs/laravel-backup) |
| **Ekspor Data & PDF** | [Maatwebsite Excel](https://laravel-excel.com) & [Barryvdh DomPDF](https://github.com/barryvdh/laravel-dompdf) |
| **Cloud Storage** | Cloudflare R2 (S3-compatible) & Google Drive API |
| **Pengujian Otomatis** | PHPUnit 11 + Laravel Feature Testing Suite |

---

## 📁 Struktur Direktori Utama

```text
AdminPanelLaravel/
├── app/
│   ├── Actions/Fortify/          # Registrasi pengguna, update profil, reset password, & 2FA
│   ├── Http/
│   │   ├── Controllers/Admin/    # Controller CRUD panel admin
│   │   └── Requests/Admin/       # 12 FormRequest class untuk validasi input & otorisasi
│   ├── Listeners/                # Listener pencatatan audit aktivitas login/logout
│   ├── Models/                   # Model Eloquent (User, Article, Category, Lead, MediaFile, Menu)
│   ├── Notifications/            # Notifikasi Database (NewLeadNotification, SystemNotification)
│   ├── Services/                 # Business services:
│   │   ├── GoogleAnalyticsService.php   # Service integrasi analitik GA4
│   │   ├── GoogleDriveBackupService.php # Service sinkronisasi backup ke Google Drive
│   │   └── MediaService.php             # Service pengolahan media, WebP, & sanitasi SVG
│   ├── Settings/                 # Class typed settings (Business, Localization, System)
│   ├── Support/                  # FormatHelper untuk format mata uang, tanggal, & jam
│   └── helpers.php               # Helper global (format_date, system_setting, dll.)
├── bootstrap/app.php             # Konfigurasi middleware & exception handler (Laravel 12)
├── config/                       # Konfigurasi sistem (fortify, settings, services, dll.)
├── database/
│   ├── migrations/               # Berkas migrasi database
│   └── seeders/                  # Seeder default data pengguna & matriks hak akses
├── resources/
│   └── views/
│       ├── admin/                # Halaman panel administrator
│       └── components/           # Komponen Blade reusable (x-card, x-button, x-form, x-media-picker)
├── routes/
│   ├── web.php                   # Rute web dan panel admin terproteksi
│   └── console.php               # Rute perintah artisan
└── tests/
    └── Feature/                  # Pengujian fungsional otomatis (Security & Access Control)
```

---

## ⚙️ Panduan Instalasi & Menjalankan Proyek

### Prasyarat Lingkungan
- **PHP:** Versi 8.2 atau lebih tinggi (Ekstensi aktif: `pdo_mysql`, `gd`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `zip`, `curl`).
- **Composer:** Versi 2.x
- **Node.js:** Versi 20.x atau lebih tinggi & NPM
- **Database:** MySQL 8.x atau MariaDB 10.x

### Langkah Instalasi

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone <URL_REPOSITORY> AdminPanelLaravel
   cd AdminPanelLaravel
   ```

2. **Salin berkas konfigurasi lingkungan:**
   ```bash
   cp .env.example .env
   ```

3. **Pasang dependensi PHP dan Node.js:**
   ```bash
   composer install
   npm install
   ```

4. **Generate application key baru:**
   ```bash
   php artisan key:generate
   ```

5. **Sesuaikan konfigurasi database pada `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_admin_panel
   DB_USERNAME=root
   DB_PASSWORD=
   ```

6. **Jalankan migrasi database dan seeder awal:**
   ```bash
   php artisan migrate --seed
   ```
   *Seeder ini akan otomatis membuat peran awal (`super-admin`, `admin`, `editor`, `user`), seluruh permission sistem, dan akun Super Administrator default.*

7. **Buat tautan penyimpanan publik (*storage link*):**
   ```bash
   php artisan storage:link
   ```

8. **Kompilasi aset antarmuka:**
   ```bash
   npm run build
   # Atau untuk mode pengembangan aktif:
   npm run dev
   ```

9. **Jalankan server aplikasi lokal:**
   ```bash
   php artisan serve
   ```
   Buka peramban di `http://127.0.0.1:8000/login` untuk mengakses panel admin.

---

## 🔐 Akun Default Super Administrator

Setelah proses seeding dijalankan, Anda dapat login menggunakan kredensial bawaan berikut:

- **URL Login:** `http://127.0.0.1:8000/login`
- **Email:** `superadmin@admin.com`
- **Password:** `password`

> [!IMPORTANT]
> Segera ubah alamat email dan kata sandi default ini setelah proses instalasi selesai, serta aktifkan fitur **Two-Factor Authentication (2FA)** melalui halaman profil admin demi keamanan data.

---

## ☁️ Konfigurasi Layanan Eksternal (Opsional)

### 1. Cloudflare R2 (Penyimpanan Media Cloud)
Tambahkan variabel berikut pada berkas `.env`:
```env
FILESYSTEM_DISK=r2
CLOUDFLARE_R2_ACCOUNT_ID=your_account_id
CLOUDFLARE_R2_ACCESS_KEY_ID=your_access_key
CLOUDFLARE_R2_SECRET_ACCESS_KEY=your_secret_key
CLOUDFLARE_R2_BUCKET=your_bucket_name
CLOUDFLARE_R2_URL=https://your-custom-domain.com
```

### 2. Google Drive Cloud Backup
```env
GOOGLE_DRIVE_CLIENT_ID=your_oauth_client_id
GOOGLE_DRIVE_CLIENT_SECRET=your_oauth_client_secret
GOOGLE_DRIVE_REFRESH_TOKEN=your_refresh_token
GOOGLE_DRIVE_FOLDER_ID=your_target_folder_id
```

### 3. Google Analytics 4 (GA4)
```env
GOOGLE_ANALYTICS_PROPERTY_ID=123456789
GOOGLE_ANALYTICS_CREDENTIALS_PATH=storage/app/analytics/service-account.json
# Atau menggunakan JSON string mentah:
# GOOGLE_ANALYTICS_CREDENTIALS_JSON='{"type":"service_account",...}'
```

---

## 🧪 Pengujian Otomatis (Automated Testing)

Proyek ini dilengkapi dengan rangkaian Feature Tests untuk menjamin keandalan kontrol akses dan integritas sistem keamanan:

```bash
# Menjalankan seluruh pengujian unit & fitur
php artisan test

# Menjalankan pengujian keamanan secara spesifik
php artisan test --filter=SecurityHardeningTest

# Menjalankan pengujian kontrol hak akses
php artisan test --filter=AdminAccessControlTest
```

---

## 📋 Optimasi untuk Server Produksi

Saat menerapkan aplikasi di lingkungan server produksi, jalankan perintah optimasi cache berikut:

```bash
# Optimasi konfigurasi, rute, dan Blade view
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jalankan antrean worker untuk proses background
php artisan queue:work --daemon
```

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi terbuka [MIT](LICENSE).
Dikembangkan dengan standar kualitas terbaik oleh tim **Tech Journey Mad People**.
