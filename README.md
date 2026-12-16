# 🚆 Arrivo — Aplikasi Pemesanan Tiket Kereta Api

**Arrivo** adalah aplikasi web pemesanan tiket kereta api berbasis **Laravel** yang dilengkapi sistem dompet digital (**ArrivoPay**), poin loyalitas, promo diskon, pembayaran online (**Midtrans Snap**), e-ticket QR code, live tracking rute, serta panel verifikasi admin.

---

## ✨ Fitur Utama

### Pengguna (User)
- **Beranda & Eksplorasi Stasiun**: Informasi stasiun ternama di Indonesia, promo terbaru, dan artikel pilihan.
- **Pemesanan Tiket Kereta (`/kereta`)**: Layanan Antar Kota, Lokal, Komuter, dan LRT lengkap dengan pilihan gerbong & kursi, peta **Live Tracking** (Leaflet), serta input **Kode Promo**.
- **Pembayaran Fleksibel (`/bayar`)**: Pembayaran via **Midtrans Snap** (DANA, QRIS, Virtual Account, Kartu) atau langsung menggunakan saldo **ArrivoPay**.
- **Tiket Saya & E-Ticket (`/tiket`, `/etiket`)**: Dikelompokkan menjadi 3 status (**Proses**, **Berhasil**, **Dibatalkan**) serta e-ticket siap unduh (PNG) lengkap dengan QR Code.
- **ArrivoPay & Poin (`/topup`, `/promo`, `/game`)**: Top up saldo via Midtrans, mini-game *Kereta Koin* untuk mendapatkan poin, serta penukaran Poin Arrivo menjadi saldo ArrivoPay.
- **Hubungi Kami (`/hubungi`)**: Form laporan/bantuan yang dikirim langsung ke email admin via SMTP Gmail.

### Admin
- **Login 2-Tahap dengan OTP Email (`/admin/otp`)**: Keamanan akses admin dengan verifikasi OTP.
- **Dashboard Persetujuan Tiket (`/admin`)**: ACC atau Tolak pesanan tiket pengguna secara real-time.
- **Scan / Cek E-Ticket (`/admin/scan`)**: Verifikasi kode tiket dan status perjalanan penumpang.

---

## 🛠️ Teknologi yang Digunakan
- **Backend**: PHP 8.3+, Laravel Framework 13
- **Database**: MySQL / MariaDB
- **Frontend**: Blade Templates, CSS Custom, Vite
- **Integrasi**: Midtrans Snap API, SMTP Gmail (OTP & Bantuan), Leaflet.js, QRCode.js

---

## ⚙️ Cara Menjalankan di Lokal

1. **Clone repositori & masuk ke folder proyek**
   ```bash
   git clone https://github.com/rasyaalbani61-crypto/Arrivo_new.git
   cd Arrivo_new
   ```

2. **Install dependensi PHP & Node.js**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi file `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan pengaturan database MySQL di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=arrivo
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Opsional)* Isi juga `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, serta `ARRIVO_GMAIL_*` jika ingin mengaktifkan Midtrans Sandbox dan pengiriman email OTP.

4. **Buat database & jalankan migrasi + seeder**
   Buat database kosong bernama `arrivo` di phpMyAdmin/MySQL, lalu jalankan:
   ```bash
   php artisan migrate --seed
   ```

5. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   Buka browser di **http://localhost:8000**.

---

## 🔑 Akun Demo (Hasil Seeder)
- **User**: `user@arrivo.test` | Password: `123456`
- **Admin**: `admin@gmail.com` | Password: `admin123`
