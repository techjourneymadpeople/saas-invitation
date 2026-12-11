# Security Review — SaaS Undangan Digital

Tanggal review: 11 Desember 2026  
Cakupan: Isolasi tenant, IDOR, XSS pada template & unggahan, rate limit, header keamanan, upload file, dan webhook pembayaran (tanpa menambah fitur baru).

---

## 1. Ringkasan Eksekutif

Audit menyeluruh dilakukan terhadap rute `/admin`, `/app`, `/api/public`, dan rute undangan publik `/{slug}`. Fondasi multi-tenant (`BelongsToTenant`, `SetTenantContext`, Spatie teams dengan `team_id = tenant_id`), sanitasi template (`TemplateSanitizer`), proteksi webhook Midtrans (SHA-512 + `lockForUpdate`), dan header keamanan publik sudah berjalan baik. Ditemukan **4 temuan berisiko tinggi** yang langsung diperbaiki pada sesi ini, serta beberapa catatan risiko sedang/rendah untuk hardening lanjutan.

---

## 2. Temuan Risiko Tinggi & Perbaikan yang Diterapkan

### H-1: Otorisasi & Pembatasan Ekstensi pada Endpoint Upload Media Tenant (`/app/media`)
- **Lokasi**: `app/Http/Controllers/App/MediaController.php` (`apiList`, `store`)
- **Temuan**: Endpoint `/app/media` dan `/app/media/api` hanya dilindungi middleware `auth` + `SetTenantContext` tanpa pengecekan izin Spatie Permission. Peran dengan hak terbatas seperti `checkin-operator` tetap dapat mengakses daftar media tenant dan mengunggah file (termasuk ekstensi arsip seperti `.zip`/`.rar` yang masih diterima oleh `MediaService`).
- **Perbaikan**:
  - Menambahkan pemeriksaan izin `abort_unless($request->user()?->canAny(['event-access', 'invitation-update', 'media-access']), 403)` pada `apiList()` dan `store()`.
  - Menambahkan validasi ketat `max:20480` dan `mimes:jpeg,jpg,png,gif,webp,svg,avif,mp3,wav,m4a,aac,ogg,mp4,webm,pdf` pada `MediaController::store()`.

### H-2: Celah Stored XSS pada Sanitasi SVG (`MediaService::sanitizeSvg`)
- **Lokasi**: `app/Services/MediaService.php` (`sanitizeSvg`)
- **Temuan**: Sanitasi SVG sebelumnya hanya mengandalkan 5 aturan regex sederhana, sehingga berpotensi dilewati oleh atribut `xlink:href` dengan encoding entitas HTML (`&#x6a;avascript:`), `data:image/svg+xml`, `vbscript:`, `<handler>`, `<base>`, atau `style` berisi `expression()`/`@import`.
- **Perbaikan**:
  - Memperkuat `MediaService::sanitizeSvg()` dengan parser `DOMDocument` (`LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING`) untuk menghapus tag berbahaya (`script`, `foreignObject`, `iframe`, `object`, `embed`, `applet`, `meta`, `link`, `handler`, `base`), seluruh atribut `on*`, skema URI berbahaya (setelah dekode entitas HTML & normalisasi karakter kontrol), serta properti `style` berbahaya, dengan fallback regex bila XML tidak well-formed.

### H-3: Perhitungan Kuota Import Tamu (`GuestImportController::confirm`)
- **Lokasi**: `app/Http/Controllers/App/GuestImportController.php` (`confirm`)
- **Temuan**: Pada `upload()`, kolom `valid_rows` tidak selalu terisi (hanya `total_rows`, `skipped_count`, `failed_count`), sehingga ekspresi `max(1, (int) $guestImport->valid_rows)` dapat mengevaluasi hanya `1` baris saat validasi kuota sebelum job dijalankan.
- **Perbaikan**:
  - Menghitung estimasi baris baru secara akurat dari `$guestImport->valid_rows` atau `max(1, $total_rows - $skipped_count - $failed_count)` sebelum dispatch `ProcessGuestImportJob`, melengkapi pemeriksaan per-baris yang sudah ada di `GuestImportService::processImport()`.

