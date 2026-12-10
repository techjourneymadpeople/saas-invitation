# Antigravity Rules — Sistem Undangan Digital (SaaS)

Tech Journey Mad People · Versi 0.1 · 9 Desember 2026 · Salin isi dokumen ini ke rules/workspace Antigravity di root repo.

## 1. Konteks Proyek

Kamu membangun SaaS undangan digital di atas Admin Panel Laravel boilerplate Tech Journey Mad People. Pelanggan membuat acara, mengelola tamu, memilih template, lalu membagikan link undangan personal. Template dibuat dengan builder GrapesJS di panel admin. Laravel adalah satu-satunya backend dan renderer. Tidak ada Next.js dan tidak ada backend lain.

Dokumen acuan: PRD, Roadmap, dan Daftar Prompt. Jika ada konflik, PRD menang.

## 2. Cara Bekerja

1. **Baca dulu, ubah kemudian.** Sebelum menulis kode, baca file terkait, README, dan test yang ada. Jangan berasumsi sebuah fitur belum ada. Cek dulu.
2. **Buat rencana singkat** (daftar file yang akan diubah dan alasannya) sebelum menulis kode untuk tugas yang menyentuh lebih dari 3 file.
3. **Kerjakan satu prompt satu tujuan.** Jangan menambah fitur di luar prompt, jangan menyentuh fase berikutnya.
4. **Perubahan kecil dan bisa diuji.** Utamakan beberapa commit kecil dibanding satu perubahan besar.
5. **Tanya jika ambigu.** Jika spesifikasi bertentangan atau ada keputusan bisnis (harga, kuota, kebijakan data), berhenti dan tanyakan. Jangan menebak.
6. **Jalankan test** sebelum menyatakan selesai. Laporkan hasilnya apa adanya, termasuk yang gagal.

## 3. Stack dan Versi

- PHP 8.3, Laravel 12, MySQL 8 / MariaDB 10.
- Autentikasi: Laravel Fortify (jangan ganti ke paket lain).
- Otorisasi: spatie/laravel-permission dengan **teams aktif** (`team_id = tenant_id`).
- Spatie Settings, Activitylog, Backup tetap dipakai sesuai boilerplate.
- Tailwind CSS v4, Blade, Alpine.js. Bundler: Vite.
- Builder: GrapesJS (dipasang lewat npm, di-bundle Vite).
- Excel: Maatwebsite Excel. PDF: DomPDF. Penyimpanan: R2/S3 lewat `MediaService`.
- Test: PHPUnit 11 (Feature test untuk perilaku, Unit test untuk logika murni).
- Jangan menambah dependensi baru tanpa alasan tertulis di laporan. Utamakan paket yang aktif dirawat dan berlisensi permisif.

## 4. Struktur dan Penamaan

- Rute: `routes/web.php` (/admin, staf platform), `routes/app.php` (/app, panel tenant), `routes/api.php` (/api/public, endpoint publik).
- Controller: `Admin/`, `App/`, `Api/`. Controller tipis: validasi di FormRequest, logika di Service atau Action.
- Service di `app/Services`, Action satu tujuan di `app/Actions`, Enum di `app/Enums`.
- Kode, nama tabel, kolom, rute, dan class memakai bahasa Inggris. Komentar, pesan commit, dan teks antarmuka memakai bahasa Indonesia (teks lewat file lang, bukan hardcode).
- Tabel jamak snake\_case (`event_sessions`), model tunggal PascalCase (`EventSession`).
- Status memakai Enum (backed string), bukan string bebas.

## 5. Multi-Tenant (Wajib)

- Semua model milik tenant memakai trait `BelongsToTenant` (global scope dan pengisian `tenant_id` otomatis).
- Model platform (Article, Category, Menu, Lead, Template milik platform) **tidak** memakai trait tersebut.
- Tenant aktif ditentukan middleware `SetTenantContext`. Jangan pernah mengambil tenant dari input request tanpa verifikasi keanggotaan.
- Jangan memakai `withoutGlobalScopes()` kecuali di kode admin platform, dan beri komentar alasannya.
- Query mentah, job, dan command wajib memperhatikan `tenant_id` secara eksplisit.
- Setiap fitur baru wajib punya test isolasi: user tenant A tidak bisa melihat, mengubah, atau menghapus data tenant B (cek lewat UI route, API, dan URL langsung/IDOR).
- Activity log menyimpan `tenant_id` pada properties.

## 6. Keamanan (Wajib)

- Otorisasi dua lapis: middleware di rute **dan** Policy/FormRequest di controller.
- Validasi semua input lewat FormRequest. Jangan percaya data dari klien, termasuk `tenant_id`, `user_id`, harga, dan status.
- **HTML/CSS dari GrapesJS harus disanitasi di server** (allowlist tag, atribut, dan properti CSS). Tolak `<script>`, `<iframe>` yang tidak diizinkan, atribut `on*`, URL `javascript:` dan `data:` yang berbahaya, serta `@import` dan `expression()`. Sanitasi dilakukan saat simpan dan saat render.
- SVG selalu melewati sanitizer di `MediaService`.
- Ekspor dan import spreadsheet memakai proteksi CSV formula injection bawaan boilerplate.
- Endpoint publik (RSVP, ucapan, kode tamu) wajib punya rate limit, validasi ketat, dan tidak membocorkan data tamu lain.
- Kode tamu dibuat dengan `Str::random` atau UUID, tidak berurutan.
- Webhook pembayaran: verifikasi tanda tangan, idempoten (aman diproses berulang).
- Header keamanan dan CSP pada halaman undangan publik.
- Rahasia hanya dari `.env`. Jangan menulis kunci, token, atau kredensial ke kode, log, maupun commit. Jangan mencetak data tamu ke log.

