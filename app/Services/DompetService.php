<?php

namespace App\Services;

use PDO;
use PDOException;

class DompetService
{
    public const POIN_TIKET_PER_RP = 1000;
    public const POIN_TOPUP_PER_RP = 10000;
    public const POIN_NILAI_RP = 10;
    public const TUKAR_MIN = 1000;
    public const GAME_MAKS_SEKALI = 100;
    public const GAME_MAKS_HARIAN = 50;
    public const TOPUP_MIN = 10000;
    public const TOPUP_MAX = 2000000;

    public static function fmtRp(int $n): string
    {
        return 'Rp' . number_format($n, 0, ',', '.');
    }

    public static function poinHitung(string $jenis, int $rupiah): int
    {
        $per = $jenis === 'topup' ? self::POIN_TOPUP_PER_RP : self::POIN_TIKET_PER_RP;
        return max(0, intdiv($rupiah, $per));
    }

    public static function poinDibutuhkan(int $rupiah): int
    {
        return (int) ceil($rupiah / self::POIN_NILAI_RP);
    }

    public static function dompetAmbil(PDO $pdo, int $uid): array
    {
        try {
            $q = $pdo->prepare('SELECT saldo, poin FROM users WHERE id = ?');
            $q->execute([$uid]);
            $r = $q->fetch(PDO::FETCH_ASSOC);
            return $r ? [(int) $r['saldo'], (int) $r['poin']] : [0, 0];
        } catch (PDOException $e) {
            return [0, 0];
        }
    }

    public static function poinBeri(PDO $pdo, int $uid, string $ref, int $poin, string $ket): int
    {
        if ($poin <= 0) {
            return 0;
        }
        try {
            $s = $pdo->prepare('INSERT IGNORE INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)');
            $s->execute([$uid, $ref, $poin, $ket]);
            $baru = $s->rowCount() === 1;
            if (!$baru) {
                $d = $pdo->prepare('DELETE FROM poin_log WHERE ref = ?');
                $d->execute(['BATAL:' . $ref]);
                $baru = $d->rowCount() === 1;
            }
            if ($baru) {
                $pdo->prepare('UPDATE users SET poin = poin + ? WHERE id = ?')->execute([$poin, $uid]);
                return $poin;
            }
        } catch (PDOException $e) {
            // Abaikan jika tabel poin belum ada
        }
        return 0;
    }

    public static function poinCabut(PDO $pdo, int $uid, string $ref, string $ket): void
    {
        try {
            $q = $pdo->prepare('SELECT poin FROM poin_log WHERE ref = ?');
            $q->execute([$ref]);
            $poin = (int) $q->fetchColumn();
            if ($poin <= 0) {
                return;
            }
            $s = $pdo->prepare('INSERT IGNORE INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)');
            $s->execute([$uid, 'BATAL:' . $ref, -$poin, $ket]);
            if ($s->rowCount() === 1) {
                $pdo->prepare('UPDATE users SET poin = GREATEST(poin - ?, 0) WHERE id = ?')->execute([$poin, $uid]);
            }
        } catch (PDOException $e) {
        }
    }

    public static function bayarPakaiSaldo(PDO $pdo, array $row): string
    {
        $uid = (int) $row['user_id'];
        $total = (int) $row['total'];
        $s = $pdo->prepare('UPDATE users SET saldo = saldo - ? WHERE id = ? AND saldo >= ?');
        $s->execute([$total, $uid, $total]);
        if ($s->rowCount() !== 1) {
            return 'Saldo ArrivoPay tidak cukup. Top up dulu atau pilih metode lain.';
        }
        $u = $pdo->prepare("UPDATE pemesanan SET status = 'berhasil', metode = 'arrivopay', dibayar_pada = NOW() WHERE id = ? AND status = 'menunggu'");
        $u->execute([$row['id']]);
        if ($u->rowCount() !== 1) {
            $pdo->prepare('UPDATE users SET saldo = saldo + ? WHERE id = ?')->execute([$total, $uid]);
            return 'Pesanan ini sudah tidak bisa dibayar.';
        }
        self::poinBeri($pdo, $uid, 'TIKET:' . $row['kode'], self::poinHitung('tiket', $total), 'Pemesanan tiket ' . $row['kode']);
        return '';
    }

