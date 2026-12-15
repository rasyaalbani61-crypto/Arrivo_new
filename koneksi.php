<?php
// Koneksi ke database (default WAMP: user root, password kosong)
$host = "http://sql304.infinityfree.com/";
$user = "if0_43704380";
$pass = "Abogobogang123";
$db   = "if0_43704380_arrivo";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}