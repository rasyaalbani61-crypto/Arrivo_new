<?php
// Menerima koin dari game.php lalu memasukkannya ke poin akun.
require __DIR__ . "/auth.php";
require __DIR__ . "/koneksi.php";
require_once __DIR__ . "/dompet.php";
header("Content-Type: application/json");

function balas(array $d): void {   // sertakan total poin terbaru untuk notif
    global $pdo;
    if (sudah_login()) {
        $d["poin"] = dompet_ambil($pdo, (int)$_SESSION["user_id"])[1];
        $d["hariIni"] = poin_game_hari_ini($pdo, (int)$_SESSION["user_id"]);
    }
    echo json_encode($d); exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !sudah_login()) balas(["ok" => false, "pesan" => "Masuk dulu untuk menyimpan poin."]);

if (($_POST["aksi"] ?? "") === "mulai") {
    $_SESSION["main"] = ["id" => bin2hex(random_bytes(8)), "waktu" => time()];
    balas(["ok" => true, "id" => $_SESSION["main"]["id"]]);
}

$main = $_SESSION["main"] ?? null;
if (!$main || !hash_equals($main["id"], (string)($_POST["id"] ?? ""))) balas(["ok" => false, "pesan" => "Sesi permainan tidak valid."]);
unset($_SESSION["main"]);   // satu permainan hanya bisa disimpan sekali

$koin = max(0, (int)($_POST["koin"] ?? 0));
if ($koin > (time() - $main["waktu"]) * 3 + 3) balas(["ok" => false, "pesan" => "Skor tidak wajar, tidak disimpan."]);

$masuk = poin_dari_game($pdo, (int)$_SESSION["user_id"], $main["id"], $koin);
balas(["ok" => true, "pesan" => $masuk > 0 ? "+$masuk poin masuk ke akunmu." : "Tidak ada poin yang masuk (batas harian " . GAME_MAKS_HARIAN . " poin)."]);