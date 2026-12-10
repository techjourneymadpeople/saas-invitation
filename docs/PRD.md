# PRD — Sistem Undangan Digital (SaaS)

Tech Journey Mad People · Versi 0.1 · 9 Desember 2026 · Stack: Laravel 12, PHP 8.3

## 1. Ringkasan

Sistem undangan digital berbasis SaaS untuk segala jenis acara (pernikahan, khitan, pengajian, acara kantor, dan lainnya). Pelanggan memilih template, mengisi data acara, mengelola tamu, lalu membagikan link undangan personal. Template dibuat oleh pembuat template menggunakan builder drag & drop (GrapesJS) di dalam panel admin. Produk dijual kembali sebagai SaaS dan ditujukan agar bisa di-white-label.

Fondasi: Admin Panel Laravel boilerplate Tech Journey Mad People (Fortify + 2FA, Spatie Permission/Settings/Backup/Activitylog, media library WebP, Cloudflare R2, GA4, notifikasi).

## 2. Tujuan dan Non-Tujuan

**Tujuan**

- Pelanggan bisa daftar, membuat acara, memasukkan tamu, dan menerbitkan undangan tanpa bantuan teknis.
- Template bisa dibuat visual (drag & drop) tanpa mengubah kode, dan aman dari XSS.
- Multi-tenant sejak awal: satu akun bisa punya banyak klien (WO/EO) dan siap white-label.
- Satu codebase Laravel yang mudah dipasang, di-support, dan dijual kembali.

**Non-Tujuan (versi ini)**

- Tidak membangun ulang AI Web Builder berbasis Next.js. Laravel adalah satu-satunya backend.
- Pelanggan belum bisa mengubah desain template (hanya memilih template dan mengisi data).
- Aplikasi mobile native belum termasuk.
- Paket contoh awal (Gratis/Starter, Personal, WO/Pro) disediakan lewat seeder dan dapat disesuaikan di `plans`; harga final dapat diperbarui sebelum peluncuran.

## 3. Target Pengguna

| Segmen | Kebutuhan utama |
| --- | --- |
| Pasangan menikah | Murah, tanpa langganan bulanan, cepat jadi, link personal per tamu |
| WO dan EO | Banyak klien dan acara dalam satu akun, laporan, kerja bersama staf |
| Developer freelance | White-label: domain, logo, dan warna sendiri |
| Pemerintah dan institusi | Data di server sendiri (instalasi mandiri), kontrol akses ketat |
| Tamu undangan (pengguna akhir) | Halaman cepat di HP, RSVP mudah, tampil personal |

Peran dalam sistem:

- **Staf platform**: super-admin, admin, editor (sudah ada di boilerplate).
- **Pemilik tenant**: tenant-owner.
- **Staf tenant**: tenant-staff.
- **Operator check-in**: checkin-operator (tahap berikutnya).
- **Pembuat template**: staf platform dengan permission builder.

## 4. Keputusan Teknis

- Backend, panel, API, dan renderer undangan: **Laravel 12 (PHP 8.3)**. Tampilan memakai Blade dan Alpine.js, tanpa Next.js.
- Builder template: **GrapesJS**, dipasang di halaman admin lewat Vite.
- Multi-tenant: satu database, kolom `tenant_id`, global scope lewat trait `BelongsToTenant`. Spatie Permission memakai fitur teams dengan `team_id = tenant_id`.
- Media: `media_files` dan `MediaService` bawaan boilerplate (WebP otomatis, R2/S3, sanitasi SVG), ditambah `tenant_id`.
- Pembayaran: Midtrans atau Xendit (dipilih saat Fase billing).
- Antrean: driver database atau redis dengan Supervisor.
- Pengembangan dibantu Antigravity IDE dengan rules dan daftar prompt terpisah.
- Slug event dan undangan unik secara global.
- Retensi data tamu mengikuti lama paket. Default: 1 minggu setelah acara selesai.
- Musik latar boleh dari pustaka platform maupun unggahan pengguna.

## 5. Ruang Lingkup per Fase

**MVP (wajib sebelum dijual)**

- Registrasi yang otomatis membuat tenant, role per tenant.
- Acara, sesi acara (akad, resepsi, pengajian), dan undangan (satu undangan per acara untuk sekarang, skema siap banyak).
- Manajemen tamu: import CSV ribuan, kategori, kode personal, status undangan.
- RSVP, buku tamu dengan moderasi, amplop digital.
- Template: builder GrapesJS, blok dinamis, versioning, renderer publik, pratinjau.
- Paket, kuota, langganan, dan pembayaran.

**Berikutnya**

- QR check-in (termasuk mode offline), blast WhatsApp/email, analitik undangan.
- Generate desain template dengan AI dari deskripsi teks.
- Multi bahasa (ID, EN, Arab, Jawa, Sunda), white-label penuh, custom domain.
- Halaman marketing dan kode promo.

## 6. Kebutuhan Fungsional

### 6.1 Akun dan tenant

