# Kontrak API Publik Undangan (Target Implementasi: P4.3)

Dokumen ini mendefinisikan kontrak endpoint publik pada `routes/api.php` (`/api/public`) yang digunakan oleh komponen Blade/Alpine (`<x-invitation.rsvp>`, `<x-invitation.wishes>`) dan halaman undangan publik (`domain/{slug}?to={kode}`).

Seluruh endpoint publik **wajib** dilindungi rate limit dan validasi ketat tanpa membocorkan data tamu lain.

---

## 1. Kirim RSVP Tamu

- **Method & URL**: `POST /api/public/invitations/{slug}/rsvp`
- **Middleware**: `throttle:public-rsvp`
- **Request Body (`application/json`)**:
  ```json
  {
    "guest_code": "AbCd1234Ef",
    "guest_name": "Bapak Andi",
    "status": "attending",
    "pax": 2,
    "session_ids": [1, 2],
    "note": "InsyaAllah hadir tepat waktu."
  }
  ```
- **Aturan Validasi**:
  - `guest_code`: `nullable|string|max:32` (jika diisi, dicocokkan ke tamu pada undangan/acara terkait).
  - `guest_name`: `required|string|max:255`
  - `status`: `required|in:attending,declined,maybe`
  - `pax`: `required_unless:status,declined|integer|min:1|max:20`
  - `session_ids`: `nullable|array` (setiap item harus milik `event_id` undangan tersebut)
  - `note`: `nullable|string|max:500`
- **Response `201 Created`**:
  ```json
  {
    "status": "ok",
    "message": "Terima kasih, konfirmasi kehadiran Anda telah tersimpan.",
    "rsvp": {
      "id": 12,
      "status": "attending",
      "pax": 2
    }
  }
  ```
- **Response Error**: `422 Unprocessable Entity` (validasi), `404 Not Found` (undangan tidak terbit/kedaluwarsa), `429 Too Many Requests` (rate limit).

---

## 2. Daftar Ucapan Buku Tamu (Terverifikasi)

- **Method & URL**: `GET /api/public/invitations/{slug}/wishes?page=1&per_page=10`
- **Middleware**: `throttle:public-read`
- **Catatan**: Hanya mengembalikan ucapan dengan status `approved` (tidak mengembalikan `pending` atau `rejected`, dan tidak menyertakan nomor telepon/email tamu).
- **Response `200 OK`**:
  ```json
  {
    "data": [
      {
        "id": 5,
        "author_name": "Keluarga Besar Hendra",
        "message": "Selamat menempuh hidup baru.",
        "created_at_human": "1 jam lalu"
      }
    ],
    "current_page": 1,
    "last_page": 3
  }
  ```

---

## 3. Kirim Ucapan Buku Tamu

- **Method & URL**: `POST /api/public/invitations/{slug}/wishes`
- **Middleware**: `throttle:public-wishes`
- **Request Body (`application/json`)**:
  ```json
  {
    "guest_code": "AbCd1234Ef",
    "author_name": "Siti Aminah",
    "message": "Semoga sakinah mawaddah warahmah."
  }
  ```
- **Aturan Validasi**:
  - `guest_code`: `nullable|string|max:32`
  - `author_name`: `required|string|max:120`
  - `message`: `required|string|max:500`
- **Perilaku Moderasi**: Ucapan baru otomatis berstatus `pending` dan baru tampil publik setelah disetujui pemilik acara di panel `/app`.
- **Response `201 Created`**:
  ```json
  {
    "status": "ok",
    "message": "Ucapan Anda telah diterima dan menunggu moderasi."
  }
  ```
- **Response Error**: `422 Unprocessable Entity`, `404 Not Found`, `429 Too Many Requests`.

---

## 4. Kontrak Data Komponen Statis / Konfigurasi Undangan

- **Amplop Digital (`<x-invitation.gift>`)**: Menerima daftar `gift_accounts` (`id`, `type`: `bank`|`ewallet`|`qris`, `provider`, `account_number`, `account_name`, `qris_image_url`).
- **Peta (`<x-invitation.map>`)**: Menerima `venue_name`, `address`, `lat`, `lng`, `zoom`, dan `google_maps_url` dari sesi utama acara.
- **Musik Latar (`<x-invitation.music>`)**: Menerima `title`, `src` (URL audio dari `music_tracks` atau unggahan media tenant), `autoplay`, dan `loop`; otomatis memicu `play()` saat event `invitation-opened` dipancarkan oleh `<x-invitation.cover>`.
