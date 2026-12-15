<?php
// dompet.php - saldo ArrivoPay dan poin. Dipakai oleh midtrans.php, topup*.php, index.php, tiket.php.

// ===== ATURAN POIN (ubah angkanya di sini) =====
const POIN_TIKET_PER_RP = 1000;    // pesan tiket : 1 poin tiap Rp1.000
const POIN_TOPUP_PER_RP = 10000;   // top up      : 1 poin tiap Rp10.000
const TOPUP_MIN = 10000;           // top up minimal Rp10.000
const TOPUP_MAX = 2000000;         // top up maksimal Rp2.000.000
// ===============================================

function fmt_rp(int $n): string { return "Rp" . number_format($n, 0, ",", "."); }

// jenis: "tiket" atau "topup"
function poin_hitung(string $jenis, int $rupiah): int {
    $per = $jenis === "topup" ? POIN_TOPUP_PER_RP : POIN_TIKET_PER_RP;
    return max(0, intdiv($rupiah, $per));
}

// [saldo, poin] milik pengguna. Kalau kolomnya belum ada (SQL belum dijalankan) hasilnya [0, 0].
function dompet_ambil(PDO $pdo, int $uid): array {
    try {
        $q = $pdo->prepare("SELECT saldo, poin FROM users WHERE id = ?");
        $q->execute([$uid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return $r ? [(int)$r["saldo"], (int)$r["poin"]] : [0, 0];
    } catch (PDOException $e) { return [0, 0]; }
}

// Beri poin. $ref unik per transaksi (mis. "TIKET:ARV123"), jadi aman dipanggil berulang.
function poin_beri(PDO $pdo, int $uid, string $ref, int $poin, string $ket): int {
    if ($poin <= 0) return 0;
    try {
        $s = $pdo->prepare("INSERT IGNORE INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)");
        $s->execute([$uid, $ref, $poin, $ket]);
        $baru = $s->rowCount() === 1;
        if (!$baru) {   // pernah dicabut (batal / refund) lalu ternyata dibayar lagi: hidupkan kembali
            $d = $pdo->prepare("DELETE FROM poin_log WHERE ref = ?");
            $d->execute(["BATAL:" . $ref]);
            $baru = $d->rowCount() === 1;
        }
        if ($baru) {
            $pdo->prepare("UPDATE users SET poin = poin + ? WHERE id = ?")->execute([$poin, $uid]);
            return $poin;
        }
    } catch (PDOException $e) { /* tabel poin belum dibuat: pembayaran tetap jalan */ }
    return 0;
}

// Cabut poin sebuah transaksi (tiket dibatalkan / refund).
function poin_cabut(PDO $pdo, int $uid, string $ref, string $ket): void {
    try {
        $q = $pdo->prepare("SELECT poin FROM poin_log WHERE ref = ?");
        $q->execute([$ref]);
        $poin = (int)$q->fetchColumn();
        if ($poin <= 0) return;
        $s = $pdo->prepare("INSERT IGNORE INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)");
        $s->execute([$uid, "BATAL:" . $ref, -$poin, $ket]);
        if ($s->rowCount() === 1) {
            $pdo->prepare("UPDATE users SET poin = GREATEST(poin - ?, 0) WHERE id = ?")->execute([$poin, $uid]);
        }
    } catch (PDOException $e) { }
}

// Bayar tiket pakai saldo ArrivoPay. Hasil: "" kalau berhasil, selain itu pesan error.
function bayar_pakai_saldo(PDO $pdo, array $row): string {
    $uid = (int)$row["user_id"]; $total = (int)$row["total"];
    // potong saldo hanya kalau cukup (satu perintah, jadi tidak bisa minus walau diklik dua kali)
    $s = $pdo->prepare("UPDATE users SET saldo = saldo - ? WHERE id = ? AND saldo >= ?");
    $s->execute([$total, $uid, $total]);
    if ($s->rowCount() !== 1) return "Saldo ArrivoPay tidak cukup. Top up dulu atau pilih metode lain.";
    $u = $pdo->prepare("UPDATE pemesanan SET status = 'berhasil', metode = 'arrivopay', dibayar_pada = NOW() WHERE id = ? AND status = 'menunggu'");
    $u->execute([$row["id"]]);
    if ($u->rowCount() !== 1) {   // pesanan ternyata sudah bukan "menunggu": saldo dikembalikan
        $pdo->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?")->execute([$total, $uid]);
        return "Pesanan ini sudah tidak bisa dibayar.";
    }
    poin_beri($pdo, $uid, "TIKET:" . $row["kode"], poin_hitung("tiket", $total), "Pemesanan tiket " . $row["kode"]);
    return "";
}

// Dipanggil saat pengguna membatalkan tiket yang sudah dibayar:
// poin ditarik, dan kalau dibayar pakai saldo ArrivoPay, saldonya dikembalikan.
function poin_cabut_pemesanan(PDO $pdo, int $idPemesanan, int $uid): void {
    try {
        $q = $pdo->prepare("SELECT kode, total, metode FROM pemesanan WHERE id = ? AND user_id = ?");
        $q->execute([$idPemesanan, $uid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r) return;
        poin_cabut($pdo, $uid, "TIKET:" . $r["kode"], "Pemesanan " . $r["kode"] . " dibatalkan");
        if ($r["metode"] === "arrivopay") {
            $pdo->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?")->execute([(int)$r["total"], $uid]);
        }
    } catch (PDOException $e) { }
}