- FR-01: Pendaftaran membuat user, tenant, dan role tenant-owner dalam satu transaksi.
- FR-02: User bisa tergabung di beberapa tenant dan berpindah tenant aktif.
- FR-03: Pemilik mengundang staf dan mengatur role per tenant.
- FR-04: 2FA, batas percobaan login, dan audit log memakai fitur boilerplate.

### 6.2 Acara dan undangan

- FR-10: CRUD acara (nama, jenis, zona waktu, status, tanggal kedaluwarsa).
- FR-11: Satu acara punya banyak sesi (judul, waktu, lokasi, peta, livestream).
- FR-12: Pemilik memilih template, mengisi form data yang dibuat otomatis dari daftar field template, lalu mengatur musik dan galeri.
- FR-13: Pratinjau undangan dengan data asli atau data contoh sebelum terbit.
- FR-14: Terbitkan dan tarik kembali (unpublish). Slug divalidasi unik global.
- FR-15: Undangan kedaluwarsa otomatis sesuai aturan retensi.

### 6.3 Tamu

- FR-20: Tambah manual dan import CSV ribuan baris dengan validasi, pratinjau error, dan proteksi CSV formula injection.
- FR-21: Kategori tamu (VIP, keluarga, teman), jumlah pax, nomor telepon.
- FR-22: Kode tamu acak tidak berurutan. Link personal: `domain/slug?to=kode`.
- FR-23: Status undangan: belum, terkirim, dibuka. Ekspor daftar tamu ke Excel/PDF.

### 6.4 Interaksi tamu

- FR-30: RSVP (hadir/tidak/ragu, jumlah pax, sesi yang dihadiri).
- FR-31: Buku tamu digital. Ucapan masuk status pending dan bisa dimoderasi.
- FR-32: Amplop digital: rekening bank, e-wallet, dan QRIS, dengan tombol salin.
- FR-33: Peta, livestream, countdown, dan musik latar.
- FR-34: Pembatasan laju (rate limit) pada RSVP dan ucapan untuk mencegah spam.

### 6.5 Template dan builder

- FR-40: Builder GrapesJS di panel admin dengan viewport mobile sebagai default.
- FR-41: Pustaka blok statis dan blok dinamis (cover, countdown, sesi, galeri, RSVP, buku tamu, amplop, peta, musik).
- FR-42: Placeholder `{{...}}` dan daftar field otomatis dari token yang dipakai.
- FR-43: Penyimpanan `project_data`, `html`, `css`, dan `fields` per versi. Setiap perubahan setelah terbit membuat versi baru.
- FR-44: Sanitasi HTML dan CSS di server saat simpan dan saat render.
- FR-45: Asset Manager tersambung ke `media_files` (aset platform memiliki tenant\_id null).
- FR-46: Status template: draft, published, archived. Template berbayar (premium) dibatasi paket.

### 6.6 Billing

- FR-50: Paket dengan batas (jumlah acara, tamu, kapasitas media, fitur) dan masa aktif.
- FR-51: Pembelian lewat gateway, invoice PDF, dan webhook yang idempoten.
- FR-52: Pembatasan kuota diterapkan di server, bukan hanya di tampilan.
- FR-53: Kode promo (tahap berikutnya).

### 6.7 Operasional (berikutnya)

- FR-60: QR check-in per sesi, operator, dan mode offline.
- FR-61: Blast WhatsApp/email lewat queue dengan log per tamu.
- FR-62: Analitik: dibuka, RSVP, klik, perangkat.
- FR-63: Generate desain template dengan AI yang menghasilkan project GrapesJS.

### 6.8 Platform

- FR-70: Admin platform mengelola tenant, paket, template, pembayaran, dan laporan.
- FR-71: Pengaturan platform lewat Spatie Settings (sudah ada).

## 7. Kebutuhan Non-Fungsional

- **Performa**: halaman undangan dengan LCP di bawah 2,5 detik di jaringan 4G. HTML hasil render di-cache per undangan dan di-invalidate saat data berubah.
- **Skala**: mampu melayani ribuan tamu membuka undangan bersamaan, dan import CSV ribuan baris lewat queue.
- **Keamanan**: sanitasi HTML/CSS/SVG dari builder dan unggahan, CSP ketat pada halaman publik, otorisasi berlapis (route middleware dan policy), tidak ada kebocoran data antar tenant, kode tamu tidak bisa ditebak, rate limit endpoint publik.
- **Privasi**: data tamu dihapus sesuai retensi. Ekspor dan penghapusan data atas permintaan tenant.
- **Ketersediaan**: backup harian (Spatie Backup ke Google Drive), restore diuji berkala.
- **Aksesibilitas dan responsif**: mobile-first, kontras cukup, teks bisa dibaca di layar kecil.
- **Kemudahan instalasi**: bisa berjalan di hosting PHP biasa dengan MySQL, dengan panduan instalasi untuk pembeli.
- **Kualitas**: Feature test untuk isolasi tenant, kuota, RSVP, import, dan sanitasi.

## 8. Model Data (ringkas)

