# Arrivo - Aplikasi Web Pemesanan Tiket Kereta Api (Laravel)

**Arrivo** adalah aplikasi web pemesanan tiket kereta api berbasis **Framework Laravel** (PHP 8.3) dan **MySQL / MariaDB (phpMyAdmin)**, dilengkapi sistem dompet digital (**ArrivoPay**), poin loyalitas, promo, mini-game koin, integrasi pembayaran **Midtrans Snap**, serta panel **Admin** dengan verifikasi OTP email.

---

## Arsitektur & Teknologi (Tech Stack)

- **Framework**: **Laravel** (MVC + Service Layer + Middleware)
- **Bahasa Backend**: PHP 8.3 (`PDO`, `bcrypt` hashing, Session, CSRF Protection)
- **Database**: **MySQL / MariaDB** (dikelola via **phpMyAdmin**, engine `InnoDB`)
- **Frontend**: Blade Template (`resources/views/`), HTML5, CSS3, Vanilla JavaScript
- **Payment Gateway**: Midtrans Snap API + Webhook (`/notifikasi`)
- **Email / OTP**: SMTP Gmail (`App\Services\SmtpMailerService`)

---

## Struktur Folder yang Rapih

```text
app/
├── Data/promo_data.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/AdminController.php       # Panel ACC tiket, OTP Admin, Scan QR
│   │   ├── Auth/AuthController.php         # Login, Daftar, Logout, Lupa & Reset Sandi
│   │   ├── User/
│   │   │   ├── AkunController.php          # Profil & Logout (User & Admin)
│   │   │   ├── BerandaController.php       # Halaman utama & beranda
│   │   │   ├── DompetController.php        # Top Up ArrivoPay, Tukar Poin, Riwayat
│   │   │   ├── PromoGameController.php     # Promo & Mini Game Kereta Koin
│   │   │   └── TiketController.php         # Pemesanan Kereta, Tiket Saya, E-Ticket, Bayar
│   │   └── Webhook/MidtransWebhookController.php
│   └── Middleware/
│       ├── AuthAdmin.php                   # Proteksi halaman khusus Admin
│       ├── AuthUser.php                    # Proteksi halaman khusus User login
│       └── GuestOnly.php                   # Proteksi halaman tamu (login/daftar)
└── Services/
    ├── AdminOtpService.php
    ├── DompetService.php
    ├── MidtransService.php
    ├── PromoDataService.php
    └── SmtpMailerService.php

resources/views/
├── admin/          # dashboard.blade.php, otp.blade.php, scan.blade.php
├── auth/           # login.blade.php, lupa.blade.php, reset.blade.php
├── layouts/        # app.blade.php (sidebar & topbar terpadu)
└── user/           # beranda, kereta, tiket, etiket, bayar, topup, promo, game, akun, dll.

public/
├── css/            # app.css, beranda.css, tema_beranda.css, admin.css, promo.css, style.css
├── img/            # Foto stasiun, promo, logo, background kereta
├── js/             # koin.js, login.js
└── lagu/           # Efek suara game

database/
└── arrivo.sql      # Skema database MySQL (InnoDB) + akun demo
```

---

## Cara Menjalankan di Lokal

1. **Import Database di phpMyAdmin**
   - Buat database bernama `arrivo` di phpMyAdmin.
   - Import file `database/arrivo.sql`.

2. **Konfigurasi `.env`**
   - Pastikan koneksi database di `.env` sesuai (`DB_CONNECTION=mysql`, `DB_DATABASE=arrivo`, `DB_USERNAME=root`, `DB_PASSWORD=`).
   - Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan kredensial Gmail App Password (`ARRIVO_GMAIL_*` & `ARRIVO_ADMIN_*`) di `.env`.

3. **Jalankan Server Laravel**
   - Klik dua kali `jalankan.bat`, atau jalankan lewat terminal:
     ```bash
     php artisan serve
     ```
   - Buka di browser: `http://localhost:8000`

---

## Akun Demo (dari `database/arrivo.sql`)

- **Pengguna**: `user@arrivo.test` | Sandi: `123456`
- **Admin**: `admin@gmail.com` (memerlukan OTP email sesuai `.env`, atau aktifkan `ARRIVO_ADMIN_DEV_MODE=true` untuk mode tes lokal).