### H-4: Rate Limit pada Endpoint Webhook Midtrans (`/api/public/webhooks/midtrans`)
- **Lokasi**: `routes/api.php`, `app/Providers/AppServiceProvider.php`
- **Temuan**: Endpoint webhook publik belum memiliki rate limiter, sehingga rentan terhadap flood permintaan atau brute-force payload.
- **Perbaikan**:
  - Mendaftarkan `RateLimiter::for('midtrans-webhook', ...)` (`60` permintaan/menit per IP) di `AppServiceProvider` dan menerapkannya pada rute `api.public.webhooks.midtrans`.

---

## 3. Hasil Audit per Area

| Area | Status | Ringkasan Verifikasi |
| --- | --- | --- |
| **Isolasi Tenant** | Aman | `BelongsToTenant` mengisi dan memfilter `tenant_id` otomatis. `SetTenantContext` memverifikasi keanggotaan tenant aktif pada `tenant_user`. Seluruh penggunaan `withoutGlobalScopes()` diaudit (13 file): hanya pada `/admin`, scheduler/job dengan filter `tenant_id` eksplisit, `QuotaService`/`BillingService`, dan pengecekan keunikan slug/kode global. |
| **IDOR** | Aman | Seluruh resource `/app` (`Event`, `EventSession`, `Invitation`, `GuestCategory`, `Guest`, `GuestImport`, `Wish`, `GiftAccount`, `Order`) menggunakan Policy + verifikasi relasi induk (`$child->event_id === $event->id`). Diuji oleh `TenantIsolationSuiteTest` dan test feature per modul. |
| **XSS Template & Unggahan** | Aman | `TemplateSanitizer` berbasis allowlist diterapkan saat simpan (`TemplateBuilderController`, `TemplateController`) dan saat render (`InvitationRenderer`). Token `{{...}}` di-escape lewat `e()`. SVG melewati `MediaService::sanitizeSvg()` (diperkuat di H-2). Output `{!! !!}` di Blade hanya pada ikon komponen internal, `schema_org_json` admin, serta `$renderedHtml`/`$renderedCss` yang sudah disanitasi. |
| **Rate Limit** | Aman | Fortify login/2FA aktif, endpoint publik RSVP & ucapan dibatasi (`10/menit`), pembacaan ucapan (`60/menit`), dan webhook Midtrans (`60/menit`, H-4). |
| **Header Keamanan** | Aman (Catatan Sedang) | `PublicInvitationController` menerapkan `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, dan `Referrer-Policy: strict-origin-when-cross-origin` baik untuk undangan aktif maupun halaman `public.unavailable`. |
| **Upload File** | Aman | Gambar raster dikonversi ke WebP via GD; SVG disanitasi DOM+XXE; audio/import divalidasi ekstensi, ukuran, dan kuota (`QuotaService` + `StorageLimitService`). Upload import disimpan di disk `local` privat (`imports/guests/{tenant_id}`). |
| **Webhook Pembayaran** | Aman | `MidtransService::verifySignature()` memakai SHA-512 dan `hash_equals()`. `BillingService::handleMidtransWebhook()` memvalidasi kesesuaian `gross_amount`, mengunci baris order dengan `lockForUpdate()`, serta bersifat idempoten terhadap replay webhook. |

---

## 4. Catatan Risiko Sedang / Rendah (Rekomendasi Lanjutan)

1. **CSP `'unsafe-inline'` & `'unsafe-eval'` pada Undangan Publik** *(Sedang)*: Saat ini diperlukan oleh Alpine.js standar dan blok `<style>` dinamis dari template. Disarankan bermigrasi ke build Alpine CSP + nonce style pada fase hardening berikutnya.
2. **Validasi `schema_org_json` di Web Settings** *(Rendah)*: Input `schema_org_json` pada `head-meta.blade.php` hanya dapat diubah oleh `super-admin`, namun disarankan memvalidasi format JSON yang valid saat disimpan di `SettingController`.
