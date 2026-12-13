<?php
require __DIR__ . "/auth.php";
wajib_tamu();
require "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Ambil user berdasarkan email
$q = $pdo->prepare("SELECT id, nama, password FROM users WHERE email = ?");
$q->execute([$email]);
$user = $q->fetch(PDO::FETCH_ASSOC);

// Cocokkan sandi dengan hash di database
if ($user && password_verify($_POST["password"], $user["password"])) {
    // login berhasil
    session_regenerate_id(true);
    $_SESSION["user_id"]   = $user["id"];
    $_SESSION["user_nama"] = $user["nama"];
    header("Location: " . tujuan_login());
    exit;
}

// Pesan sengaja dibuat umum supaya tidak membocorkan email mana yang terdaftar
$_SESSION["pesan"] = ["tipe" => "error", "teks" => "Email atau kata sandi salah."];
header("Location: login.php");
exit;