<?php
// dompet.php - saldo ArrivoPay dan poin. Dipakai oleh midtrans.php, topup*.php, index.php, tiket.php.

// ===== ATURAN POIN (ubah angkanya di sini) =====
const POIN_TIKET_PER_RP = 1000;    // pesan tiket : 1 poin tiap Rp1.000
const POIN_TOPUP_PER_RP = 10000;   // top up      : 1 poin tiap Rp10.000
const POIN_NILAI_RP = 10;           // nilai tukar : 1 poin = Rp10 (1.000 poin = Rp10.000)
const TUKAR_MIN = 1000;             // tukar ke ArrivoPay minimal 1.000 poin
const GAME_MAKS_SEKALI = 100;       // koin game maksimal yang dihitung per permainan
const GAME_MAKS_HARIAN = 50;        // poin dari game maksimal per hari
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
        if ($r["metode"] === "poin") {   // dibayar pakai poin: poinnya dikembalikan (sekali saja)
            $butuh = poin_dibutuhkan((int)$r["total"]);
            poin_beri($pdo, $uid, "BALIK:" . $r["kode"], $butuh, "Poin kembali, tiket " . $r["kode"] . " dibatalkan");
        }
        if ($r["metode"] === "arrivopay") {
            $pdo->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?")->execute([(int)$r["total"], $uid]);
        }
    } catch (PDOException $e) { }
}

// Poin yang sudah didapat dari game hari ini.
function poin_game_hari_ini(PDO $pdo, int $uid): int {
    $q = $pdo->prepare("SELECT COALESCE(SUM(poin), 0) FROM poin_log WHERE user_id = ? AND ref LIKE 'GAME:%' AND DATE(dibuat_pada) = CURDATE()");
    $q->execute([$uid]);
    return (int)$q->fetchColumn();
}

// Koin game jadi poin (1 koin = 1 poin), dibatasi per hari. Hasil: poin yang benar-benar masuk.
function poin_dari_game(PDO $pdo, int $uid, string $idMain, int $koin): int {
    $poin = min($koin, GAME_MAKS_SEKALI, GAME_MAKS_HARIAN - poin_game_hari_ini($pdo, $uid));
    return poin_beri($pdo, $uid, "GAME:" . $idMain, $poin, "Game Kereta Koin");
}

function poin_dibutuhkan(int $rupiah): int { return (int)ceil($rupiah / POIN_NILAI_RP); }

// Tukar poin jadi saldo ArrivoPay. Hasil: "" kalau berhasil.
function tukar_ke_saldo(PDO $pdo, int $uid, int $poin): string {
    if ($poin < TUKAR_MIN) return "Minimal penukaran " . TUKAR_MIN . " poin.";
    $rp = $poin * POIN_NILAI_RP;
    $s = $pdo->prepare("UPDATE users SET poin = poin - ?, saldo = saldo + ? WHERE id = ? AND poin >= ?");
    $s->execute([$poin, $rp, $uid, $poin]);
    if ($s->rowCount() !== 1) return "Poin kamu tidak cukup.";
    $pdo->prepare("INSERT INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)")
        ->execute([$uid, "TUKAR:" . bin2hex(random_bytes(8)), -$poin, "Ditukar ke ArrivoPay " . fmt_rp($rp)]);
    return "";
}

// Bayar penuh satu tiket berstatus "menunggu" pakai poin. Hasil: "" kalau berhasil.
function bayar_pakai_poin(PDO $pdo, int $uid, int $idPemesanan): string {
    $q = $pdo->prepare("SELECT kode, total FROM pemesanan WHERE id = ? AND user_id = ? AND status = 'menunggu' AND tanggal_berangkat >= CURDATE()");
    $q->execute([$idPemesanan, $uid]);
    $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) return "Pesanan ini sudah tidak bisa dibayar.";
    $butuh = poin_dibutuhkan((int)$r["total"]);
    $s = $pdo->prepare("UPDATE users SET poin = poin - ? WHERE id = ? AND poin >= ?");
    $s->execute([$butuh, $uid, $butuh]);
    if ($s->rowCount() !== 1) return "Poin kamu tidak cukup.";
    $u = $pdo->prepare("UPDATE pemesanan SET status = 'berhasil', metode = 'poin', dibayar_pada = NOW() WHERE id = ? AND status = 'menunggu'");
    $u->execute([$idPemesanan]);
    if ($u->rowCount() !== 1) {
        $pdo->prepare("UPDATE users SET poin = poin + ? WHERE id = ?")->execute([$butuh, $uid]);
        return "Pesanan ini sudah tidak bisa dibayar.";
    }
    $pdo->prepare("INSERT INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)")
        ->execute([$uid, "TUKAR:" . $r["kode"], -$butuh, "Bayar tiket " . $r["kode"] . " pakai poin"]);
    return "";
}