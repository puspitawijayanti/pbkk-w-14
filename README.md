# Laporan Proyek — Aplikasi Pemesanan Tiket Online **TIKETIN**

| | |
|---|---|
| **Mata kuliah** | Pemrograman Berbasis Kerangka Kerja (PBKK) — Quiz 2 |
| **Nama / NIM** | _(isi nama & NIM)_ |
| **Kelas / Dosen** | _(isi kelas & dosen pengampu)_ |
| **Tanggal** | 3 Desember 2026 |
| **Sumber kebutuhan** | `PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf` (v1.0, 2 Desember 2026) |
| **Kode sumber** | repositori ini (`README.md`, `docs/DOKUMENTASI.md`) |

---

## Abstrak

TIKETIN adalah platform pemesanan tiket berbasis web dengan arsitektur client-server (CodeIgniter 4 + MySQL) yang memungkinkan pengguna mencari acara, memilih tiket, memesan, membayar, dan memperoleh tiket elektronik ber-QR Code, sekaligus menyediakan dashboard bagi pengelola untuk acara, tiket, transaksi, pembayaran, validasi, dan laporan. Laporan ini memuat analisis kebutuhan, perancangan, implementasi, dan pengujian aplikasi. Seluruh modul MVP pada PRD telah diimplementasikan; 14 tes otomatis lulus dan sepuluh skenario UAT diuji berhasil. Payment gateway masih berupa *sandbox* internal.

## 1. Pendahuluan

### 1.1 Latar belakang
Pemesanan tiket secara konvensional memiliki kendala: transaksi manual, informasi ketersediaan tiket terbatas, pengelolaan data pemesanan sulit, dan validasi tiket di lokasi memakan waktu. Aplikasi TIKETIN dikembangkan untuk mengatasi hal tersebut dengan pemesanan, pembayaran, penerbitan e-ticket, dan validasi yang terotomatisasi.

### 1.2 Tujuan
1. Mempermudah masyarakat memperoleh tiket secara online.
2. Menyediakan informasi acara dan ketersediaan tiket yang akurat.
3. Mengotomatisasi pemesanan, pembayaran, dan penerbitan e-ticket.
4. Mengurangi tiket fisik dan risiko tiket ganda melalui validasi QR Code.
5. Mempermudah penyelenggara mengelola acara, transaksi, dan laporan penjualan.

### 1.3 Ruang lingkup
Versi awal berbasis web. Jenis tiket: seminar & workshop, konser & pertunjukan, kegiatan pendidikan, festival & pameran, kegiatan komunitas. Modul: Authentication, Event Management, Ticket Management, Booking, Payment, E-Ticket, QR Validation, Reporting. Aplikasi seluler, voucher/promo, refund otomatis, dan seating plan **tidak** termasuk (PRD §15.2).

## 2. Analisis Kebutuhan

### 2.1 Aktor
| Aktor | Tanggung jawab |
|---|---|
| Super Admin | Akses penuh: pengguna, acara, transaksi, konfigurasi, laporan |
| Event Organizer | Mengelola acara, kategori tiket, kuota, peserta, laporan miliknya |
| Ticket Officer | Memindai & memvalidasi QR, memeriksa kehadiran |
| Customer | Mencari acara, memesan, membayar, mengunduh e-ticket, melihat riwayat |

