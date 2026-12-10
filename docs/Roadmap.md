# Roadmap — Sistem Undangan Digital (SaaS)

Tech Journey Mad People · Versi 0.1 · 9 Desember 2026 · Pendamping PRD v0.1

Estimasi waktu bersifat kasar, dengan asumsi 1 developer dibantu Antigravity. Jika sebagian fase sudah dikerjakan, tandai selesai dan lanjut ke fase berikutnya. Setiap fase punya kriteria selesai yang harus terpenuhi sebelum pindah.

## Ringkasan

| Fase | Nama | Hasil utama | Perkiraan |
| --- | --- | --- | --- |
| 0 | Persiapan | Audit boilerplate, rules Antigravity, keputusan arsitektur | 2–3 hari |
| 1 | Fondasi multi-tenant | Daftar membuat tenant, isolasi data | 1–1,5 minggu |
| 2 | Acara dan tamu | Acara, sesi, tamu, import CSV, kode personal | 1,5–2 minggu |
| 3 | Template builder | GrapesJS, blok dinamis, versioning, sanitasi | 2–3 minggu |
| 4 | Undangan publik dan interaksi | Renderer, RSVP, buku tamu, amplop, publish | 2 minggu |
| 5 | Billing dan kuota | Paket, langganan, pembayaran, kuota | 1,5–2 minggu |
| 6 | Beta tertutup | Hardening, uji beban, template contoh, dokumentasi | 1–2 minggu |
| 7 | Operasional | QR check-in, blast WhatsApp, analitik | 3–4 minggu |
| 8 | AI dan multi bahasa | Generate template AI, ID/EN/Arab/Jawa/Sunda | 2–3 minggu |
| 9 | Pertumbuhan | Marketing page, promo, white-label, custom domain, instalasi mandiri | 2–3 minggu |

**Tonggak (milestone)**

- **M1 (akhir Fase 2)**: pengguna bisa mendaftar, membuat acara, dan memasukkan tamu.
- **M2 (akhir Fase 4)**: undangan pertama bisa terbit dan dibuka tamu.
- **M3 (akhir Fase 6)**: beta tertutup dengan pelanggan nyata. Sudah layak dijual terbatas.
- **M4 (akhir Fase 9)**: peluncuran penuh dengan paket reseller dan institusi.

## Fase 0 — Persiapan

**Isi**

- Audit boilerplate: versi PHP, paket, test yang ada, struktur folder, endpoint template yang mungkin sudah ada.
- Pasang rules Antigravity (dokumen terpisah) dan siapkan daftar prompt.
- Putuskan sebelum ada data: Spatie teams (`team_id = tenant_id`), strategi `tenant_id`, penamaan rute (`/admin`, `/app`, `/api/public`).
- Naikkan target PHP ke 8.3, aktifkan CI sederhana (test dan lint).

**Selesai jika**: `php artisan test` hijau, rules terpasang di workspace, keputusan arsitektur tercatat.

## Fase 1 — Fondasi multi-tenant

**Isi**

- Migrasi `tenants`, `tenant_user`, dan perubahan `users` (phone, current\_tenant\_id).
- Aktifkan Spatie teams, buat role tenant-owner, tenant-staff, checkin-operator.
- Ubah registrasi (Fortify) agar membuat user dan tenant dalam satu transaksi.
- Trait `BelongsToTenant` (global scope), middleware `SetTenantContext`, pemilih tenant aktif.
- Area panel pelanggan `/app` dengan layout dasar. Tambah `tenant_id` dan `size_bytes` pada `media_files`.
- Activity log menyimpan `tenant_id`.

**Selesai jika**: dua tenant uji tidak bisa saling melihat data lewat UI maupun URL langsung, dan test isolasi lulus.

## Fase 2 — Acara dan tamu (M1)

**Isi**

- CRUD `events`, `event_sessions`, dan `invitations` (skema siap banyak undangan per acara, UI satu undangan).
- Template sementara berupa pilihan tema berbasis teks, agar alur bisa diuji sebelum builder jadi.
- `guest_categories`, `guests`, kode tamu acak, status undangan.
- Import CSV ribuan baris lewat queue, validasi, laporan error, ekspor Excel/PDF.
- Slug unik global dan aturan retensi (default 1 minggu setelah acara selesai).

**Selesai jika**: import 5.000 tamu selesai tanpa timeout dan tanpa data campur antar tenant.

## Fase 3 — Template builder

**Isi**