    public static function poinCabutPemesanan(PDO $pdo, int $idPemesanan, int $uid): void
    {
        try {
            $q = $pdo->prepare('SELECT kode, total, metode FROM pemesanan WHERE id = ? AND user_id = ?');
            $q->execute([$idPemesanan, $uid]);
            $r = $q->fetch(PDO::FETCH_ASSOC);
            if (!$r) {
                return;
            }
            self::poinCabut($pdo, $uid, 'TIKET:' . $r['kode'], 'Pemesanan ' . $r['kode'] . ' dibatalkan');
            if ($r['metode'] === 'poin') {
                $butuh = self::poinDibutuhkan((int) $r['total']);
                self::poinBeri($pdo, $uid, 'BALIK:' . $r['kode'], $butuh, 'Poin kembali, tiket ' . $r['kode'] . ' dibatalkan');
            }
            if ($r['metode'] === 'arrivopay') {
                $pdo->prepare('UPDATE users SET saldo = saldo + ? WHERE id = ?')->execute([(int) $r['total'], $uid]);
            }
        } catch (PDOException $e) {
        }
    }

    public static function poinGameHariIni(PDO $pdo, int $uid): int
    {
        $q = $pdo->prepare("SELECT COALESCE(SUM(poin), 0) FROM poin_log WHERE user_id = ? AND ref LIKE 'GAME:%' AND DATE(dibuat_pada) = CURDATE()");
        $q->execute([$uid]);
        return (int) $q->fetchColumn();
    }

    public static function poinDariGame(PDO $pdo, int $uid, string $idMain, int $koin): int
    {
        $poin = min($koin, self::GAME_MAKS_SEKALI, self::GAME_MAKS_HARIAN - self::poinGameHariIni($pdo, $uid));
        return self::poinBeri($pdo, $uid, 'GAME:' . $idMain, $poin, 'Game Kereta Koin');
    }

    public static function tukarKeSaldo(PDO $pdo, int $uid, int $poin): string
    {
        if ($poin < self::TUKAR_MIN) {
            return 'Minimal penukaran ' . self::TUKAR_MIN . ' poin.';
        }
        $rp = $poin * self::POIN_NILAI_RP;
        $s = $pdo->prepare('UPDATE users SET poin = poin - ?, saldo = saldo + ? WHERE id = ? AND poin >= ?');
        $s->execute([$poin, $rp, $uid, $poin]);
        if ($s->rowCount() !== 1) {
            return 'Poin kamu tidak cukup.';
        }
        $pdo->prepare('INSERT INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)')
            ->execute([$uid, 'TUKAR:' . bin2hex(random_bytes(8)), -$poin, 'Ditukar ke ArrivoPay ' . self::fmtRp($rp)]);
        return '';
    }

    public static function bayarPakaiPoin(PDO $pdo, int $uid, int $idPemesanan): string
    {
        $q = $pdo->prepare("SELECT kode, total FROM pemesanan WHERE id = ? AND user_id = ? AND status = 'menunggu' AND tanggal_berangkat >= CURDATE()");
        $q->execute([$idPemesanan, $uid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return 'Pesanan ini sudah tidak bisa dibayar.';
        }
        $butuh = self::poinDibutuhkan((int) $r['total']);
        $s = $pdo->prepare('UPDATE users SET poin = poin - ? WHERE id = ? AND poin >= ?');
        $s->execute([$butuh, $uid, $butuh]);
        if ($s->rowCount() !== 1) {
            return 'Poin kamu tidak cukup.';
        }
        $u = $pdo->prepare("UPDATE pemesanan SET status = 'berhasil', metode = 'poin', dibayar_pada = NOW() WHERE id = ? AND status = 'menunggu'");
        $u->execute([$idPemesanan]);
        if ($u->rowCount() !== 1) {
            $pdo->prepare('UPDATE users SET poin = poin + ? WHERE id = ?')->execute([$butuh, $uid]);
            return 'Pesanan ini sudah tidak bisa dibayar.';
        }
        $pdo->prepare('INSERT INTO poin_log (user_id, ref, poin, keterangan) VALUES (?, ?, ?, ?)')
            ->execute([$uid, 'TUKAR:' . $r['kode'], -$butuh, 'Bayar tiket ' . $r['kode'] . ' pakai poin']);
        return '';
    }
}
