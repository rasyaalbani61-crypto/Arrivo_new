<?php
// Koneksi ke database (default WAMP: user root, password kosong)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "arrivo";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}