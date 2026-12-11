# Checklist Rilis Produksi

Gunakan daftar periksa ini sebelum menandai rilis baru atau melakukan deploy ke server produksi.

---

## 1. Kualitas Kode & Pengujian Otomatis

- [ ] Seluruh unit & feature test lulus (`php artisan test`).
- [ ] Formatting kode bersih (`php vendor/bin/pint --test`).
- [ ] Build aset frontend sukses tanpa error (`npm run build`).
- [ ] Uji benchmark performa lulus tanpa lonjakan query N+1 (`php scripts/load-test.php`).

## 2. Konfigurasi Lingkungan & Keamanan

- [ ] `APP_ENV=production` dan `APP_DEBUG=false`.
- [ ] `APP_KEY` unik dan tidak dibagikan ke repositori.
- [ ] Kata sandi akun bawaan `admin@example.com` telah diganti dan **2FA** diaktifkan.
- [ ] Kredensial **Midtrans Production** (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=true`) terpasang dan URL webhook `/api/public/webhooks/midtrans` aktif.
- [ ] Jika menggunakan **Cloudflare R2**, kredensial `CLOUDFLARE_R2_*` terverifikasi dan bucket dapat diakses.
- [ ] Header keamanan (`Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) terkonfirmasi aktif pada respons undangan publik.

## 3. Database & Seeder

- [ ] Backup database produksi diambil sebelum deploy.
- [ ] Migrasi berjalan bersih (`php artisan migrate --force`).
- [ ] Seeder wajib idempoten (`RolePermissionSeeder`, `PlanSeeder`, `MenuSeeder`) sudah dijalankan.
- [ ] Paket contoh (`starter-free`, `personal`, `wo-pro`) dan harganya sudah diverifikasi atau disesuaikan di `/admin/plans`.

## 4. Layanan Latar Belakang & Smoke Test

- [ ] Cron `php artisan schedule:run` aktif berjalan tiap menit (termasuk `events:process-retention` harian).
- [ ] Supervisor / queue worker `php artisan queue:work` aktif berjalan untuk import tamu & notifikasi.
- [ ] Smoke test manual:
  - [ ] Endpoint kesehatan `/up` mengembalikan HTTP `200`.
  - [ ] Registrasi akun baru (`/register`), pembuatan acara & sesi, kustomisasi template, dan terbit undangan di `/app` berjalan lancar.
  - [ ] Halaman undangan publik `/{slug}?to={kode}` tampil baik di viewport `360px` & `390px`, serta halaman `public.unavailable` tampil untuk undangan yang ditarik/kedaluwarsa.
  - [ ] Pengiriman RSVP, ucapan (masuk `pending`), dan moderasi di `/app` berfungsi.
  - [ ] Checkout Midtrans dan unduh **Invoice PDF** di `/app/billing` berfungsi.