## 7. Database dan Migrasi

- Satu migrasi satu tujuan. Jangan mengubah migrasi lama yang sudah dijalankan. Buat migrasi baru.
- Foreign key dengan aksi hapus yang jelas, index pada `tenant_id`, kolom pencarian, dan `slug`.
- Slug event dan undangan unik **global** (unique index).
- Gunakan soft delete pada entitas utama (events, guests, invitations).
- Seeder idempoten dan hanya untuk data awal (role, permission, paket contoh), bukan data demo di produksi.
- Migrasi harus bisa dijalankan dari database kosong (`migrate:fresh --seed`) tanpa galat.

## 8. Template dan GrapesJS

- Template + data = undangan. Template tidak boleh berisi data pelanggan. Gunakan token `{{path.ke.data}}`.
- Blok dinamis (RSVP, buku tamu, countdown, amplop, peta, musik) adalah custom component. Logikanya ada di Blade component dan Alpine, bukan di HTML hasil editor.
- Layout flow (flex/stack). Jangan mengaktifkan posisi absolut bebas. Viewport mobile jadi default editor.
- Template yang sudah dipakai tidak boleh diubah di tempat. Edit menghasilkan `template_versions` baru.
- `fields` diturunkan otomatis dari token yang dipakai. Jangan membuat form manual per template.
- Aset dari Asset Manager hanya lewat `MediaService`.

## 9. Frontend

- Mobile-first. Uji di lebar 360 px dan 390 px sebelum desktop.
- Gunakan komponen Blade yang sudah ada (`x-card`, `x-button`, `x-form`, `x-media-picker`) sebelum membuat yang baru.
- Tailwind v4 saja. Tanpa CSS inline kecuali nilai dinamis dari template.
- Gambar WebP, lazy loading, ukuran eksplisit untuk mencegah layout shift.
- Hindari jQuery dan pustaka UI berat. Alpine cukup untuk interaksi.

## 10. Queue dan Performa

- Pekerjaan berat (import CSV, blast, generate PDF, konversi gambar) lewat queue dengan job idempoten, retry terbatas, dan log kegagalan.
- Hindari query N+1 (gunakan eager loading) dan pagination pada daftar besar. Gunakan `chunk` atau `lazy` untuk data ribuan baris.
- Halaman undangan publik: cache HTML per undangan, invalidasi saat data atau template berubah.

## 11. Testing

- Setiap fitur baru: minimal satu Feature test jalur sukses, satu jalur gagal/validasi, dan satu test isolasi tenant.
- Test wajib untuk: sanitasi template, kuota paket, import CSV, RSVP publik, webhook pembayaran.
- Jangan menghapus atau melemahkan test yang gagal. Perbaiki penyebabnya atau laporkan.
- Perintah standar: `php artisan test`, lalu linter (Pint) dan build aset (`npm run build`).

## 12. Git dan Commit

- Satu branch per prompt: `feat/<fase>-<ringkas>`, mis. `feat/f1-tenant-foundation`.
- Pesan commit gaya Conventional Commits berbahasa Indonesia, mis. `feat(tenant): tambah trait BelongsToTenant`.
- Jangan commit `.env`, kunci, dump database, atau data pelanggan.
- Jangan melakukan force push atau menulis ulang riwayat.

## 13. Larangan

- Jangan menambah Next.js, backend Node/Express, atau layanan lain di luar Laravel.
- Jangan menonaktifkan Fortify, 2FA, rate limit, CSRF, atau CSP demi kemudahan.
- Jangan menyimpan HTML mentah dari pengguna tanpa sanitasi.
- Jangan mengubah perilaku inti boilerplate (auth, RBAC, media, backup) tanpa menjelaskannya di laporan.
- Jangan menulis data tenant ke `storage` yang bisa diakses publik tanpa pemeriksaan kepemilikan.
- Jangan menyimpan data kartu atau menangani kredensial pembayaran. Gunakan halaman gateway.
- Jangan menentukan harga, kuota, atau kebijakan retensi sendiri. Ambil dari `plans` dan pengaturan.

## 14. Definisi Selesai

Sebuah tugas selesai jika semua poin berikut terpenuhi:

- Kriteria penerimaan di prompt terpenuhi.
- `php artisan test` hijau, Pint bersih, `npm run build` sukses.
- Test isolasi tenant ada dan lulus untuk fitur yang menyentuh data tenant.
- Tidak ada rahasia atau data nyata di kode.
- README atau catatan arsitektur diperbarui jika ada keputusan baru.

## 15. Format Laporan Akhir Agent

Setelah selesai, tulis laporan singkat:

1. **Ringkasan**: apa yang dibuat dalam 2–3 kalimat.
2. **File yang diubah**: daftar dengan satu baris alasan per file.
3. **Cara menguji**: perintah dan langkah manual.
4. **Hasil test**: lulus/gagal dengan angka.
5. **Keputusan dan asumsi**: hal yang kamu putuskan sendiri.
6. **Pertanyaan terbuka dan risiko**: yang perlu dikonfirmasi pemilik proyek.
