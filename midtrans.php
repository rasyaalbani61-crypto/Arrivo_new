<?php
// midtrans.php - fungsi bantu Midtrans Snap (tanpa composer, memakai cURL)
require_once __DIR__ . "/config_midtrans.php";
require_once __DIR__ . "/dompet.php";

function midtrans_siap(): bool {
    global $MIDTRANS_SERVER_KEY, $MIDTRANS_CLIENT_KEY;
    // Siap kalau kedua kunci terisi dan bukan tulisan contoh/placeholder
    $kosong = fn($k) => trim((string)$k) === "" || stripos((string)$k, "ISI_") !== false || stripos((string)$k, "XXXX") !== false;
    return !$kosong($MIDTRANS_SERVER_KEY) && !$kosong($MIDTRANS_CLIENT_KEY);
}
function midtrans_url_snap(): string { global $MIDTRANS_PRODUCTION; return $MIDTRANS_PRODUCTION ? "https://app.midtrans.com" : "https://app.sandbox.midtrans.com"; }
function midtrans_url_api(): string  { global $MIDTRANS_PRODUCTION; return $MIDTRANS_PRODUCTION ? "https://api.midtrans.com" : "https://api.sandbox.midtrans.com"; }
function midtrans_snap_js(): string  { return midtrans_url_snap() . "/snap/snap.js"; }

// Panggil API Midtrans. Hasil: ["ok"=>bool, "http"=>int, "data"=>array|null, "error"=>string]
function midtrans_panggil(string $metode, string $url, ?array $body = null): array {
    global $MIDTRANS_SERVER_KEY, $MIDTRANS_VERIFY_SSL;
    $ch = curl_init($url);
    $opt = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_CUSTOMREQUEST  => $metode,
        CURLOPT_HTTPHEADER     => [
            "Accept: application/json",
            "Content-Type: application/json",
            "Authorization: Basic " . base64_encode($MIDTRANS_SERVER_KEY . ":"),
        ],
        CURLOPT_SSL_VERIFYPEER => (bool)$MIDTRANS_VERIFY_SSL,
        CURLOPT_SSL_VERIFYHOST => $MIDTRANS_VERIFY_SSL ? 2 : 0,
    ];
    if ($body !== null) $opt[CURLOPT_POSTFIELDS] = json_encode($body);
    curl_setopt_array($ch, $opt);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res === false) {
        return ["ok" => false, "http" => 0, "data" => null, "error" => "Tidak bisa terhubung ke Midtrans: " . $err];
    }
    $data = json_decode($res, true);
    $data = is_array($data) ? $data : null;
    $pesan = "";
    if ($http < 200 || $http >= 300) {
        $pesan = $data["error_messages"][0] ?? $data["status_message"] ?? ("Midtrans membalas HTTP " . $http);
    }
    return ["ok" => $http >= 200 && $http < 300, "http" => $http, "data" => $data, "error" => $pesan];
}

// Buat token Snap untuk satu pesanan. Hasil: [token|null, pesanError]
function midtrans_buat_token(array $p): array {
    if (!midtrans_siap()) return [null, "Kunci Midtrans belum diisi di config_midtrans.php."];
    $total = (int)$p["total"];
    $jml   = max(1, (int)($p["jumlah_penumpang"] ?? 1));
    // Top up memberi "item_nama" sendiri; tiket memakai nama rute
    $nama  = isset($p["item_nama"]) ? mb_substr($p["item_nama"], 0, 50)
           : mb_substr("Tiket KA " . $p["asal"] . " - " . $p["tujuan"] . " (" . ($p["kelas"] ?? "Antar Kota") . ")", 0, 50);
    // gross_amount harus sama persis dengan jumlah semua item
    if ($total % $jml === 0) $item = ["id" => $p["kode"], "price" => intdiv($total, $jml), "quantity" => $jml, "name" => $nama];
    else                     $item = ["id" => $p["kode"], "price" => $total,               "quantity" => 1,    "name" => $nama];

    $body = [
        "transaction_details" => ["order_id" => midtrans_order_id($p), "gross_amount" => $total],
        "item_details"        => [$item],
        "customer_details"    => [
            "first_name" => mb_substr((string)$p["nama_pemesan"], 0, 100),
            "email"      => (string)$p["email"],
            "phone"      => (string)$p["no_hp"],
        ],
    ];
    // Setelah bayar lewat aplikasi lain (DANA, ShopeePay, ...) Midtrans mengembalikan pengguna ke alamat ini,
    // bukan ke example.com. Kalau Midtrans menolak alamatnya, token dibuat ulang tanpa alamat itu.
    $dengan = $body;
    $dengan["callbacks"] = ["finish" => midtrans_url_kembali($p["kode"], $p["selesai"] ?? "bayar_selesai.php")];
    $r = midtrans_panggil("POST", midtrans_url_snap() . "/snap/v1/transactions", $dengan);
    if (!($r["ok"] && !empty($r["data"]["token"]))) $r = midtrans_panggil("POST", midtrans_url_snap() . "/snap/v1/transactions", $body);
    if ($r["ok"] && !empty($r["data"]["token"])) return [$r["data"]["token"], ""];
    return [null, $r["error"] !== "" ? $r["error"] : "Gagal membuat transaksi di Midtrans."];
}

