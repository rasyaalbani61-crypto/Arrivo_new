<?php
require __DIR__ . "/auth.php";
wajib_tamu();
require "koneksi.php";

// Hanya terima data dari form (POST)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$nama      = trim($_POST["nama"] ?? "");
$email     = trim($_POST["email"] ?? "");
$no_hp     = trim($_POST["no_hp"] ?? "");
$password  = $_POST["password"] ?? "";
$password2 = $_POST["password2"] ?? "";

function kembali($tipe, $teks) {
    $_SESSION["pesan"] = ["tipe" => $tipe, "teks" => $teks];
    header("Location: login.php");
    exit;
}

// Validasi di server (wajib, karena validasi JS bisa dilewati)
if ($nama === "")                                   kembali("error", "Nama wajib diisi.");
if (!filter_var($email, FILTER_VALIDATE_EMAIL))     kembali("error", "Format email belum benar.");
if (!preg_match('/^08\d{8,12}$/', $no_hp))          kembali("error", "No. HP harus diawali 08 (10-14 digit).");
if (strlen($password) < 6)                          kembali("error", "Kata sandi minimal 6 karakter.");
if ($password !== $password2)                       kembali("error", "Konfirmasi kata sandi tidak sama.");

// Cek email sudah terdaftar atau belum
$cek = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$cek->execute([$email]);
if ($cek->fetch()) kembali("error", "Email sudah terdaftar. Silakan masuk.");

// Simpan user, sandi di-hash dulu
$hash = password_hash($password, PASSWORD_DEFAULT);
$simpan = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password) VALUES (?, ?, ?, ?)");
$simpan->execute([$nama, $email, $no_hp, $password]);

kembali("sukses", "Akun berhasil dibuat. Silakan masuk.");