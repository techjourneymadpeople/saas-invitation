# Panduan Onboarding Pelanggan

Panduan ringkas bagi pelanggan (pasangan atau Wedding Organizer/Event Organizer) untuk membuat hingga menerbitkan undangan digital di panel `/app`.

---

## Langkah 1 — Pendaftaran Akun

1. Buka `/register`, isi **Nama**, **Email**, **Nomor Telepon**, dan **Kata Sandi**.
2. Setelah mendaftar, sistem otomatis membuatkan workspace tenant personal beserta akses pemilik (`tenant-owner`), dan mengarahkan Anda ke `/app/dashboard`.

---

## Langkah 2 — Membuat Acara & Sesi

1. Buka menu **Acara** (`/app/events`) lalu klik **Buat Acara**.
2. Isi nama acara, jenis acara (Pernikahan, Khitan, dll.), slug unik, zona waktu, dan tanggal mulai/selesai.
3. Pada halaman detail acara (`/app/events/{event}`), tambahkan minimal **1 Sesi Acara** (misalnya *Akad Nikah* atau *Resepsi*) lengkap dengan nama tempat, waktu, dan koordinat/tautan lokasi.

---

## Langkah 3 — Memilih Template & Mengisi Data Undangan

1. Klik **Desain & Isi Undangan** (`/app/events/{event}/invitation/customize`).
2. **Pilih Template** yang tersedia sesuai paket Anda (template berlabel *Premium* memerlukan paket berbayar).
3. Isi formulir data undangan yang muncul otomatis sesuai kolom template (nama mempelai, sambutan, foto, dll.).
4. Pilih **Musik Latar** dari pustaka platform atau unggah berkas audio MP3/WAV/M4A/OGG Anda sendiri.
5. Klik **Pratinjau Data Asli** untuk memeriksa tampilan undangan di ukuran layar HP (`360px` dan `390px`).

---

## Langkah 4 — Mengelola & Mengimport Tamu

1. Buka **Kelola Tamu** (`/app/events/{event}/guests`).
2. Tambahkan **Kategori Tamu** (VIP, Keluarga, Teman) dan daftar tamu secara manual atau melalui **Import CSV/XLSX** (`/guests/import`):
   - Unggah berkas CSV/XLSX, periksa pratinjau baris dan potensi duplikat, lalu klik **Konfirmasi Import**.
3. Salin tautan undangan personal berbentuk `https://domain-anda.com/{slug}?to={kode}` dengan tombol **Salin** untuk dibagikan ke masing-masing tamu.
4. Gunakan tombol **Ekspor Excel / PDF** kapan saja untuk mengunduh rekap daftar tamu.

---

## Langkah 5 — Amplop Digital, Moderasi & Publikasi

1. Buka **RSVP, Ucapan & Amplop** (`/app/events/{event}/interactions`):
   - Tambahkan rekening bank, e-wallet, atau gambar **QRIS** untuk amplop digital.
   - Pantau konfirmasi kehadiran (**RSVP**) yang masuk serta **Setujui / Tolak / Hapus** ucapan tamu (ucapan baru masuk dengan status *Menunggu* sebelum tampil di undangan).
2. Kembali ke halaman detail acara atau halaman kustomisasi, periksa daftar kelengkapan sebelum terbit, lalu klik **Terbitkan Undangan**.
3. Jika suatu saat undangan perlu ditarik sementara, klik **Tarik Undangan (Unpublish)** — pengunjung akan melihat halaman *Undangan Tidak Tersedia*.

---

## Langkah 6 — Langganan & Upgrade Paket (`/app/billing`)

1. Buka `/app/billing` untuk melihat paket aktif dan batas kuota saat ini (acara, tamu per acara, kapasitas media, dan akses template premium).
2. Pilih paket berbayar lalu klik **Pilih & Bayar** untuk menyelesaikan pembayaran melalui Midtrans.
3. Setelah pembayaran lunas, paket langsung aktif otomatis dan Anda dapat mengunduh **Invoice PDF** dari riwayat transaksi.