// Alamat halaman "selesai" di situs ini (mis. http://localhost/arrivo/topup_selesai.php?kode=TUP123)
function midtrans_url_kembali(string $kode, string $halaman): string {
    $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    $dir   = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "")), "/");
    return ($https ? "https" : "http") . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . $dir . "/" . $halaman . "?kode=" . rawurlencode($kode);
}

// Tanya status terbaru ke Midtrans. null = transaksi belum ada / gagal dihubungi
function midtrans_status(string $orderId): ?array {
    if (!midtrans_siap()) return null;
    $r = midtrans_panggil("GET", midtrans_url_api() . "/v2/" . rawurlencode($orderId) . "/status");
    return (is_array($r["data"]) && isset($r["data"]["transaction_status"])) ? $r["data"] : null;
}

// order_id tidak boleh dipakai dua kali di Midtrans, jadi tiap ganti metode diberi akhiran -1, -2, dst.
function midtrans_order_id(array $row, ?int $ke = null): string {
    $ke = $ke ?? (int)($row["percobaan"] ?? 0);
    return $ke > 0 ? $row["kode"] . "-" . $ke : $row["kode"];
}

// DANA (dan sejenisnya) tidak bisa dicek pakai order_id, harus pakai transaction_id.
// transaction_id-nya ditanyakan ke Midtrans lewat token Snap, lalu statusnya dicek lewat API resmi.
function midtrans_status_token(string $token): ?array {
    $r = midtrans_panggil("GET", midtrans_url_snap() . "/snap/v1/transactions/" . rawurlencode($token) . "/status");
    $s  = is_array($r["data"]) ? $r["data"] : null;
    $id = $s["transaction_id"] ?? "";
    $d  = $id !== "" ? midtrans_status($id) : null;
    // Beberapa metode (DANA, QRIS) tidak bisa dicek lewat transaction_id, atau jawabannya masih "pending".
    // Jawaban status token itu sendiri juga resmi dari Midtrans (dipanggil dari server pakai Server Key).
    $t = ($s && isset($s["transaction_status"], $s["order_id"])) ? $s : null;
    if ($d && midtrans_ke_status($d) === "berhasil") return $d;
    if ($t && midtrans_ke_status($t) === "berhasil") return $t;
    return $d ?? $t;
}

// true kalau jawaban Midtrans memang milik pesanan ini
function midtrans_milik(?array $d, array $row): bool {
    return $d !== null && explode("-", $d["order_id"] ?? "")[0] === $row["kode"];
}

