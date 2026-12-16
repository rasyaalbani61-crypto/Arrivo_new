<?php
// Semua waktu di web ini memakai WIB. Server hosting biasanya memakai UTC (selisih 7 jam),
// itulah penyebab sapaan "Selamat Pagi" muncul padahal sudah sore.
date_default_timezone_set("Asia/Jakarta");

// Koneksi database. Otomatis memilih:
//  - dibuka dari komputer sendiri (localhost / jaringan rumah) -> database WAMP
//  - dibuka dari hosting InfinityFree                          -> database hosting
// Alamat yang diketik di browser (tanpa nomor port), mis. "localhost" atau "arrivo.rf.gd"
$nama_server = strtolower(preg_replace('/:\d+$/', '', $_SERVER["HTTP_HOST"] ?? $_SERVER["SERVER_NAME"] ?? "localhost"));
$lokal = PHP_SAPI === "cli"
    || in_array($nama_server, ["localhost", "127.0.0.1", "[::1]"], true)
    || preg_match('/^(192\.168\.|10\.)/', $nama_server);

if ($lokal) {
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "arrivo";
} else {
    // Isi dengan data dari panel InfinityFree (menu MySQL Databases).
    // Host: HANYA nama servernya, tanpa "http://" dan tanpa garis miring di belakang.
    $host = "sql304.infinityfree.com";
    $user = "if0_43704380";
    $pass = "ISI_PASSWORD_DATABASE";   // tempel password database hostingmu di sini
    $db   = "if0_43704380_arrivo";
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET time_zone = '+07:00'");   // NOW() di MySQL juga WIB
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}