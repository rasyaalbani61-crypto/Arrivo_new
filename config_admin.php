<?php
// ===== PENGATURAN EMAIL OTP ADMIN =====
// Akun Gmail Arrivo yang MENGIRIM kode OTP. Wajib pakai "App Password" (bukan sandi Gmail biasa).
// Cara: akun Google -> Keamanan -> aktifkan Verifikasi 2 Langkah -> Sandi aplikasi -> buat -> salin 16 huruf (tanpa spasi).
// Jangan bagikan file ini dan jangan upload ke GitHub.

$ADMIN_PENGIRIM     = "rasyaalbani61@gmail.com@";
$ADMIN_APP_PASSWORD = "xwrmdqeefwhvhazz";

// Email yang MENERIMA kode OTP (boleh sama dengan pengirim)
$ADMIN_OTP_KE       = "rasyaalbani61@gmail.com";

// true = kalau email gagal terkirim, kode OTP tampil di layar (HANYA untuk tes di komputer sendiri).
// Wajib false kalau web sudah dipamerkan / online, karena ini melewati pengamanan OTP.
$ADMIN_MODE_DEV     = false;