// Cek semua percobaan bayar. Kalau QR/VA lama ternyata dibayar, tetap terhitung.
// Status gagal/kedaluwarsa hanya diambil dari percobaan yang terbaru.
function midtrans_cari(array $row): ?array {
    $sekarang = (int)($row["percobaan"] ?? 0);
    $terbaru = null;
    for ($i = $sekarang; $i >= 0; $i--) {
        $d = midtrans_status(midtrans_order_id($row, $i));
        if ((!$d || midtrans_ke_status($d) !== "berhasil") && $i === $sekarang && !empty($row["snap_token"])) {
            $t = midtrans_status_token($row["snap_token"]);
            // Jawaban untuk DANA/QRIS sering tidak memuat order_id (atau isinya berbeda). Token Snap ini dibuat
            // server untuk pesanan ini, jadi jawabannya pasti milik pesanan ini: pakai order_id kita sendiri.
            if ($t !== null) $t["order_id"] = midtrans_order_id($row, $i);
            if (midtrans_milik($t, $row) && (!$d || midtrans_ke_status($t) === "berhasil")) {
                $d = $t;
                if (!isset($d["gross_amount"])) $d["gross_amount"] = $row["total"];   // token dibuat server dengan total ini
            }
        }
        if ($d && midtrans_ke_status($d) === "berhasil") return $d;
        if ($i === $sekarang) $terbaru = $d;
    }
    return $terbaru;
}

// Matikan transaksi di Midtrans (sebisanya; tidak apa-apa kalau gagal)
function midtrans_batalkan(string $orderId): void {
    if (!midtrans_siap()) return;
    $r = midtrans_panggil("POST", midtrans_url_api() . "/v2/" . rawurlencode($orderId) . "/expire");
    if ((int)($r["data"]["status_code"] ?? 0) !== 407) {
        midtrans_panggil("POST", midtrans_url_api() . "/v2/" . rawurlencode($orderId) . "/cancel");
    }
}

// Terjemahkan status Midtrans ke status di tabel pemesanan
function midtrans_ke_status(array $d): string {
    $ts    = $d["transaction_status"] ?? "";
    $fraud = $d["fraud_status"] ?? "";
    switch ($ts) {
        case "settlement": return "berhasil";
        case "capture":    return $fraud === "challenge" ? "menunggu" : "berhasil";
        case "expire":     return "kedaluwarsa";
        case "cancel":     return "dibatalkan";
        case "refund": case "partial_refund": case "chargeback": case "partial_chargeback":
                           return "dibatalkan";
        default:           return "menunggu";   // pending, authorize, deny, failure: masih bisa dicoba lagi
    }
}

// Terapkan hasil dari Midtrans ke database. Mengembalikan status yang sekarang.
// $row = baris pemesanan / topup, $d = jawaban Midtrans (status API / notifikasi yang sudah diverifikasi)
// $tabel = "pemesanan" (tiket) atau "topup"
function midtrans_terapkan(PDO $pdo, array $row, array $d, string $tabel = "pemesanan"): string {
    $tabel = $tabel === "topup" ? "topup" : "pemesanan";   // daftar putih, aman dipakai di SQL
    if (explode("-", $d["order_id"] ?? "")[0] !== $row["kode"]) return $row["status"];
    $lama = $row["status"];
    $baru = midtrans_ke_status($d);

    if ($baru === "berhasil") {
        // nominal yang diterima Midtrans harus sama dengan total di database
        if ((int)round((float)($d["gross_amount"] ?? 0)) !== (int)$row["total"]) return $lama;
        if ($lama !== "berhasil") {
            // "AND status <> 'berhasil'" membuat hanya SATU permintaan yang menang,
            // jadi saldo dan poin tidak bisa tertambah dua kali walau halaman dibuka bersamaan
            $u = $pdo->prepare("UPDATE $tabel SET status = 'berhasil', metode = ?, dibayar_pada = NOW() WHERE id = ? AND status <> 'berhasil'");
            $u->execute([$d["payment_type"] ?? null, $row["id"]]);
            if ($u->rowCount() === 1) midtrans_berhasil($pdo, $row, $tabel);
        }
        return "berhasil";
    }
    if ($lama === "berhasil" && $baru === "dibatalkan") {          // refund / chargeback
        $u = $pdo->prepare("UPDATE $tabel SET status = 'dibatalkan' WHERE id = ? AND status = 'berhasil'");
        $u->execute([$row["id"]]);
        if ($u->rowCount() === 1) midtrans_dibatalkan($pdo, $row, $tabel);
        return "dibatalkan";
    }
    if ($lama === "menunggu" && $baru !== "menunggu") {
        $pdo->prepare("UPDATE $tabel SET status = ? WHERE id = ? AND status = 'menunggu'")->execute([$baru, $row["id"]]);
        return $baru;
    }
    return $lama;
}

