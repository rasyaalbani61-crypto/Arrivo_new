<?php
// Alat cek sementara: localhost/arrivo/cek_midtrans.php?kode=ARV2722A  -> HAPUS setelah selesai.
if (!in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)) exit("Hanya dari komputer ini.");
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";
header("Content-Type: text/plain; charset=utf-8");
$kodeCek = trim($_GET["kode"] ?? "");
$tabel = strpos($kodeCek, "TUP") === 0 ? "topup" : "pemesanan";   // TUP... = top up
$q = $pdo->prepare("SELECT * FROM $tabel WHERE kode = ?");
$q->execute([$kodeCek]);
$row = $q->fetch(PDO::FETCH_ASSOC) ?: exit("Kode tidak ada di database (tabel $tabel).");
echo "tabel                   : $tabel\n";
$ds = midtrans_status(midtrans_order_id($row));
echo "jalur order_id          : " . ($ds ? ($ds["transaction_status"] . " / " . ($ds["payment_type"] ?? "-") . " / " . ($ds["gross_amount"] ?? "-")) : "tidak ketemu") . "\n";
$dc = midtrans_cari($row);
echo "midtrans_cari           : " . ($dc ? midtrans_ke_status($dc) . " (order " . ($dc["order_id"] ?? "-") . ")" : "kosong") . "\n";

echo "midtrans.php versi baru : " . (function_exists("midtrans_status_token") ? "YA" : "BELUM") . "\n";
echo "status di database      : {$row['status']}\n";
echo "snap_token              : " . (empty($row["snap_token"]) ? "kosong" : "ada") . "\n";
if (!empty($row["snap_token"])) {
    $r = midtrans_panggil("GET", midtrans_url_snap() . "/snap/v1/transactions/" . rawurlencode($row["snap_token"]) . "/status");
    echo "jalur token, HTTP       : {$r['http']}\n";
    echo "jalur token, error      : {$r['error']}\n";
    foreach (["transaction_id", "order_id", "transaction_status", "status_code", "status_message"] as $k) {
        echo str_pad($k, 24) . ": " . ($r["data"][$k] ?? "-") . "\n";
    }
}
// ---- Diagnosa lanjutan: kenapa status di database belum berubah? ----
echo "\n=== DIAGNOSA ===\n";
if (!empty($row["snap_token"])) {
    $r2 = midtrans_panggil("GET", midtrans_url_snap() . "/snap/v1/transactions/" . rawurlencode($row["snap_token"]) . "/status");
    echo "jawaban mentah status token:\n" . json_encode($r2["data"], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
    $tid = $r2["data"]["transaction_id"] ?? "";
    if ($tid !== "") {
        $r3 = midtrans_panggil("GET", midtrans_url_api() . "/v2/" . rawurlencode($tid) . "/status");
        echo "cek lewat transaction_id -> HTTP {$r3['http']} | error: {$r3['error']} | status: " . ($r3["data"]["transaction_status"] ?? "-") . "\n";
    }
    $t = midtrans_status_token($row["snap_token"]);
    echo "midtrans_status_token    : " . ($t ? "ada (" . ($t["transaction_status"] ?? "-") . ")" : "null") . "\n";
    echo "midtrans_milik           : " . (midtrans_milik($t, $row) ? "ya" : "TIDAK") . "\n";
    echo "gross_amount dari Midtrans: " . var_export($t["gross_amount"] ?? null, true) . " | total di database: {$row['total']}\n";
}
$dd = midtrans_cari($row);
if ($dd) {
    echo "midtrans_ke_status       : " . midtrans_ke_status($dd) . "\n";
    echo "hasil midtrans_terapkan  : " . midtrans_terapkan($pdo, $row, $dd, $tabel) . "\n";
    $z = $pdo->prepare("SELECT status FROM $tabel WHERE kode = ?"); $z->execute([$kodeCek]);
    echo "status di database sekarang: " . $z->fetchColumn() . "\n";
}