- Pasang GrapesJS di halaman admin lewat Vite, viewport mobile default.
- Tabel `templates` dan `template_versions` (`project_data`, `html`, `css`, `fields`).
- Custom component: cover, countdown, sesi, galeri, RSVP, buku tamu, amplop, peta, musik.
- Sanitasi server untuk HTML, CSS, SVG, dan ekstraksi token menjadi `fields`.
- Asset Manager ke `media_files` dan R2. Pustaka aset platform memakai tenant\_id null.
- Versioning, status draft/published/archived, tombol pratinjau.
- Buat 3 template contoh untuk menguji.

**Selesai jika**: template bisa dibuat, disimpan, dibuka kembali, dan lolos uji sanitasi (skrip, event handler, `javascript:`, CSS berbahaya).

## Fase 4 — Undangan publik dan interaksi (M2)

**Isi**

- Form data pelanggan otomatis dari `fields`, penggantian token, pilih musik.
- Renderer Blade untuk `domain/slug?to=kode` dengan cache dan invalidasi.
- RSVP, buku tamu dengan moderasi, amplop digital, peta, livestream, countdown.
- Rate limit dan CSP pada endpoint publik. Preview OG image untuk WhatsApp.
- Alur terbit dan tarik kembali, kedaluwarsa otomatis lewat scheduler.

**Selesai jika**: undangan terbit, dibuka dari HP lewat link personal, RSVP dan ucapan tercatat, dan LCP di bawah 2,5 detik.

## Fase 5 — Billing dan kuota

**Isi**

- `plans`, `subscriptions`, `orders`, `payments`. Pilih Midtrans atau Xendit.
- Webhook idempoten, invoice PDF, halaman riwayat pembelian.
- Penerapan kuota di server: jumlah acara aktif, tamu per acara, kapasitas media (MB), dan akses template premium (tenant tanpa langganan aktif otomatis memakai kuota paket gratis default).
- Admin platform: kelola paket, lihat pembayaran, aktivasi manual.

**Selesai jika**: simulasi pembayaran sukses, gagal, dan kedaluwarsa menghasilkan status benar, dan melebihi kuota ditolak.

## Fase 6 — Beta tertutup (M3)

**Isi**

- Review keamanan: isolasi tenant, XSS, IDOR, rate limit, header keamanan.
- Uji beban halaman undangan dan antrean import.
- 5–10 template siap pakai, data demo, onboarding singkat.
- Backup dan uji restore, pemantauan galat, panduan instalasi.
- Rekrut 3–5 pelanggan awal dan kumpulkan masukan.

**Selesai jika**: seluruh test lulus, tidak ada temuan keamanan tingkat tinggi yang terbuka, dan pelanggan awal berhasil menerbitkan undangan sendiri.

## Fase 7 — Operasional

- **QR check-in**: QR per tamu, pemindai per sesi, mode offline dengan sinkronisasi.
- **Blast WhatsApp/email**: `message_blasts` dan `message_logs`, queue, penjadwalan, laporan terkirim/gagal. Penyedia dipilih berdasarkan legalitas.
- **Analitik**: `invitation_views`, dasbor dibuka/RSVP/perangkat, memakai pola caching GA4 yang sudah ada.

## Fase 8 — AI dan multi bahasa

- Generate desain dari deskripsi teks. Keluarannya project GrapesJS yang disanitasi dan tetap lewat versioning.
- Lokalisasi UI dan template (ID, EN, Arab dengan RTL, Jawa, Sunda).
- Batas biaya AI per tenant dan per paket.

## Fase 9 — Pertumbuhan (M4)

- Halaman marketing (Blade di Laravel, memakai CMS dan SEO boilerplate), kode promo.
- White-label: logo, warna, custom domain dan SSL otomatis untuk reseller.
- Paket instalasi mandiri untuk institusi: panduan, lisensi, dan skrip pembaruan.

## Ketergantungan

- Fase 3 membutuhkan Fase 1 (tenant dan media) dan sebagian Fase 2 (data event untuk pratinjau).
- Fase 4 membutuhkan Fase 2 dan Fase 3.
- Fase 5 bisa dimulai paralel dengan Fase 4, tetapi penerapan kuota menunggu Fase 4.
- Fase 7 dan Fase 8 bisa dikerjakan terpisah setelah M3.

## Sengaja Ditunda

- Pelanggan mengubah desain template (mode GrapesJS terbatas).
- Aplikasi mobile native.
- Banyak undangan per acara di antarmuka (skema sudah siap).
- Penentuan harga akhir dan promo.

## Risiko Jadwal

- **Fase 3 paling berisiko molor**: banyak custom component dan sanitasi. Mulai dari 4–5 blok dulu, tambah sisanya bertahap.
- Integrasi gateway pembayaran dan WhatsApp bergantung pada verifikasi pihak ketiga. Ajukan akun sejak Fase 3.
- Perubahan arsitektur tenant setelah ada data mahal. Selesaikan keputusan Fase 0 dengan tuntas.