### 2.2 Kebutuhan fungsional (ringkasan; 68 FR pada PRD)
Authentication & RBAC (FR-001–007), Event (FR-008–017), Ticket (FR-018–025), Booking (FR-026–035), Payment (FR-036–044), E-Ticket (FR-045–051), QR Validation (FR-052–060), Reporting (FR-061–068). Pemenuhannya dirinci pada [Bab 6](#6-kesesuaian-dengan-prd).

### 2.3 Kebutuhan non-fungsional
Keamanan (hash password, CSRF, validasi server, SQLi/XSS, transaksi DB), keandalan, responsif desktop/tablet/mobile, arsitektur MVC CodeIgniter 4, audit aktivitas, dan target KPI (transaksi 95%, respons ≤ 3 dtk, akurasi stok 100%, e-ticket ≤ 1 menit, validasi QR ≤ 3 dtk, uptime 99%).

## 3. Perancangan

### 3.1 Arsitektur
MVC CodeIgniter 4 dengan **Service Layer** untuk logika transaksi (Booking, Payment, Ticket, QRCode, Checkin, Report). Filter `auth`/`role`/`csrf` melindungi route. Pustaka eksternal: Dompdf (PDF), PhpSpreadsheet (Excel), Endroid QR (QR Code).

```mermaid
flowchart TB
  UI[Bootstrap 5 UI] --> FL[Filters] --> CT[Controllers] --> SV[Services] --> MD[Models] --> DB[(MySQL)]
  PG[Payment Gateway] -- webhook --> CT
  SV --> LIB[Dompdf · PhpSpreadsheet · Endroid QR]
```

### 3.2 Alur bisnis (PRD §5)

```mermaid
sequenceDiagram
  actor C as Customer
  participant S as TIKETIN
  participant G as Payment Gateway
  actor O as Petugas
  C->>S: Pilih event & tiket
  S->>S: Cek stok, buat booking, reservasi stok
  C->>S: Pilih metode, buat pembayaran
  C->>G: Bayar
  G->>S: Webhook (signature)
  S->>S: Validasi, status Paid, reserved→sold, terbitkan e-ticket + QR
  S-->>C: E-ticket (web / PDF)
  O->>S: Scan QR
  S->>S: Cek token, bayar, belum Used, set Used, catat check-in
```

Jika pembayaran tidak dilakukan sampai `expired_at`, booking menjadi `Expired` dan stok dilepas.

### 3.3 Perancangan basis data
13 tabel dengan relasi sesuai PRD §8 (ERD lengkap di [DOKUMENTASI §3](docs/DOKUMENTASI.md#3-database--erd)). Keputusan desain:
- **Snapshot harga** di `booking_items.unit_price`, sehingga perubahan harga tidak memengaruhi transaksi lama.
- **Stok** = `quota − reserved_qty − sold_qty`; reservasi saat booking, berpindah ke `sold` saat lunas.
- **Idempotency** callback melalui `payment_logs.gateway_event_id` unik.
- **Soft delete** pada data master yang punya riwayat transaksi.
- Penyimpangan kecil dari PRD (kolom tambahan): `bookings.buyer_*`, `booking_items.attendees`, `payments.payment_code`, `users.reset_token/reset_expires` — dibutuhkan untuk data pemesan/peserta sebelum tiket terbit, nomor VA/QRIS, dan fitur reset password.

### 3.4 Perancangan antarmuka
Palet warna PRD: primer `#123B72`, sekunder `#2563EB`, aksen `#F59E0B`, latar `#F1F5F9`; font Poppins; Bootstrap 5. Landing page mengikuti mockup (hero ungu-biru dengan pencarian, badge fitur, chip kategori, kartu *Event Populer*). Terdapat dua area: **Customer Portal** dan **Management Portal** (sidebar sesuai role).

## 4. Implementasi

### 4.1 Lingkungan
PHP 8.4, CodeIgniter 4.7.6, MariaDB 10.4 (XAMPP), Composer 2.8, Bootstrap 5.3. Pustaka: `dompdf/dompdf` 3.1, `phpoffice/phpspreadsheet` 5.x, `endroid/qr-code` 6.x.

### 4.2 Instalasi dan Menjalankan Aplikasi

Prasyarat: PHP ≥ 8.2 (ekstensi `intl`, `mbstring`, `mysqli`, `gd`, `zip`), Composer, MySQL 8 / MariaDB.

```bash
git clone <url-repo> && cd tiketin
composer install
cp .env.example .env                 # lalu sesuaikan DB & baseURL
```

Buat database (sekali saja), lalu migrasi + seed:

```sql
CREATE DATABASE tiketin       CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE tiketin_test  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;  -- untuk PHPUnit
```

```bash
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve --port 8081          # samakan dengan app.baseURL di .env
```

Buka <http://localhost:8081>.

#### Akun demo (password: `password123`)

| Role | Email |
|---|---|
| Super Admin | `admin@tiketin.test` |
| Event Organizer | `organizer@tiketin.test` |
| Ticket Officer | `officer@tiketin.test` |
| Customer | `customer@tiketin.test` |

#### Perintah berguna

```bash
php spark tiketin:expire             # kedaluwarsakan booking Pending & lepas stok (jadwalkan via cron)
vendor/bin/phpunit --no-coverage     # jalankan tes (14 tes)
```

### 4.3 Modul dan berkas utama
| Modul | Berkas |
|---|---|
| Authentication & RBAC | `AuthController`, `Filters/AuthFilter`, `Filters/RoleFilter` |
| Event & kategori | `EventController` (publik), `Admin/EventController`, `Admin/EventCategoryController` |
| Ticket | `Admin/TicketController`, `TicketCategoryModel` |
| Booking | `BookingController`, `Services/BookingService` |
| Payment | `PaymentController`, `Services/PaymentService` |
| E-Ticket & QR | `ETicketController`, `Services/TicketService`, `Services/QRCodeService`, `Views/pdf/eticket` |
| Validasi QR | `Admin/CheckinController`, `Services/CheckinService` |
| Laporan | `Admin/ReportController`, `Services/ReportService`, `Views/pdf/report` |
| Pengguna & pengaturan | `Admin/UserController`, `Admin/SettingsController`, `Services/SettingsService` |

### 4.4 Logika kunci

**Anti-overselling** — reservasi stok dalam transaksi dengan row lock:

```php
$db->transStart();
$tc = $db->query('SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE', [$tcId, $eventId])->getRowArray();
$avail = $tc['quota'] - $tc['reserved_qty'] - $tc['sold_qty'];
if ($qty > $avail) { /* rollback, tolak */ }
$db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$qty, $tcId]);
```

**Callback pembayaran** — signature HMAC-SHA256, idempotensi, cek nominal, transisi sah:

```php
$valid = $signature !== null && hash_equals(self::sign($raw), $signature);
// payment_logs.gateway_event_id UNIQUE → event duplikat diabaikan
// nominal payload harus sama dengan payments.amount
// hanya payment_status 'Pending' yang boleh berubah → Paid + reserved→sold + terbitkan tiket
```

**Check-in atomik** — mencegah dua petugas memvalidasi tiket yang sama:

```php
$db->query("UPDATE e_tickets SET status = 'Used' WHERE id = ? AND status = 'Valid'", [$t['id']]);
if ($db->affectedRows() !== 1) { /* sudah digunakan */ }
```

**QR** menyimpan `qr_token` acak 48 karakter heks (`random_bytes(24)`), bukan nomor urut; diverifikasi di server dan terikat pada satu tiket.

### 4.5 Routing dan endpoint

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

#### Contoh webhook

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

## 5. Pengujian

### 5.1 Pengujian otomatis
`vendor/bin/phpunit --no-coverage` → **OK (14 tests, 36 assertions)**.

| Suite | Yang diuji |
|---|---|
| Unit | rumus stok, status penjualan (status/stok/periode), perhitungan total Rp505.000, determinisme signature |
| Integrasi (DB `tiketin_test`) | booking mereservasi stok & menolak overselling; booking kedaluwarsa melepas stok; callback `paid` menerbitkan tiket sekali dan idempoten; signature salah → 401, nominal salah → 422; check-in hanya sekali, token palsu ditolak |

### 5.2 UAT (PRD §12.3) — uji manual end-to-end

| No | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| 1 | Customer registrasi | Akun berhasil dibuat | done Lulus |
| 2 | Customer login | Masuk dashboard | done Lulus |
| 3 | Admin menambah acara | Acara tersimpan | done Lulus |
| 4 | Customer memesan tiket | Booking terbentuk | done Lulus |
| 5 | Customer membayar | Status `Paid` setelah verifikasi | done Lulus |
| 6 | Pembayaran kedaluwarsa | `Expired`, stok dilepas | done Lulus |
| 7 | Sistem membuat e-ticket | QR tersedia | done Lulus |
| 8 | Petugas scan tiket valid | Check-in berhasil | done Lulus |
| 9 | Petugas scan tiket terpakai | Sistem menolak | done Lulus |
| 10 | Admin mencetak laporan | PDF terunduh | done Lulus (PDF & Excel) |

### 5.3 Pengujian keamanan (yang dijalankan)
Webhook dengan signature salah ditolak (401) dan tercatat; callback duplikat tidak menerbitkan tiket ganda; officer ditolak mengakses `/admin/users`; form tanpa token CSRF ditolak (403); pembelian melebihi batas per pesanan atau stok ditolak; tiket acara lain ditolak (`WrongEvent`).

### 5.4 Belum diuji
Scan QR memakai kamera perangkat nyata (hanya input token manual), integrasi payment gateway sungguhan, pengiriman email SMTP, uji beban/performa (target KPI belum divalidasi), uji konkurensi nyata multi-proses (konkurensi dijamin oleh row lock, diuji secara sekuensial), dan pemindaian celah keamanan otomatis.

## 6. Kesesuaian dengan PRD

| Area | FR | Status | Keterangan |
|---|---|---|---|
| Authentication & RBAC | 001–007 | done | registrasi, login/logout, lupa & reset password, CRUD akun, aktif/nonaktif, RBAC |
| Event | 008–017 | done | CRUD, arsip, poster, kategori, jadwal, lokasi, status publikasi, pencarian & filter |
| Ticket | 018–025 | done | kategori, harga, kuota, periode jual, maks beli, sisa stok, stop saat habis, aktif/nonaktif |
| Booking | 026–035 | done | detail, pilih tiket, jumlah, total otomatis, data pemesan/peserta, kode unik, batas waktu, expire, riwayat |
| Payment | 036–044 | done | semua fitur ada; **gateway berupa sandbox internal** (FR-038 belum ke gateway nyata). Bukti transaksi berupa halaman cetak |
| E-Ticket | 045–051 | done | tiket, kode unik, QR, tampil di akun, PDF done; **email tersedia tetapi nonaktif default & belum diuji SMTP** |
| QR Validation | 052–060 | done | login petugas, scan, cek keaslian/pembayaran/penggunaan, set `Used`, tolak ganda, catat waktu, rekap |
| Reporting | 061–068 | done | 7 laporan PDF/Excel + dashboard statistik |
| NFR keamanan | 002–006 | done | hash, CSRF, validasi server, anti SQLi/XSS, transaksi DB |
| NFR lain | – | done | HTTPS, backup terjadwal, dan uptime 99% adalah urusan deployment (belum ada di lingkungan pengembangan) |
| MVP (PRD §15.1) | – | done | seluruh modul MVP terimplementasi |

Penyimpangan/penambahan: kolom tambahan pada tabel (lihat 3.3); persetujuan acara oleh admin dibuat opsional lewat pengaturan; konfigurasi aplikasi disimpan di `writable/settings.json` (PRD tidak mendefinisikan tabel settings).

## 7. Hasil

### 7.1 Tangkapan layar utama

Tangkapan layar utama (selengkapnya di [DOKUMENTASI SS](docs/DOKUMENTASI.md#5-panduan-pengguna)).

**Landing page**

![Landing page](docs/screenshots/01-landing-page.png)

**Alur customer: pilih tiket → checkout → pembayaran → e-ticket**

| Pilih tiket | Checkout |
|---|---|
| ![](docs/screenshots/08-pilih-tiket.png) | ![](docs/screenshots/09-checkout.png) |

| Pembayaran (sandbox) | E-ticket QR |
|---|---|
| ![](docs/screenshots/11-pembayaran-sandbox.png) | ![](docs/screenshots/13-eticket-qr.png) |

**Validasi QR oleh petugas: berhasil dan ditolak (tiket sudah dipakai)**

| Berhasil | Ditolak |
|---|---|
| ![](docs/screenshots/16-checkin-sukses.png) | ![](docs/screenshots/17-checkin-ditolak-ganda.png) |

**Dashboard pengelola dan laporan**

| Dashboard admin | Laporan penjualan |
|---|---|
| ![](docs/screenshots/18-admin-dashboard.png) | ![](docs/screenshots/28-admin-laporan-penjualan.png) |

### 7.2 Halaman publik

**Landing page** — hero, pencarian, kategori, event populer & terbaru, alur pemesanan.

![Landing page](docs/screenshots/01-landing-page.png)

**Daftar event** — filter kategori, tanggal, urutan (tanggal / harga / terbaru), paginasi.

![Daftar event](docs/screenshots/02-daftar-event.png)

**Detail event** — poster, jadwal, lokasi, deskripsi, kategori tiket dengan harga & sisa stok.

![Detail event](docs/screenshots/03-detail-event.png)

**Login & registrasi** — validasi di sisi server, pembatasan percobaan login (5× / 60 detik), lupa password.

| Login | Registrasi |
|---|---|
| ![Login](docs/screenshots/04-login.png) | ![Registrasi](docs/screenshots/05-register.png) |

**Cara beli** — panduan 7 langkah.

![Cara beli](docs/screenshots/06-cara-beli.png)

### 7.3 Customer — dari pemesanan sampai e-ticket

Alur mengikuti diagram *Alur Customer* pada PRD:

```mermaid
flowchart LR
  A[1 Cari event] --> B[2 Pilih tiket] --> C[3 Checkout] --> D[4 Pembayaran] --> E[5 Verifikasi] --> F[6 E-ticket QR]
```

**Dashboard customer**

![Dashboard customer](docs/screenshots/07-customer-dashboard.png)

**1. Pilih tiket** — pilih kategori dan jumlah; subtotal dihitung langsung. Jumlah dibatasi `max_per_order` dan sisa stok.

![Pilih tiket](docs/screenshots/08-pilih-tiket.png)

**2. Checkout** — isi data pemesan & nama tiap peserta; ringkasan biaya (subtotal + biaya admin − diskon = total).

![Checkout](docs/screenshots/09-checkout.png)

**3. Booking dibuat** — stok **direservasi** dan batas waktu bayar berjalan (default 15 menit, ada hitung mundur). Pilih metode pembayaran.

![Booking menunggu bayar](docs/screenshots/10-booking-menunggu-bayar.png)

**4. Pembayaran (sandbox gateway)** — menampilkan nomor VA / QRIS / e-wallet / rekening. Tombol simulasi mengirim callback bertanda tangan ke sistem, persis seperti gateway sungguhan.

![Pembayaran sandbox](docs/screenshots/11-pembayaran-sandbox.png)

**5. Pembayaran terverifikasi** — status booking `Paid`, tiket terbit otomatis; tersedia unduh PDF, kirim email, dan bukti transaksi.

![Booking lunas](docs/screenshots/12-booking-lunas.png)

**6. E-ticket** — setiap tiket punya QR unik, nama peserta, kode tiket, status.

![E-ticket](docs/screenshots/13-eticket-qr.png)

**Riwayat pesanan** — filter berdasarkan status.

![Riwayat pesanan](docs/screenshots/14-riwayat-pesanan.png)

### 7.4 Ticket Officer — validasi QR

Officer hanya melihat acara yang ditugaskan.

![Dashboard officer](docs/screenshots/15-officer-dashboard.png)

**Scan berhasil** — kamera (`html5-qrcode`) atau input token manual; sistem mengubah tiket menjadi `Used` dan mencatat petugas, acara, waktu. Rekap kehadiran ter-update.

![Check-in sukses](docs/screenshots/16-checkin-sukses.png)

**Tiket yang sudah dipakai ditolak** (juga: token palsu, tiket acara lain, belum dibayar, dibatalkan).

![Check-in ditolak](docs/screenshots/17-checkin-ditolak-ganda.png)

### 7.5 Admin & Organizer

**Dashboard** — total acara, tiket terjual/tersedia, transaksi, pendapatan, check-in, grafik penjualan 14 hari (Chart.js), transaksi terbaru, acara populer. Organizer melihat data acaranya saja.

| Admin | Organizer |
|---|---|
| ![Dashboard admin](docs/screenshots/18-admin-dashboard.png) | ![Dashboard organizer](docs/screenshots/31-organizer-dashboard.png) |

**Data users** (admin) — CRUD, ubah role, aktif/nonaktifkan akun, pencarian & filter.

![Users](docs/screenshots/19-admin-users.png)

**Kategori acara** (admin)

![Kategori acara](docs/screenshots/20-admin-kategori-event.png)

**Events** — daftar, cari, filter status; tambah/ubah/arsipkan; upload poster (MIME divalidasi, nama acak, maks 2 MB). Acara yang punya transaksi **diarsipkan**, tidak dihapus.

![Events](docs/screenshots/21-admin-events.png)

**Form event** — data acara, status publikasi (draft/published/archived; *pending* bila persetujuan admin aktif), penugasan petugas.

![Form event](docs/screenshots/22-admin-form-event.png)

**Kategori tiket** — harga, kuota, maks beli per pesanan, periode penjualan, status. Kuota tidak boleh di bawah terjual+reserved; tiket yang sudah laku hanya dinonaktifkan.

![Kategori tiket](docs/screenshots/23-admin-kategori-tiket.png)

**Bookings, Payments, E-Tickets** — pemantauan transaksi; konfirmasi manual untuk pembayaran *Pending*; pembatalan tiket (mis. refund).

| Bookings | Payments | E-Tickets |
|---|---|---|
| ![Bookings](docs/screenshots/24-admin-bookings.png) | ![Payments](docs/screenshots/25-admin-payments.png) | ![E-Tickets](docs/screenshots/26-admin-etickets.png) |

**Laporan** — 7 jenis, filter acara & periode, tampil di web atau unduh **PDF / Excel**.

| Menu laporan | Contoh: Penjualan Tiket |
|---|---|
| ![Laporan](docs/screenshots/27-admin-laporan.png) | ![Laporan penjualan](docs/screenshots/28-admin-laporan-penjualan.png) |

Jenis laporan: daftar acara, penjualan tiket, transaksi pembayaran, pendapatan per acara, penjualan per kategori tiket, daftar peserta, kehadiran peserta.

**Pengaturan & Activity log** (admin) — nama aplikasi, email kontak, biaya admin, batas waktu bayar, persetujuan acara; audit aktivitas.

| Pengaturan | Activity log |
|---|---|
| ![Pengaturan](docs/screenshots/29-admin-pengaturan.png) | ![Activity log](docs/screenshots/30-admin-activity-log.png) |

## 8. Kendala dan Keterbatasan

1. Payment gateway sungguhan memerlukan akun merchant; sebagai gantinya dibuat *sandbox* internal dengan alur callback identik sehingga mudah diganti.
2. Pengiriman email membutuhkan SMTP; fitur disiapkan namun dimatikan default.
3. KPI performa dan ketersediaan belum divalidasi karena belum ada uji beban/produksi.
4. Pemulihan pembayaran yang masuk setelah booking kedaluwarsa masih manual (refund otomatis ada di *future development*).
5. Pembatasan percobaan login memakai sesi (bisa dilewati dengan membuang cookie); untuk produksi disarankan rate limit di level server/IP.

## 9. Pengembangan Lanjutan
Integrasi gateway nyata (Midtrans/Xendit), refund otomatis, promo/voucher, notifikasi WhatsApp, aplikasi seluler, seating plan, marketplace multi-organizer, dashboard analitik lanjutan, serta CI/CD dan backup otomatis.

## 10. Kesimpulan

TIKETIN berhasil dibangun sesuai PRD: seluruh modul MVP — autentikasi dan RBAC, manajemen acara dan tiket, pemesanan dengan reservasi stok atomik, pembayaran dengan verifikasi callback yang aman dan idempoten, penerbitan e-ticket ber-QR, validasi QR anti-ganda, serta pelaporan PDF/Excel — telah berjalan dan lulus pengujian otomatis (14 tes) dan UAT (10 skenario). Penerapan Service Layer, transaksi database, dan row locking menjaga konsistensi stok dan mencegah overselling. Pekerjaan yang tersisa terutama integrasi gateway dan layanan email nyata, validasi performa, serta hardening deployment.

## Lampiran

- Panduan pengguna & dokumentasi teknis: [DOKUMENTASI.md](docs/DOKUMENTASI.md)
- Cara instalasi & akun demo: [README](README.md)
- Seluruh screenshot: [`docs/screenshots/`](docs/screenshots)
