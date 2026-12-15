<?php
// Dipanggil otomatis oleh halaman pembayaran untuk tahu apakah sudah dibayar.
require __DIR__ . "/auth.php";
wajib_login();
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";

header("Content-Type: application/json");
$q = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ? AND user_id = ?");
$q->execute([trim($_GET["kode"] ?? ""), (int)$_SESSION["user_id"]]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit(json_encode(["status" => "tidak_ada"])); }

if ($row["status"] === "menunggu") {
    $d = midtrans_cari($row);
    if ($d) $row["status"] = midtrans_terapkan($pdo, $row, $d);
}
echo json_encode(["status" => $row["status"]]);