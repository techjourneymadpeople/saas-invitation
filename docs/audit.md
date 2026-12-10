# Audit Repositori — Sistem Undangan Digital (SaaS)

Tanggal audit: 10 Desember 2026  
Acuan: [PRD.md](./PRD.md), [Roadmap.md](./Roadmap.md), dan [Rules.md](../.agents/rules/Rules.md)  
Status repositori: `Initial commit` (`5b4e42f`) — boilerplate Admin Panel Laravel Tech Journey Mad People, tanpa perubahan kode.

---

## 1. Versi PHP, Laravel, dan Paket Penting

### Runtime & Framework
- **PHP (CLI terpasang)**: `8.3.28`
- **Constraint PHP di `composer.json`**: `"php": "^8.2"`
- **Laravel Framework**: `12.69.2` (`"laravel/framework": "^12.0"`)
- **PHPUnit**: `11.5.56` (`"phpunit/phpunit": "^11.5.3"`)

### Paket Composer Utama (`require`)
| Paket | Constraint | Keterangan |
|---|---|---|
| `laravel/fortify` | `^1.39` | Autentikasi & 2FA |
| `laravel/sanctum` | `^4.3` | API token |
| `spatie/laravel-permission` | `^8.3` | RBAC (`teams` masih `false` di `config/permission.php`) |
| `spatie/laravel-activitylog` | `^4.12` | Audit log aktivitas |
| `spatie/laravel-backup` | `^10.3` | Backup ZIP + Google Drive |
| `spatie/laravel-settings` | `^3.9` | Pengaturan dinamis |
| `spatie/laravel-sluggable` | `^4.0` | Generator slug |
| `maatwebsite/excel` | `^4.0` | Ekspor/import Excel/CSV |
| `barryvdh/laravel-dompdf` | `^3.1` | Generate PDF |
| `league/flysystem-aws-s3-v3` | `3.0` | Storage S3 / Cloudflare R2 |
| `f9webltd/simple-qrcode` | `^5.0` | Generator QR Code |
| `diglactic/laravel-breadcrumbs` | `^10.1` | Breadcrumb panel |

### Paket Dev Composer (`require-dev`)
- `laravel/pint` (`^1.13`), `phpunit/phpunit` (`^11.5.3`), `mockery/mockery` (`^1.6`), `fakerphp/faker` (`^1.23`), `laravel/pail` (`^1.2.2`), `laravel/sail` (`^1.41`), `nunomaduro/collision` (`^8.6`).

### Paket Frontend (`package.json`)
- **CSS & Build**: `tailwindcss` (`^4.0.0`), `@tailwindcss/vite` (`^4.0.0`), `vite` (`^6.0.11`), `laravel-vite-plugin` (`^1.2.0`)
- **Interaksi & UI**: `alpinejs` (`^3.17.2`), `heroicons` (`^2.2.0`), `gridjs` (`^6.2.0`), `tom-select` (`^2.6.2`)
- **Rich Text Editor**: `@tiptap/core`, `@tiptap/pm`, `@tiptap/starter-kit` (`^3.31.3`)
- **HTTP Client**: `axios` (`^1.7.4`)
- **Catatan**: `grapesjs` belum terpasang.

---

## 2. Struktur Folder Utama

- `app/`
  - `Actions/Fortify/` (`CreateNewUser`, `PasswordValidationRules`, `ResetUserPassword`, `UpdateUserPassword`, `UpdateUserProfileInformation`)
  - `Http/Controllers/Admin/` (14 controller admin)
  - `Http/Requests/Admin/` (16 FormRequest admin)
  - `Listeners/` (`LogAuthenticationActivity`)
  - `Models/` (`Article`, `Category`, `Lead`, `MediaFile`, `Menu`, `User`)
  - `Notifications/` (`NewLeadNotification`, `SystemNotification`)
  - `Providers/` (`AppServiceProvider`, `FortifyServiceProvider`)
  - `Services/` (`GoogleAnalyticsService`, `GoogleDriveBackupService`, `MediaService`, `StorageLimitService`)
  - `Settings/` (`AdminBrandingSettings`, `LocalizationSettings`, `SystemSettings`, `WebSettings`)
  - `Support/` (`FormatHelper`)
  - `helpers.php`
  - *Belum ada*: `app/Enums/`, `app/Policies/`, `app/Jobs/`, `app/Http/Controllers/App/`, `app/Http/Controllers/Api/`.
- `routes/`: `web.php`, `breadcrumbs.php`, `console.php` (*belum ada* `routes/app.php` dan `routes/api.php`).
- `database/`: `migrations/` (18 file), `seeders/` (5 seeder), `factories/` (`UserFactory`).
- `resources/views/`: `admin/`, `auth/`, `components/`, `errors/`, `vendor/`, `welcome.blade.php`.
- `tests/`: `TestCase.php`, `Unit/` (1 file), `Feature/` (8 file).
- `docs/`: `PRD.md`, `Roadmap.md`.
- `.agents/rules/`: `Rules.md`.

