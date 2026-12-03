# Dokumentasi TIKETIN

Dokumentasi teknis dan panduan penggunaan. Untuk ringkasan & instalasi cepat lihat [README](../README.md); untuk laporan akademik lihat [LAPORAN.md](LAPORAN.md).

**Daftar isi**
1. [Arsitektur](#1-arsitektur)
2. [Teknologi](#2-teknologi)
3. [Database & ERD](#3-database--erd)
4. [Peran & hak akses](#4-peran--hak-akses)
5. [Panduan pengguna (dengan screenshot)](#5-panduan-pengguna)
6. [Routing & endpoint](#6-routing--endpoint)
7. [Aturan bisnis & logika sistem](#7-aturan-bisnis--logika-sistem)
8. [Keamanan](#8-keamanan)
9. [Pengujian](#9-pengujian)
10. [Deployment & operasional](#10-deployment--operasional)
11. [Konfigurasi](#11-konfigurasi)

---

## 1. Arsitektur

Client-server dengan pola **MVC CodeIgniter 4** ditambah **Service Layer** untuk logika bisnis (sesuai PRD §7).

```mermaid
flowchart TB
  subgraph Client
    C[Customer] --- A[Admin] --- O[Organizer] --- T[Ticket Officer]
  end
  Client --> P[Presentation: HTML5 · CSS3 · Bootstrap 5 · JS]
  P --> F[Filters: Auth · Role · CSRF]
  F --> K[Controllers]
  K --> S[Services: Booking · Payment · Ticket · QRCode · Checkin · Report]
  S --> M[Models]
  M --> D[(MySQL / MariaDB)]
  S --> X[Dompdf · PhpSpreadsheet · Endroid QR]
  PG[Payment Gateway] -- webhook + signature --> K
```

Prinsip: **Controller tipis** (request/response), **Service** memegang transaksi, stok, pembayaran, penerbitan tiket, dan validasi QR; **Model** hanya akses data.

## 2. Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | CodeIgniter 4.7, PHP 8.4 |
| Database | MySQL 8 / MariaDB 10.4+ |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons, font Poppins |
| Tabel & grafik | DataTables, Chart.js |
| QR Code | `endroid/qr-code` (generate), `html5-qrcode` (scan kamera) |
| PDF / Excel | `dompdf/dompdf`, `phpoffice/phpspreadsheet` |
| Testing | PHPUnit 10 |

## 3. Database & ERD

13 tabel sesuai PRD §8. Foreign key menjaga integritas, unique index pada `email`, `booking_code`, `ticket_code`, `qr_token`, `payment_reference`, `gateway_event_id`. Soft delete pada `users`, `event_categories`, `events`, `ticket_categories`.

```mermaid
erDiagram
  ROLES ||--o{ USERS : has
  USERS ||--o{ EVENTS : "organizer"
  EVENT_CATEGORIES ||--o{ EVENTS : groups
  EVENTS ||--o{ TICKET_CATEGORIES : offers
  USERS ||--o{ BOOKINGS : places
  EVENTS ||--o{ BOOKINGS : receives
  BOOKINGS ||--o{ BOOKING_ITEMS : contains
  TICKET_CATEGORIES ||--o{ BOOKING_ITEMS : "snapshot harga"
  BOOKINGS ||--o{ PAYMENTS : "percobaan bayar"
  PAYMENTS ||--o{ PAYMENT_LOGS : "callback"
  BOOKING_ITEMS ||--o{ E_TICKETS : issues
  E_TICKETS ||--o{ CHECK_INS : validated
  USERS ||--o{ CHECK_INS : "officer"
  USERS ||--o{ ACTIVITY_LOGS : performs
  EVENTS ||--o{ EVENT_OFFICERS : assigns
  USERS ||--o{ EVENT_OFFICERS : "officer"
```

| Tabel | Fungsi | Catatan |
|---|---|---|
| `roles` | admin, organizer, officer, customer | |
| `users` | akun | + `reset_token`, `reset_expires` (reset password) |
| `event_categories` | kategori acara | |
| `events` | acara | status `draft / pending / published / archived`; `slug` unik |
| `ticket_categories` | jenis tiket | `quota`, `reserved_qty`, `sold_qty`, `max_per_order`, periode jual |
| `bookings` | pemesanan | `booking_code` unik, `expired_at`, + `buyer_*` |
| `booking_items` | detail tiket | `unit_price` = snapshot harga, + `attendees` (JSON nama peserta) |
| `payments` | percobaan bayar | + `payment_code` (nomor VA/QRIS) |
| `e_tickets` | tiket elektronik | `ticket_code`, `qr_token` unik, status `Valid/Used/Cancelled` |
| `check_ins` | log validasi | `Success`, `Duplicate`, `WrongEvent`, `Unpaid`, `Cancelled` |
| `payment_logs` | log callback | `gateway_event_id` unik → idempotency |
| `activity_logs` | audit | login, CRUD, pembayaran, check-in |
| `event_officers` | penugasan petugas | |

Stok: **`Available = Quota − Reserved − Sold`**.

## 4. Peran & hak akses

| Fitur | Admin | Organizer | Officer | Customer |
|---|:-:|:-:|:-:|:-:|
| Dashboard | ✔ | ✔ | ✔ | ✔ |
| Kelola pengguna | ✔ | – | – | – |
| Kelola acara / tiket | ✔ | ✔* | – | – |
| Pemesanan | ✔ | ✔* | – | ✔ |
| Verifikasi pembayaran | ✔ | ✔* | – | – |
| Validasi QR | ✔ | ✔* | ✔* | – |
| Laporan | ✔ | ✔* | – | riwayat sendiri |

\* hanya acara yang dimiliki (organizer) atau ditugaskan (officer). Diterapkan oleh `RoleFilter` (per route) dan `AdminController::scopeOrganizer()/eventOrFail()` (kepemilikan data).

## 5. Panduan Pengguna

### 5.1 Halaman publik

**Landing page** — hero, pencarian, kategori, event populer & terbaru, alur pemesanan.

![Landing page](screenshots/01-landing-page.png)

**Daftar event** — filter kategori, tanggal, urutan (tanggal / harga / terbaru), paginasi.

![Daftar event](screenshots/02-daftar-event.png)

**Detail event** — poster, jadwal, lokasi, deskripsi, kategori tiket dengan harga & sisa stok.

![Detail event](screenshots/03-detail-event.png)

**Login & registrasi** — validasi di sisi server, pembatasan percobaan login (5× / 60 detik), lupa password.

| Login | Registrasi |
|---|---|
| ![Login](screenshots/04-login.png) | ![Registrasi](screenshots/05-register.png) |

**Cara beli** — panduan 7 langkah.

![Cara beli](screenshots/06-cara-beli.png)

### 5.2 Customer — dari pemesanan sampai e-ticket

Alur mengikuti diagram *Alur Customer* pada PRD:

```mermaid
flowchart LR
  A[1 Cari event] --> B[2 Pilih tiket] --> C[3 Checkout] --> D[4 Pembayaran] --> E[5 Verifikasi] --> F[6 E-ticket QR]
```

**Dashboard customer**

![Dashboard customer](screenshots/07-customer-dashboard.png)

**1. Pilih tiket** — pilih kategori dan jumlah; subtotal dihitung langsung. Jumlah dibatasi `max_per_order` dan sisa stok.

![Pilih tiket](screenshots/08-pilih-tiket.png)

**2. Checkout** — isi data pemesan & nama tiap peserta; ringkasan biaya (subtotal + biaya admin − diskon = total).

![Checkout](screenshots/09-checkout.png)

**3. Booking dibuat** — stok **direservasi** dan batas waktu bayar berjalan (default 15 menit, ada hitung mundur). Pilih metode pembayaran.

![Booking menunggu bayar](screenshots/10-booking-menunggu-bayar.png)

**4. Pembayaran (sandbox gateway)** — menampilkan nomor VA / QRIS / e-wallet / rekening. Tombol simulasi mengirim callback bertanda tangan ke sistem, persis seperti gateway sungguhan.

![Pembayaran sandbox](screenshots/11-pembayaran-sandbox.png)

**5. Pembayaran terverifikasi** — status booking `Paid`, tiket terbit otomatis; tersedia unduh PDF, kirim email, dan bukti transaksi.

![Booking lunas](screenshots/12-booking-lunas.png)

**6. E-ticket** — setiap tiket punya QR unik, nama peserta, kode tiket, status.

![E-ticket](screenshots/13-eticket-qr.png)

**Riwayat pesanan** — filter berdasarkan status.

![Riwayat pesanan](screenshots/14-riwayat-pesanan.png)

### 5.3 Ticket Officer — validasi QR

Officer hanya melihat acara yang ditugaskan.

![Dashboard officer](screenshots/15-officer-dashboard.png)

**Scan berhasil** — kamera (`html5-qrcode`) atau input token manual; sistem mengubah tiket menjadi `Used` dan mencatat petugas, acara, waktu. Rekap kehadiran ter-update.

![Check-in sukses](screenshots/16-checkin-sukses.png)

**Tiket yang sudah dipakai ditolak** (juga: token palsu, tiket acara lain, belum dibayar, dibatalkan).

![Check-in ditolak](screenshots/17-checkin-ditolak-ganda.png)

### 5.4 Admin & Organizer

**Dashboard** — total acara, tiket terjual/tersedia, transaksi, pendapatan, check-in, grafik penjualan 14 hari (Chart.js), transaksi terbaru, acara populer. Organizer melihat data acaranya saja.

| Admin | Organizer |
|---|---|
| ![Dashboard admin](screenshots/18-admin-dashboard.png) | ![Dashboard organizer](screenshots/31-organizer-dashboard.png) |

**Data users** (admin) — CRUD, ubah role, aktif/nonaktifkan akun, pencarian & filter.

![Users](screenshots/19-admin-users.png)

**Kategori acara** (admin)

![Kategori acara](screenshots/20-admin-kategori-event.png)

**Events** — daftar, cari, filter status; tambah/ubah/arsipkan; upload poster (MIME divalidasi, nama acak, maks 2 MB). Acara yang punya transaksi **diarsipkan**, tidak dihapus.

![Events](screenshots/21-admin-events.png)

**Form event** — data acara, status publikasi (draft/published/archived; *pending* bila persetujuan admin aktif), penugasan petugas.

![Form event](screenshots/22-admin-form-event.png)

**Kategori tiket** — harga, kuota, maks beli per pesanan, periode penjualan, status. Kuota tidak boleh di bawah terjual+reserved; tiket yang sudah laku hanya dinonaktifkan.

![Kategori tiket](screenshots/23-admin-kategori-tiket.png)

**Bookings, Payments, E-Tickets** — pemantauan transaksi; konfirmasi manual untuk pembayaran *Pending*; pembatalan tiket (mis. refund).

| Bookings | Payments | E-Tickets |
|---|---|---|
| ![Bookings](screenshots/24-admin-bookings.png) | ![Payments](screenshots/25-admin-payments.png) | ![E-Tickets](screenshots/26-admin-etickets.png) |

**Laporan** — 7 jenis, filter acara & periode, tampil di web atau unduh **PDF / Excel**.

| Menu laporan | Contoh: Penjualan Tiket |
|---|---|
| ![Laporan](screenshots/27-admin-laporan.png) | ![Laporan penjualan](screenshots/28-admin-laporan-penjualan.png) |

Jenis laporan: daftar acara, penjualan tiket, transaksi pembayaran, pendapatan per acara, penjualan per kategori tiket, daftar peserta, kehadiran peserta.

**Pengaturan & Activity log** (admin) — nama aplikasi, email kontak, biaya admin, batas waktu bayar, persetujuan acara; audit aktivitas.

| Pengaturan | Activity log |
|---|---|
| ![Pengaturan](screenshots/29-admin-pengaturan.png) | ![Activity log](screenshots/30-admin-activity-log.png) |

## 6. Routing & endpoint

Lihat `app/Config/Routes.php` atau jalankan `php spark routes`.

| Area | Method & path | Fungsi |
|---|---|---|
| Publik | `GET /`, `/events`, `/events/{slug}`, `/cara-beli`, `/bantuan` | beranda, daftar, detail |
| Auth | `GET /login`, `/register`, `/forgot-password`, `/reset-password/{token}`; `POST /auth/login`, `/auth/register`, `/auth/forgot`, `/auth/reset`, `/logout` | autentikasi |
| Customer | `GET /customer/dashboard`, `/customer/checkout/{slug}`, `/customer/bookings[/{code}]`, `/customer/tickets`, `/customer/tickets/{code}/pdf`, `/customer/profile` | |
| | `POST /customer/bookings`, `/customer/bookings/{code}/cancel`, `/customer/payments`, `/customer/payments/{ref}/simulate` | membuat booking & pembayaran |
| Webhook | `POST /webhooks/payment` | callback gateway (tanpa sesi & CSRF, wajib `X-Signature`) |
| Admin | `GET /admin/dashboard`, `/admin/users`, `/admin/events`, `/admin/bookings`, `/admin/payments`, `/admin/e-tickets`, `/admin/checkin`, `/admin/reports`, `/admin/settings` | portal pengelola |
| | `POST /admin/events`, `PUT/POST /admin/events/{id}`, `DELETE/POST /admin/events/{id}/delete` | CRUD acara |
| | `POST /admin/checkin/validate` | validasi QR (JSON) |
| | `GET /admin/reports/export/{type}/{pdf\|xlsx\|view}` | laporan |

Form HTML hanya mendukung GET/POST, sehingga route update/hapus menerima `POST` sebagai padanan `PUT/DELETE`.

### Contoh webhook

```bash
BODY='{"gateway_event_id":"EVT-1","payment_reference":"PAY-261203-XXXX","status":"paid","amount":505000}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$TIKETIN_WEBHOOK_SECRET" | sed 's/.* //')
curl -X POST http://localhost:8081/webhooks/payment -H "X-Signature: $SIG" -d "$BODY"
```

| Respons | Arti |
|---|---|
| `200 OK` | diproses / event duplikat diabaikan / status sudah final |
| `401` | signature tidak valid (tetap dicatat di `payment_logs`) |
| `404` | referensi pembayaran tidak ditemukan |
| `422` | nominal tidak cocok dengan tagihan |

## 7. Aturan bisnis & logika sistem

**Harga** — `Total = (Harga × Qty) + Biaya Admin − Diskon`. Contoh PRD: VIP Rp250.000 × 2 + Rp5.000 = **Rp505.000**. Harga disalin ke `booking_items.unit_price` (snapshot).

**Booking** (`BookingService::create`) — dalam satu transaksi DB: kunci baris kategori tiket (`SELECT … FOR UPDATE`, urut id → tanpa deadlock), cek status/periode/batas per pesanan/stok, tambah `reserved_qty`, simpan booking + item. Gagal → rollback penuh.

**Kedaluwarsa** — booking `Pending` melewati `expired_at` → `Expired`, `reserved_qty` dikembalikan, pembayaran *Pending* → `Expired`. Dipicu saat halaman booking dibuka dan oleh `php spark tiketin:expire`.

**Pembayaran sukses** (`PaymentService::handleCallback`) — verifikasi signature → cek idempotency (`gateway_event_id` unik) → kunci payment & booking → cocokkan nominal → pastikan transisi sah (hanya dari `Pending`) → `reserved → sold` → booking `Paid` → terbitkan e-ticket (satu per qty, token QR acak 48 heks) → email (opsional). Booking yang kedaluwarsa/dibatalkan ikut menandai pembayaran *Pending*-nya menjadi `Expired`/`Failed`, sehingga callback `paid` yang datang terlambat diabaikan (status sudah final) dan perlu ditangani manual (refund).

**Status**

| Booking | Pembayaran | Tiket |
|---|---|---|
| Pending → Paid / Expired / Cancelled / Refunded | Pending → Paid / Failed / Expired / Refunded | Valid → Used / Cancelled |

**Check-in** (`CheckinService::validate`) — kunci baris tiket, lalu periksa berurutan: token dikenal → acara cocok → booking `Paid` → tidak `Cancelled` → belum `Used`; update `UPDATE … WHERE status='Valid'` dan cek `affectedRows = 1` agar dua petugas tidak bisa memvalidasi bersamaan. Setiap percobaan dicatat di `check_ins`.

## 8. Keamanan

| Ancaman | Penanganan |
|---|---|
| Akses tak sah | `AuthFilter`, `RoleFilter`, pembatasan kepemilikan data per organizer/officer/customer |
| CSRF | filter `csrf` global (kecuali `webhooks/*`); token diperbarui pada respons JSON scanner |
| SQL injection | Query Builder / query ber-parameter |
| XSS | seluruh output di-escape `esc()` |
| Password | `password_hash()` (bcrypt), minimal 8 karakter |
| Brute force login | 5 percobaan gagal → blokir 60 detik |
| Reset password | token acak 256-bit disimpan sebagai hash SHA-256, kedaluwarsa 1 jam, respons tidak membocorkan keberadaan email |
| Upload | validasi `is_image` + `mime_in`, maks 2 MB, nama acak, folder khusus poster |
| Overselling | transaksi + row lock + hitung `Quota − Reserved − Sold` |
| Tiket ganda | token QR acak unik, check-in atomik |
| Webhook palsu / replay | HMAC-SHA256 (`hash_equals`), idempotency `gateway_event_id`, cek nominal |
| Audit | `activity_logs`, `payment_logs`, `check_ins` |

Produksi: HTTPS wajib, `CI_ENVIRONMENT=production`, ganti `tiketin.webhookSecret`, jangan commit `.env`.

## 9. Pengujian

```bash
vendor/bin/phpunit --no-coverage
```

Hasil: **OK (14 tests, 36 assertions)**.

| Berkas | Cakupan |
|---|---|
| `tests/unit/TiketinUnitTest.php` | rumus stok, status penjualan (stok/periode), perhitungan harga PRD, determinisme signature |
| `tests/database/FlowTest.php` (DB `tiketin_test`) | reservasi stok & anti-overselling, booking kedaluwarsa melepas stok, callback → tiket terbit sekali & idempoten, signature salah (401) & nominal salah (422) ditolak, check-in hanya sekali |

Uji manual end-to-end (curl + browser headless) — semua lulus:

| # | Skenario UAT (PRD §12.3) | Hasil |
|---|---|---|
| 1–2 | Registrasi & login | akun dibuat, masuk dashboard sesuai role |
| 3 | Admin menambah acara | tersimpan, tampil di daftar |
| 4 | Customer memesan | booking terbentuk, stok direservasi |
| 5 | Customer membayar | `Paid` setelah callback terverifikasi |
| 6 | Pembayaran kedaluwarsa | `Expired`, stok dilepas |
| 7 | Sistem membuat e-ticket | QR tersedia & PDF valid |
| 8 | Officer scan tiket valid | check-in berhasil |
| 9 | Officer scan tiket terpakai | ditolak (`Duplicate` tercatat) |
| 10 | Admin cetak laporan | PDF & Excel terunduh |

Tambahan: tiket acara lain ditolak (`WrongEvent`), token palsu ditolak, officer diblokir dari `/admin/users`, pembelian melebihi batas per pesanan / stok ditolak.

> Belum diuji: scan memakai kamera perangkat sungguhan, integrasi gateway nyata, pengiriman email SMTP, uji beban.

## 10. Deployment & operasional

1. Server: Ubuntu LTS + Apache/Nginx, PHP ≥ 8.2, MySQL/MariaDB. Arahkan *document root* ke folder `public/`.
2. `composer install --no-dev --optimize-autoloader`, salin `.env.example` → `.env`, set `CI_ENVIRONMENT=production`, `app.baseURL` (https), kredensial DB, `tiketin.webhookSecret`.
3. `php spark migrate` (dan seed awal bila perlu; **ganti password akun demo**).
4. Pastikan `writable/` dan `public/uploads/posters/` dapat ditulis web server.
5. Jadwalkan `php spark tiketin:expire` tiap menit (cron / Task Scheduler) dan backup database terjadwal.
6. Daftarkan URL webhook `https://domain/webhooks/payment` pada gateway.

## 11. Konfigurasi

| Lokasi | Kunci | Fungsi |
|---|---|---|
| `.env` | `app.baseURL`, `database.default.*` | URL & database |
| `.env` | `tiketin.webhookSecret` | secret signature webhook |
| `.env` | `tiketin.sendEmail` | aktifkan email (butuh `email.*`) |
| `/admin/settings` (`writable/settings.json`) | `app_name`, `contact_email` | identitas |
| | `admin_fee` | biaya admin per transaksi |
| | `payment_expiry_minutes` | batas waktu pembayaran (default 15) |
| | `require_approval` | acara organizer perlu persetujuan admin |
