# Arsitektur Sistem — SaaS Undangan Digital

Dokumen ini mencatat keputusan arsitektur inti untuk pengembangan Sistem Undangan Digital di atas Admin Panel Laravel boilerplate Tech Journey Mad People.

Acuan utama: [PRD.md](./PRD.md), [Roadmap.md](./Roadmap.md), dan [Rules.md](../.agents/rules/Rules.md).

---

## 1. Laravel sebagai Satu-satunya Backend & Renderer

- **Runtime & Framework**: PHP 8.3 (`"php": "^8.3"` di `composer.json`) dan Laravel 12.
- **Monolith Terpadu**: Tidak ada layanan backend terpisah (seperti Next.js atau Node/Express). Laravel menangani autentikasi (Fortify + 2FA), panel admin, panel tenant, endpoint API publik, antrean (queue), serta rendering halaman undangan publik.
- **Frontend & Builder**: Antarmuka dibangun dengan Blade, Tailwind CSS v4, Alpine.js, dan dibundel menggunakan Vite. Builder template GrapesJS dipasang melalui npm dan dijalankan di panel admin (`/admin`).
- **Penyimpanan & Media**: Menggunakan `MediaService` bawaan dengan konversi WebP otomatis, sanitasi SVG, serta dukungan disk lokal (`public`) maupun Cloudflare R2 / S3.

---

## 2. Multi-Tenant & Spatie Permission Teams (`team_id = tenant_id`)

- **Isolasi Data (Single Database)**: Semua entitas milik pelanggan/tenant memakai kolom `tenant_id` dan trait `BelongsToTenant` (pengisian `tenant_id` otomatis dan global scope).
- **Entitas Platform**: Model tingkat platform (`Article`, `Category`, `Menu`, `Lead`, serta `Template` dan aset media milik platform) tidak memakai trait `BelongsToTenant`.
- **Spatie Laravel Permission (Teams Aktif)**:
  - `config/permission.php` mengaktifkan `'teams' => true` dengan `team_foreign_key = 'team_id'`.
  - **Konteks Platform (`team_id = 0`)**: Role global platform (`super-admin`, `admin`, `user`) menggunakan `team_id = 0` sebagai default di `AppServiceProvider::boot()`.
  - **Konteks Tenant (`team_id = tenant_id`)**: Pada area `/app`, middleware `SetTenantContext` memverifikasi keanggotaan user pada tenant aktif dan menyetel `setPermissionsTeamId($tenant->id)` sehingga role per tenant (`tenant-owner`, `tenant-staff`, `checkin-operator`) terisolasi per tenant.
- **Audit Log**: Pencatatan `spatie/laravel-activitylog` menyimpan `tenant_id` pada `properties` untuk aktivitas milik tenant.

---

## 3. Pembagian Rute (`/admin`, `/app`, `/api/public`)

| Area | File Rute | Prefix | Controller | Tujuan & Middleware |
|---|---|---|---|---|
| **Panel Platform** | `routes/web.php` | `/admin` | `App\Http\Controllers\Admin\*` | Manajemen platform (user, role, artikel, media, settings, backup, template builder, paket & billing). Dilindungi `auth` dan `role_or_permission`. |
| **Panel Tenant** | `routes/app.php` *(Fase 1+)* | `/app` | `App\Http\Controllers\App\*` | Panel pelanggan/WO/EO (kelola acara, sesi, undangan, tamu, RSVP, ucapan, amplop, langganan). Dilindungi `auth`, `SetTenantContext`, dan Policy/FormRequest. |
| **API Publik** | `routes/api.php` *(Fase 4+)* | `/api/public` | `App\Http\Controllers\Api\*` | Endpoint interaksi tamu (kirim RSVP, kirim ucapan buku tamu, verifikasi kode tamu). Dilindungi rate limit ketat dan validasi tanpa membocorkan data tamu lain. |
| **Undangan Publik** | `routes/web.php` *(Fase 4+)* | `/{slug}` | Renderer publik | Merender halaman undangan (`domain/{slug}?to={kode}`) dengan cache HTML per undangan (di-invalidate saat data/template berubah) dan header CSP ketat. |

---

## 4. Pengujian & Continuous Integration (CI)

- **Database Test Terpisah**: `phpunit.xml` dikonfigurasi menggunakan `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`. `tests/TestCase.php` menggunakan `RefreshDatabase` dengan `$seed = true` agar setiap test berjalan terisolasi dari database lokal/produksi.
- **Standar Verifikasi**: Setiap perubahan wajib lulus:
  1. `php artisan test`
  2. `./vendor/bin/pint --test`
  3. `npm run build`
- **Workflow CI**: Didefinisikan di [ci.yml](../.github/workflows/ci.yml) untuk menjalankan ketiga pemeriksaan tersebut secara otomatis pada `push` dan `pull_request`.

---

## 5. Template Pack HTML/CSS/JS & Keamanan Origin Aset

- **Format Paket Mandiri**: Template dikelola sebagai arsip ZIP berisi `manifest.json`, `index.html`, `css/`, `js/`, `assets/`, dan `sample.json`. Tidak ada eksekusi Blade/PHP untuk HTML template; data pelanggan disisipkan lewat placeholder `{{key.path}}` yang di-*escape* serta `<script type="application/json" id="invitation-data">`.
- **Sanitasi & Validasi Import**: `TemplatePackArchiveService` memvalidasi skema manifest, kesesuaian dua arah key HTML vs `manifest.fields`, menolak path traversal/symlink/PHP/Blade, serta menyaring seluruh file `.svg` melalui `MediaService::sanitizeSvg()`.
- **Catatan Risiko Same-Origin (Wajib Sebelum Pihak Ketiga Unggah Template)**:
  - Saat ini aset publik template pack (`css/`, `js/`, `assets/`) disajikan melalui disk `public` pada origin utama aplikasi (`/storage/template-packs/{slug}/v{n}/...`).
  - Selama hanya admin/staf platform internal yang tepercaya yang mengunggah template pack, model *same-origin* ini aman bersama header CSP ketat (`script-src 'self' /storage/template-packs/...` tanpa `'unsafe-eval'` maupun `'unsafe-inline'`).
  - **Sebelum pihak ketiga (vendor/desainer eksternal) diizinkan mengunggah template pack**, aset pack **wajib dipindahkan ke domain/origin terpisah** (mis. subdomain CDN/R2 terisolasi seperti `assets-packs.domainanda.com`) agar script/aset pihak ketiga tidak pernah berjalan di origin yang sama dengan cookie sesi `/app` atau `/admin`.