// Pembayaran baru diterima: top up menambah saldo, keduanya menambah poin
function midtrans_berhasil(PDO $pdo, array $row, string $tabel): void {
    $uid = (int)$row["user_id"]; $total = (int)$row["total"];
    if ($tabel === "topup") {
        $pdo->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?")->execute([$total, $uid]);
        poin_beri($pdo, $uid, "TOPUP:" . $row["kode"], poin_hitung("topup", $total), "Top up ArrivoPay " . $row["kode"]);
    } else {
        poin_beri($pdo, $uid, "TIKET:" . $row["kode"], poin_hitung("tiket", $total), "Pemesanan tiket " . $row["kode"]);
    }
}

// Pembayaran yang tadinya berhasil di-refund: tarik kembali saldo / poin
function midtrans_dibatalkan(PDO $pdo, array $row, string $tabel): void {
    $uid = (int)$row["user_id"];
    if ($tabel === "topup") {
        $pdo->prepare("UPDATE users SET saldo = GREATEST(saldo - ?, 0) WHERE id = ?")->execute([(int)$row["total"], $uid]);
        poin_cabut($pdo, $uid, "TOPUP:" . $row["kode"], "Top up " . $row["kode"] . " dikembalikan");
    } else {
        poin_cabut($pdo, $uid, "TIKET:" . $row["kode"], "Pemesanan " . $row["kode"] . " dikembalikan");
    }
}

// Cek semua pesanan dan top up "menunggu" milik satu pengguna (dipakai di Tiket Saya dan Top Up).
// Dengan begini tiket / saldo tetap masuk walaupun notifikasi Midtrans tidak sampai ke localhost.
function midtrans_sinkron(PDO $pdo, int $userId, string $tabel = "pemesanan"): void {
    if (!midtrans_siap()) return;
    $tabel = $tabel === "topup" ? "topup" : "pemesanan";
    $q = $pdo->prepare("SELECT * FROM $tabel WHERE user_id = ? AND status = 'menunggu' AND (snap_token IS NOT NULL OR percobaan > 0) ORDER BY dibuat_pada DESC LIMIT 5");
    $q->execute([$userId]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $d = midtrans_cari($row);
        if ($d) midtrans_terapkan($pdo, $row, $d, $tabel);
    }
}


// Ringkasan jawaban Midtrans untuk satu transaksi (hanya ditampilkan di mode sandbox, untuk mencari sebab status tidak berubah)
function midtrans_debug(array $row): string {
    $o = [];
    $ds = midtrans_status(midtrans_order_id($row));
    $o[] = "order_id=" . ($ds ? ($ds["transaction_status"] ?? "-") : "tidak ketemu");
    if (!empty($row["snap_token"])) {
        $r = midtrans_panggil("GET", midtrans_url_snap() . "/snap/v1/transactions/" . rawurlencode($row["snap_token"]) . "/status");
        $s = is_array($r["data"]) ? $r["data"] : [];
        $o[] = "token=HTTP" . $r["http"] . " " . ($s["transaction_status"] ?? "-") . " jml=" . ($s["gross_amount"] ?? "kosong") . " tipe=" . ($s["payment_type"] ?? "-");
        $tid = $s["transaction_id"] ?? "";
        if ($tid !== "") {
            $r3 = midtrans_panggil("GET", midtrans_url_api() . "/v2/" . rawurlencode($tid) . "/status");
            $o[] = "trx=HTTP" . $r3["http"] . " " . ($r3["data"]["transaction_status"] ?? "-");
        }
    }
    $d = midtrans_cari($row);
    $o[] = "cari=" . ($d ? midtrans_ke_status($d) . " jml=" . ($d["gross_amount"] ?? "kosong") . " db=" . $row["total"] : "kosong");
    return implode(" | ", $o);
}