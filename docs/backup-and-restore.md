# Prosedur Backup dan Restore

Dokumen ini menjelaskan strategi pencadangan otomatis, manual, serta langkah pemulihan (restore) untuk database dan berkas media aplikasi.

---

## 1. Komponen yang Dicadangkan

1. **Database Aplikasi** (MySQL/MariaDB): berisi data tenant, pengguna, acara, tamu, RSVP, ucapan, template, langganan, dan transaksi.
2. **Berkas Storage Lokal & Backup Zip**:
   - Arsip backup disimpan oleh `spatie/laravel-backup` pada disk `backup` (`storage/app/backup`).
   - Opsional: sinkronisasi ke **Google Drive** apabila `GOOGLE_DRIVE_*` diisi pada `.env` (dikelola melalui `/admin/backups`).
3. **Media Publik & Aset Template**:
   - Berada di **Cloudflare R2** (jika dikonfigurasi) atau `storage/app/public/media`.

---

## 2. Menjalankan Backup

### A. Lewat Panel Admin (`/admin/backups`)
1. Login sebagai `super-admin` dan buka `/admin/backups`.
2. Klik tombol buat backup baru untuk memicu pencadangan database/file, atau unduh arsip `.zip` yang sudah ada.

### B. Lewat CLI / Cron Otomatis
Tambahkan jadwal harian berikut di `routes/console.php` atau crontab server produksi:

```bash
# Backup database harian pukul 02:00
0 2 * * * cd /var/www/saas-invitation && php artisan backup:run --only-db >> /dev/null 2>&1

# Bersihkan backup lama sesuai kebijakan retensi
0 3 * * 0 cd /var/www/saas-invitation && php artisan backup:clean >> /dev/null 2>&1
```

Untuk backup manual lengkap via CLI:
```bash
php artisan backup:run
```

---

## 3. Prosedur Restore (Pemulihan Bencana)

> [!CAUTION]
> Selalu aktifkan mode maintenance sebelum menimpa database produksi agar tidak terjadi penulisan data paruh waktu.

1. **Aktifkan Mode Maintenance**:
   ```bash
   php artisan down --retry=60
   ```
2. **Siapkan Arsip Backup**:
   - Ambil berkas `.zip` terbaru dari `storage/app/backup/` (atau unduh dari Google Drive / panel `/admin/backups`).
   - Ekstrak arsip ke folder sementara:
     ```bash
     unzip backup-terbaru.zip -d /tmp/restore-backup
     ```
3. **Restore Database**:
   - Temukan berkas `.sql` di `/tmp/restore-backup/db-dumps/`.
   - Impor ke database MySQL/MariaDB:
     ```bash
     mysql -h 127.0.0.1 -u user_db -p nama_database < /tmp/restore-backup/db-dumps/mysql-nama_database.sql
     ```
4. **Restore Berkas Storage Lokal** *(jika tidak memakai R2)*:
   - Salin kembali folder `storage/app/public` dan `storage/app/private/imports` dari backup ke direktori aplikasi, lalu pastikan izin folder benar:
     ```bash
     chown -R www-data:www-data storage bootstrap/cache
     php artisan storage:link
     ```
5. **Bersihkan Cache & Aktifkan Aplikasi**:
   ```bash
   php artisan optimize:clear
   php artisan optimize
   php artisan up
   ```
6. **Verifikasi Pasca-Restore**:
   - Pastikan `/up` mengembalikan HTTP `200`.
   - Uji login `/admin` dan `/app`, buka salah satu undangan publik `/{slug}`, serta periksa histori order dan data tamu.
   - Hapus folder sementara `/tmp/restore-backup`.
