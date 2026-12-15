<?php
// Dibuka setelah popup pembayaran selesai. Status TIDAK dipercaya dari browser,
// tapi ditanyakan langsung ke Midtrans dari server, lalu disimpan ke database.
require __DIR__ . "/auth.php";
wajib_login();
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";

$kode = trim($_GET["kode"] ?? "");
$q = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ? AND user_id = ?");
$q->execute([$kode, (int)$_SESSION["user_id"]]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) { header("Location: tiket.php"); exit; }

// transaction_id kiriman browser tidak dipercaya begitu saja: statusnya tetap ditanyakan ke Midtrans,
// dan hanya dipakai kalau order_id-nya cocok dengan pesanan ini (nominal dicek di midtrans_terapkan)
$trx = trim($_GET["trx"] ?? "");
$d = $trx !== "" ? midtrans_status($trx) : null;
if (!midtrans_milik($d, $row)) $d = midtrans_cari($row);
$ts = $d["transaction_status"] ?? "";
if ($d) $row["status"] = midtrans_terapkan($pdo, $row, $d);

if ($row["status"] === "berhasil") {
    $_SESSION["flash"] = ["sukses", "Pembayaran berhasil! Tiketmu sudah terbit. Kode: " . $row["kode"]];
    header("Location: etiket.php?kode=" . urlencode($row["kode"])); exit;
}
if ($row["status"] === "menunggu") {
    if ($ts === "deny" || $ts === "failure") {
        $_SESSION["flash"] = ["error", "Pembayaran ditolak. Coba lagi dengan metode lain."];
        header("Location: bayar.php?kode=" . urlencode($row["kode"])); exit;
    }
    $_SESSION["flash"] = ["sukses", "Pesanan " . $row["kode"] . " menunggu pembayaran. Tiket terbit otomatis setelah pembayaran diterima."];
    header("Location: bayar.php?kode=" . urlencode($row["kode"])); exit;
}
$_SESSION["flash"] = ["error", "Pesanan " . $row["kode"] . " berstatus " . $row["status"] . "."];
header("Location: tiket.php"); exit;