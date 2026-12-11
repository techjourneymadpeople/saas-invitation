# Laporan Pengukuran & Optimasi Performa

Tanggal pengukuran: 11 Desember 2026  
Cakupan: Halaman undangan publik (`/{slug}`), proses import tamu (`GuestImportService`), indeks database, cache, ukuran aset Vite, serta skrip uji beban sederhana (`scripts/load-test.php`).

---

## 1. Ringkasan Optimasi yang Dilakukan

1. **Pemecahan Bundle JS Undangan Publik (`resources/js/public-invitation.js`)**:
   - Sebelumnya `resources/views/public/invitation.blade.php` memuat `resources/js/app.js` yang membundel `TipTap`, `Grid.js`, dan `TomSelect` bersama `Alpine.js` (**594.76 kB** / **194.08 kB** gzip).
   - Kini undangan publik memakai entry khusus `resources/js/public-invitation.js` yang hanya memuat `Alpine.js`, sehingga ukuran JS untuk tamu turun menjadi **55.47 kB** (**19.79 kB** gzip) — penghematan **~90.7%** raw / **~89.8%** gzip.
2. **Caching Data Interaksi & Sesi di `InvitationRenderer`**:
   - Sebelumnya `PublicInvitationController::show()` selalu mengeksekusi query `event.sessions`, `templateVersion.template`, `approvedWishes`, dan `giftAccounts` di setiap request meskipun HTML undangan sudah di-cache.
   - Kini `sessions`, `approved_wishes`, `gift_accounts`, dan `template_thumbnail_url` ikut di-cache di `InvitationRenderer::compileBasePayload()` (dan otomatis diinvalidasi saat `Invitation`, `EventSession`, `Wish`, `GiftAccount`, atau `TemplateVersion` berubah).
3. **Batch Insert & Cek Kode Massal pada Import Tamu (`GuestImportService::processImport`)**:
   - Sebelumnya setiap baris tamu menjalankan `Guest::create()` satu per satu, `Guest::generateUniqueCode()` (`SELECT EXISTS` per baris), dan 1 log aktivitas per baris (~3 query per baris).
   - Kini seluruh baris valid dalam 1 chunk (`CHUNK_SIZE = 200`) memeriksa keunikan kode lewat 1 query `whereIn('code', ...)` dan disimpan sekaligus melalui `Guest::insert($batchInsert)`.
4. **Indeks Database Komposit (`2026_12_10_220000_add_performance_indexes.php`)**:
   - `wishes`: `wishes_event_status_created_idx (event_id, status, created_at)`
   - `gift_accounts`: `gift_accounts_event_active_sort_idx (event_id, is_active, sort)`
   - `guests`: `guests_event_email_idx (event_id, email)` dan `guests_event_phone_idx (event_id, phone)`

---

## 2. Perbandingan Sebelum vs Sesudah

| Metrik | Sebelum Optimasi | Sesudah Optimasi | Catatan |
| --- | --- | --- | --- |
| **Bundle JS Undangan Publik** | 594.76 kB (194.08 kB gzip) | **55.47 kB (19.79 kB gzip)** | `public-invitation.js` (0.07 kB) + chunk `Alpine.js` (55.40 kB) |
| **Query DB Undangan Publik (Cache Hit)** | 6+ query (eager `sessions`, `template`, `wishes`, `giftAccounts`) | **4 query (19.86 ms)** | Hanya query `invitations`, `events`, dan data sesi/pengaturan inti |
| **Query DB Undangan Publik (Cache Miss)** | 6–8 query | **11 query (termasuk warmup)** | Sekali saat cache kosong, berikutnya 4 query |
| **Query DB Import 200 Tamu (1 Chunk)** | ~600+ query (`3N`: cek kode + `INSERT` + `activity_log` per baris) | **12 query (5,357.42 ms)** | Batch `whereIn` + `Guest::insert()` per 200 baris |

---

## 3. Skrip Uji Beban (`scripts/load-test.php`)

Tersedia skrip mandiri tanpa dependensi eksternal di `scripts/load-test.php` dengan dua mode:

1. **Benchmark Lokal (SQLite `:memory:`, mengukur jumlah query & durasi tanpa mengubah DB lokal/produksi):**
   ```bash
   php scripts/load-test.php
   ```
   Output pengukuran terakhir:
   ```text
   === Hasil Benchmark Lokal (Sesudah Optimasi) ===
   Undangan Publik (Cache Miss): 11 query, 5004.17 ms (HTTP 200)
   Undangan Publik (Cache Hit) : 4 query, 19.86 ms (HTTP 200)
   Import Tamu 200 Baris       : 12 query, 5357.42 ms (Imported: 200)
   ```

2. **Uji Beban HTTP Concurrent (menggunakan `curl_multi` ke server lokal/staging):**
   ```bash
   php scripts/load-test.php --url=http://127.0.0.1:8000/slug-undangan --requests=100 --concurrency=10
   ```
   Melaporkan total waktu, throughput (`req/s`), latensi `p50` & `p95` (ms), serta distribusi status HTTP.
