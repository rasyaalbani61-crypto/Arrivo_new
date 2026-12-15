<?php
// Penjaga halaman. Pakai: require "auth.php"; lalu panggil wajib_login() atau wajib_tamu().
if (session_status() === PHP_SESSION_NONE) session_start();

// Cegah browser menyimpan halaman (tombol Back setelah keluar tidak menampilkan halaman lama)
function tanpa_cache() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: 0");
}

function sudah_login() { return isset($_SESSION["user_id"]); }
function sudah_admin() { return isset($_SESSION["admin_id"]); }

// Halaman khusus yang SUDAH login. Belum login -> dilempar ke login.php
function wajib_login() {
    tanpa_cache();
    if (!sudah_login()) { header("Location: login.php?perlu=1"); exit; }
}

// Halaman khusus tamu (login, daftar, lupa sandi). Sudah login -> dilempar ke halaman utama
// Tujuan setelah login
function tujuan_login() { return "beranda.php"; }

function wajib_tamu() {
    tanpa_cache();
    if (sudah_admin()) { header("Location: admin.php"); exit; }
    if (sudah_login()) { header("Location: " . tujuan_login()); exit; }
}

// Halaman khusus ADMIN. Belum login sebagai admin -> dilempar ke login.php
function wajib_admin() {
    tanpa_cache();
    if (!sudah_admin()) { header("Location: login.php"); exit; }
}