---

## 3. Daftar Rute Admin (`routes/web.php`)

Seluruh rute admin berada di prefix `/admin` dengan middleware `auth` serta middleware `role_or_permission` per fitur:

| Modul | Path / Resource | Nama Rute |
|---|---|---|
| Redirect & Dashboard | `GET /admin`, `GET /admin/dashboard` | `admin.dashboard` |
| Notifikasi | `GET /admin/notifications`, `unread-count`, `POST mark-all-read`, `{id}/read`, `DELETE clear-read`, `{id}` | `admin.notifications.*` |
| Profil | `GET/PUT /admin/profile`, `PUT /admin/profile/password` | `admin.profile.*` |
| Leads | `GET /admin/leads`, `export`, `{lead}`, `PUT {lead}`, `DELETE {lead}` | `admin.leads.*` |
| Visitor (GA4) | `GET /admin/visitors`, `POST /admin/visitors/refresh` | `admin.visitors.*` |
| Pengguna | `Route::resource('users', UserController::class)` | `admin.users.*` |
| Peran (Roles) | `GET/POST /admin/roles/matrix`, `Route::resource('roles', RoleController::class)` | `admin.roles.*` |
| Hak Akses | `Route::resource('permissions', PermissionController::class)` | `admin.permissions.*` |
| Menu | `Route::resource('menus', MenuController::class)` | `admin.menus.*` |
| Kategori & Artikel | `Route::resource('categories', ...)`, `Route::resource('articles', ...)` | `admin.categories.*`, `admin.articles.*` |
| Media Library | `GET /admin/media/api`, `POST /admin/media/bulk-destroy`, `Route::resource('media', ...)` | `admin.media.*` |
| Pengaturan | `GET /admin/settings`, `PUT web/localization/system/branding`, `POST clear-cache` | `admin.settings.*` |
| Activity Log | `GET /admin/activity-logs`, `{activity}`, `DELETE clear` | `admin.activity-logs.*` |
| Backup | `GET/POST /admin/backups`, `GET download/{fileName}`, `DELETE {fileName}` | `admin.backups.*` |

Di luar `/admin`, rute yang tersedia hanya `GET /` (`home`), `GET /up` (health check di `bootstrap/app.php`), dan rute autentikasi bawaan Fortify.

---

## 4. Model dan Tabel Database

### Model Eloquent (`app/Models/`)
1. `User` → tabel `users` (memiliki `HasApiTokens`, `HasFactory`, `HasRoles`, `LogsActivity`, `Notifiable`, `TwoFactorAuthenticatable`; sudah memiliki kolom `phone` dan profil lengkap).
2. `Article` → tabel `articles`
3. `Category` → tabel `categories`
4. `Lead` → tabel `leads`
5. `MediaFile` → tabel `media_files` (memiliki `user_id`, `name`, `file_name`, `disk`, `path`, `mime_type`, `size`, `width`, `height`, `alt_text`).
6. `Menu` → tabel `menus`

