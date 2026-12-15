<?php
// Dibuka setelah pembayaran top up selesai. Status TIDAK dipercaya dari browser,
// tapi ditanyakan langsung ke Midtrans dari server, lalu saldo dan poin ditambahkan.
require __DIR__ . "/auth.php";
wajib_login();
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";

$kode = trim($_GET["kode"] ?? "");
$q = $pdo->prepare("SELECT * FROM topup WHERE kode = ? AND user_id = ?");
$q->execute([$kode, (int)$_SESSION["user_id"]]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) { header("Location: topup.php"); exit; }

$trx = trim($_GET["trx"] ?? "");
// Midtrans kadang butuh 1-3 detik sebelum statusnya "settlement". Kalau pembayaran baru saja
// dinyatakan sukses oleh Snap ($trx ada), tunggu sebentar dan tanya lagi sebelum menyerah.
$tunggu = $trx !== "" || isset($_GET["order_id"]);   // datang dari Snap / dari aplikasi pembayaran (DANA, dll)
for ($coba = 0; $coba < ($tunggu ? 5 : 1); $coba++) {
    if ($coba > 0) sleep(1);
    $d = $trx !== "" ? midtrans_status($trx) : null;
    if (!midtrans_milik($d, $row)) $d = midtrans_cari($row);
    $ts = $d["transaction_status"] ?? "";
    if ($d) $row["status"] = midtrans_terapkan($pdo, $row, $d, "topup");
    if ($row["status"] !== "menunggu" || $ts === "deny" || $ts === "failure") break;
}

if ($row["status"] === "berhasil") {
    header("Location: topup_sukses.php?kode=" . urlencode($row["kode"])); exit;   // layar "Top up berhasil"
}
if ($row["status"] === "menunggu") {
    if ($ts === "deny" || $ts === "failure") {
        $_SESSION["flash"] = ["error", "Pembayaran ditolak. Coba lagi dengan metode lain."];
    } else {
        $_SESSION["flash"] = ["sukses", "Top up " . $row["kode"] . " menunggu pembayaran. Saldo bertambah otomatis setelah pembayaran diterima."];
        // Mode uji coba: tampilkan apa kata Midtrans, supaya kalau pembayaran sudah sukses tapi tidak tercatat, sebabnya kelihatan
        if (!$MIDTRANS_PRODUCTION) $_SESSION["flash"][1] .= " [debug: " . midtrans_debug($row) . "]";
    }
    header("Location: topup_bayar.php?kode=" . urlencode($row["kode"])); exit;
}
$_SESSION["flash"] = ["error", "Top up " . $row["kode"] . " berstatus " . $row["status"] . "."];
header("Location: topup.php"); exit;