**Sudah ada di boilerplate**: users, roles/permissions, media\_files, articles, categories, leads, menus, notifications, activity\_log, settings.

**Baru (MVP)**: tenants, tenant\_user, events, event\_sessions, invitations, templates, template\_versions, guest\_categories, guests, rsvps, wishes, gift\_accounts, music\_tracks, plans, subscriptions, orders, payments.

**Berikutnya**: check\_ins, message\_blasts, message\_logs, invitation\_views, promo\_codes.

**Perubahan tabel lama**: users + phone, current\_tenant\_id. media\_files + tenant\_id, size\_bytes, usage.

Catatan: `template_versions` menyimpan `project_data` (json), `html`, `css`, `fields` (json), `version`, dan `published_at`. `invitations.content` (json) menyimpan data pelanggan untuk mengisi placeholder.

## 9. Template dan Builder (GrapesJS)

Rumus: **template + data pelanggan = halaman undangan.**

1. Pembuat template menyusun halaman di GrapesJS. Teks dinamis memakai token seperti `{{couple.bride}}`.
2. Blok dinamis dibuat sebagai custom component. Di editor ia hanya kotak yang bisa diatur gayanya. Logikanya (Blade component + Alpine.js + API) dikunci oleh developer.
3. Saat disimpan, server menyanitasi HTML/CSS, mengekstrak token menjadi `fields`, dan membuat versi baru.
4. Pelanggan mengisi form yang dibuat otomatis dari `fields`.
5. Renderer Blade mengganti token, memasang komponen dinamis, lalu mengirim HTML (di-cache).

Aturan desain template:

- Layout flow (flex/stack), bukan posisi absolut bebas.
- Viewport mobile sebagai default editor.
- Font hanya dari daftar yang diizinkan.
- Template yang sudah dipakai undangan tidak berubah diam-diam. Edit selalu menghasilkan versi baru.

## 10. Model Bisnis

- **Pasangan**: bayar per acara (tanpa langganan bulanan), dibatasi masa aktif, jumlah tamu, dan fitur.
- **WO/EO**: paket berlangganan atau kuota acara dengan multi klien dan staf.
- **Reseller**: paket white-label (logo, warna, domain sendiri).
- **Institusi**: lisensi instalasi mandiri dengan data di server sendiri.
- Paket contoh awal (baseline seeder, dapat diubah dari `plans`):
  - **Gratis (Starter)**: Rp 0 / 30 hari — maks. 1 acara aktif, 50 tamu/acara, 20 MB media, tanpa template premium, retensi 7 hari.
  - **Personal**: Rp 99.000 / 90 hari — maks. 1 acara aktif, 300 tamu/acara, 100 MB media, akses template premium, retensi 30 hari.
  - **WO / Pro**: Rp 299.000 / 365 hari — maks. 10 acara aktif, 1.000 tamu/acara, 500 MB media, akses template premium, retensi 90 hari.
- Tenant yang belum memiliki langganan aktif otomatis menggunakan kuota paket gratis default.
- Batas acara (`max_events`) dihitung dari jumlah acara aktif (selain status `expired` dan `archived`).

## 11. Metrik Keberhasilan

- Waktu dari daftar sampai undangan terbit: di bawah 15 menit.
- Rasio pengguna yang menerbitkan undangan setelah mendaftar.
- Tingkat RSVP dan tingkat undangan dibuka dari tamu terdaftar.
- Jumlah pembelian paket per bulan dan rasio perpanjangan WO/EO.
- Insiden lintas tenant dan insiden XSS: nol.
- Tiket support per 100 undangan.

## 12. Risiko dan Mitigasi

| Risiko | Mitigasi |
| --- | --- |
| HTML dari builder membawa XSS | Sanitasi server (HTMLPurifier/allowlist), CSP, uji otomatis |
| Kebocoran data antar tenant | Global scope, policy, dan test isolasi wajib lulus sebelum rilis |
| Template rusak di HP | Viewport mobile default, layout flow, uji pada beberapa ukuran layar |
| Beban puncak saat undangan disebar | Cache HTML, CDN untuk aset, queue untuk tulisan berat |
| Blast WhatsApp diblokir | Gunakan penyedia resmi, batasi laju, opt-in (tahap berikutnya) |
| Scope membengkak | Patuhi fase di roadmap dan tunda fitur berikutnya |
| Migrasi multi-tenant terlambat | Putuskan teams Spatie dan `tenant_id` sebelum ada data |

## 13. Pertanyaan Terbuka

- Penyedia WhatsApp yang dipakai (resmi atau gateway sendiri; legalitas perusahaan belum tersedia).
- Midtrans atau Xendit.
- Bentuk halaman marketing (Blade di Laravel direkomendasikan, bisa menyusul di akhir).
- Kapan pelanggan boleh mengubah desain (mode GrapesJS terbatas).
- Batas kuota media per paket (baseline contoh: 20 MB / 100 MB / 500 MB, dapat diubah per paket).
- Kebijakan custom domain dan SSL otomatis untuk white-label.