### Tabel Lain dari Migrasi (`database/migrations/`, total 18 file)
- Sistem Laravel: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`.
- Keamanan & Auth: `two_factor_*` (kolom pada `users`), `passkeys`, `personal_access_tokens` (Sanctum).
- Spatie: `settings`, `roles`, `permissions`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `activity_log`.

---

## 5. Daftar Test yang Ada dan Hasil Eksekusi

Perintah yang dijalankan: `php artisan test`  
Ringkasan hasil: **24 gagal, 8 lulus** (42 assertions, durasi 119.46 detik).

### Test yang Lulus (8)
- `Tests\Unit\ExampleTest` (`that true is true`) — 1 lulus
- `Tests\Feature\AdminAccessControlTest` (`health check endpoint is accessible`) — 1 lulus
- `Tests\Feature\SecurityHardeningTest` (SVG sanitizer, CSV injection escaping) — 2 lulus
- `Tests\Feature\SettingsFoundationTest` (Web, System, AdminBranding settings, StorageLimitService) — 4 lulus

### Test yang Gagal (24)
Seluruh 24 test yang gagal berhenti dengan error yang sama: **`MissingAppKeyException: No application encryption key has been specified`** (karena `.env` belum memiliki `APP_KEY` dan `phpunit.xml` tidak mendefinisikan `APP_KEY` untuk environment testing):
- `Tests\Feature\AdminAccessControlTest`: 2 gagal
- `Tests\Feature\AdminBrandingTest`: 5 gagal
- `Tests\Feature\ExampleTest`: 1 gagal
- `Tests\Feature\MediaUploadTest`: 10 gagal
- `Tests\Feature\SystemSettingsTest`: 3 gagal
- `Tests\Feature\WebSettingsTest`: 3 gagal

Catatan konfigurasi test (`phpunit.xml`): `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:` saat ini dalam status dikomentari.

---

## 6. Komponen Blade yang Tersedia (`resources/views/components/`)

Tersedia **31 komponen Blade**:
- **UI Umum (24)**: `alert`, `avatar`, `badge`, `button`, `card`, `confirm-modal`, `dropdown`, `dropdown-item`, `empty-state`, `head-meta`, `input`, `loading`, `media-picker`, `modal`, `notification-dropdown`, `page-header`, `select`, `sidebar`, `sidebar-item`, `table`, `tabs`, `toast`, `tooltip`, `topbar`.
- **Form (`components/form/`, 5)**: `datepicker`, `file-upload`, `textarea`, `toggle`, `wysiwyg`.
- **Layout (`components/layouts/`, 2)**: `admin`, `guest`.

---

## 7. Keberadaan Model atau Endpoint Terkait Tenant / Template

Hasil pencarian di `app/`, `routes/`, dan `database/migrations/`:
- **Tidak ada** model, migrasi, controller, middleware, trait, maupun rute terkait **`tenant`** atau **`template`**.

---

## 8. Perbandingan dengan PRD dan Celah (Gaps)

### Fondasi & Konfigurasi (Fase 0 & Fase 1)
1. **Spatie Permission Teams**: `config/permission.php` masih `'teams' => false`. PRD & Rules mewajibkan teams aktif dengan `team_id = tenant_id`, serta role baru (`tenant-owner`, `tenant-staff`, `checkin-operator`) belum ada di `RolePermissionSeeder`.
2. **Routing Multi-Area**: `routes/app.php` (`/app` untuk panel tenant) dan `routes/api.php` (`/api/public` untuk endpoint publik) belum ada dan belum didaftarkan di `bootstrap/app.php`.
3. **Konfigurasi PHP & Test**: `composer.json` masih `"php": "^8.2"` (target PRD/Rules: 8.3). `.env` belum memiliki `APP_KEY` sehingga 24 Feature test gagal.
4. **Struktur Direktori Tambahan**: `app/Enums/`, `app/Policies/`, `app/Jobs/` belum ada.

### Celah Fitur MVP terhadap PRD
| Area PRD | Kondisi Saat Ini | Celah yang Harus Dibangun |
|---|---|---|
| **6.1 Akun & Tenant** | Hanya ada `User` (sudah punya `phone`) dan `CreateNewUser` yang assign role `user`. | Tabel `tenants`, `tenant_user`, kolom `users.current_tenant_id`, trait `BelongsToTenant`, middleware `SetTenantContext`, switcher tenant, registrasi transaksi User+Tenant+`tenant-owner`, undang staf, `tenant_id` pada `activity_log` dan `media_files` (plus kolom `usage` / `size_bytes`). |
| **6.2 Acara & Undangan** | Belum ada. | Tabel & model `events`, `event_sessions`, `invitations` (`content` JSON), CRUD `/app`, slug unik global, pratinjau, terbit/tarik kembali, scheduler kedaluwarsa (retensi default 1 minggu). |
| **6.3 Manajemen Tamu** | Helper CSV anti-formula injection sudah ada. | Tabel & model `guest_categories`, `guests`, kode tamu acak non-sekuensial, link personal `?to=kode`, import CSV ribuan baris via queue + pratinjau error, ekspor Excel/PDF daftar tamu. |
| **6.4 Interaksi Tamu & Publik** | Belum ada. | Tabel & model `rsvps`, `wishes` (moderasi), `gift_accounts`, `music_tracks`, renderer publik `domain/slug?to=kode` dengan cache + invalidasi, rate limit publik, header CSP ketat. |
| **6.5 Template & Builder** | Belum ada (`grapesjs` belum terpasang; `MediaService` & sanitasi SVG sudah ada). | Pasang `grapesjs` via npm/Vite, tabel `templates` & `template_versions`, custom component dinamis, sanitasi HTML/CSS di server, ekstraksi token `{{...}}` ke `fields`, integrasi Asset Manager ke `media_files` (`tenant_id` null untuk aset platform). |
| **6.6 Billing & Kuota** | DomPDF sudah ada. | Tabel & model `plans`, `subscriptions`, `orders`, `payments`, integrasi payment gateway (Midtrans/Xendit — masih pertanyaan terbuka di PRD), webhook idempoten, invoice PDF, enforcement kuota di server. |
| **6.7–6.8 Operasional & Pasca-MVP** | Belum ada (QR library `simple-qrcode` & GA4 service sudah tersedia sebagai fondasi). | Ditunda ke fase pasca-MVP sesuai PRD/Roadmap (QR check-in, blast WA/email, analitik `invitation_views`, AI template, multi-bahasa, white-label/custom domain). |
