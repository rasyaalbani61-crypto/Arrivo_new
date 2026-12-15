<?php
// Alamat notifikasi (webhook) untuk Midtrans. Isi di dashboard Midtrans:
// Settings -> Payment -> Notification URL  =>  https://DOMAIN-KAMU/arrivo/notifikasi.php
// Catatan: "localhost" tidak bisa dijangkau Midtrans. Untuk uji lokal pakai tunnel (mis. ngrok),
// atau cukup andalkan pengecekan otomatis di bayar_selesai.php dan tiket.php.
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";
global $MIDTRANS_SERVER_KEY;

header("Content-Type: text/plain; charset=utf-8");
$n = json_decode(file_get_contents("php://input"), true);
if (!is_array($n) || empty($n["order_id"]) || !isset($n["status_code"], $n["gross_amount"], $n["signature_key"])) {
    http_response_code(400); exit("Bad request");
}

// 1) Pastikan benar-benar dari Midtrans: SHA512(order_id + status_code + gross_amount + ServerKey)
$sig = hash("sha512", $n["order_id"] . $n["status_code"] . $n["gross_amount"] . $MIDTRANS_SERVER_KEY);
if (!hash_equals($sig, (string)$n["signature_key"])) {
    http_response_code(403); exit("Invalid signature");
}

$kodeAsli = explode("-", $n["order_id"])[0];       // buang akhiran -1, -2
$tabel = strpos($kodeAsli, "TUP") === 0 ? "topup" : "pemesanan";   // TUP... = top up, ARV... = tiket
$q = $pdo->prepare("SELECT * FROM $tabel WHERE kode = ?");
$q->execute([$kodeAsli]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) { exit("Ignored"); }      // mis. tombol "Test notification" di dashboard

// 2) Ambil status resmi langsung dari Midtrans (lebih aman daripada isi notifikasi)
$d = midtrans_status((string)($n["transaction_id"] ?? ""));
if (!midtrans_milik($d, $row) || midtrans_ke_status($d) !== "berhasil") $d = midtrans_cari($row);
if (!$d && midtrans_ke_status($n) === "berhasil") $d = $n;
if ($d) midtrans_terapkan($pdo, $row, $d, $tabel);
echo "OK";