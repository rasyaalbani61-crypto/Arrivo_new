<?php

namespace App\Services;

use PDO;

class MidtransService
{
    public static function siap(): bool
    {
        $serverKey = (string) config('arrivo.midtrans.server_key');
        $clientKey = (string) config('arrivo.midtrans.client_key');
        $kosong = fn ($k) => trim($k) === '' || stripos($k, 'ISI_') !== false || stripos($k, 'XXXX') !== false;
        return !$kosong($serverKey) && !$kosong($clientKey);
    }

    public static function urlSnap(): string
    {
        return config('arrivo.midtrans.production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    public static function urlApi(): string
    {
        return config('arrivo.midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    public static function snapJs(): string
    {
        return self::urlSnap() . '/snap/snap.js';
    }

    public static function panggil(string $metode, string $url, ?array $body = null): array
    {
        $serverKey = (string) config('arrivo.midtrans.server_key');
        $verifySsl = (bool) config('arrivo.midtrans.verify_ssl');
        $ch = curl_init($url);
        $opt = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CUSTOMREQUEST  => $metode,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode($serverKey . ':'),
            ],
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ];
        if ($body !== null) {
            $opt[CURLOPT_POSTFIELDS] = json_encode($body);
        }
        curl_setopt_array($ch, $opt);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($res === false) {
            return ['ok' => false, 'http' => 0, 'data' => null, 'error' => 'Tidak bisa terhubung ke Midtrans: ' . $err];
        }
        $data = json_decode($res, true);
        $data = is_array($data) ? $data : null;
        $pesan = '';
        if ($http < 200 || $http >= 300) {
            $pesan = $data['error_messages'][0] ?? $data['status_message'] ?? ('Midtrans membalas HTTP ' . $http);
        }
        return ['ok' => $http >= 200 && $http < 300, 'http' => $http, 'data' => $data, 'error' => $pesan];
    }

    public static function buatToken(array $p): array
    {
        if (!self::siap()) {
            return [null, 'Kunci Midtrans belum diisi di file .env (MIDTRANS_SERVER_KEY & MIDTRANS_CLIENT_KEY).'];
        }
        $total = (int) $p['total'];
        $jml = max(1, (int) ($p['jumlah_penumpang'] ?? 1));
        $nama = isset($p['item_nama'])
            ? mb_substr($p['item_nama'], 0, 50)
            : mb_substr('Tiket KA ' . $p['asal'] . ' - ' . $p['tujuan'] . ' (' . ($p['kelas'] ?? 'Antar Kota') . ')', 0, 50);

        $item = ($total % $jml === 0)
            ? ['id' => $p['kode'], 'price' => intdiv($total, $jml), 'quantity' => $jml, 'name' => $nama]
            : ['id' => $p['kode'], 'price' => $total, 'quantity' => 1, 'name' => $nama];

        $body = [
            'transaction_details' => ['order_id' => self::orderId($p), 'gross_amount' => $total],
            'item_details'        => [$item],
            'customer_details'    => [
                'first_name' => mb_substr((string) $p['nama_pemesan'], 0, 100),
                'email'      => (string) $p['email'],
                'phone'      => (string) $p['no_hp'],
            ],
        ];
        $dengan = $body;
        $routeName = ($p['selesai'] ?? 'bayar_selesai') === 'topup_selesai' ? 'topup_selesai' : 'bayar_selesai';
        $dengan['callbacks'] = ['finish' => url('/' . $routeName) . '?kode=' . rawurlencode($p['kode'])];

        $r = self::panggil('POST', self::urlSnap() . '/snap/v1/transactions', $dengan);
        if (!($r['ok'] && !empty($r['data']['token']))) {
            $r = self::panggil('POST', self::urlSnap() . '/snap/v1/transactions', $body);
        }
        if ($r['ok'] && !empty($r['data']['token'])) {
            return [$r['data']['token'], ''];
        }
        return [null, $r['error'] !== '' ? $r['error'] : 'Gagal membuat transaksi di Midtrans.'];
    }

    public static function status(string $orderId): ?array
    {
        if (!self::siap()) {
            return null;
        }
        $r = self::panggil('GET', self::urlApi() . '/v2/' . rawurlencode($orderId) . '/status');
        return (is_array($r['data']) && isset($r['data']['transaction_status'])) ? $r['data'] : null;
    }

    public static function orderId(array $row, ?int $ke = null): string
    {
        $ke = $ke ?? (int) ($row['percobaan'] ?? 0);
        return $ke > 0 ? $row['kode'] . '-' . $ke : $row['kode'];
    }

    public static function statusToken(string $token): ?array
    {
        $r = self::panggil('GET', self::urlSnap() . '/snap/v1/transactions/' . rawurlencode($token) . '/status');
        $s = is_array($r['data']) ? $r['data'] : null;
        $id = $s['transaction_id'] ?? '';
        $d = $id !== '' ? self::status($id) : null;
        $t = ($s && isset($s['transaction_status'], $s['order_id'])) ? $s : null;
        if ($d && self::keStatus($d) === 'berhasil') return $d;
        if ($t && self::keStatus($t) === 'berhasil') return $t;
        return $d ?? $t;
    }

    public static function milik(?array $d, array $row): bool
    {
        return $d !== null && explode('-', $d['order_id'] ?? '')[0] === $row['kode'];
    }

    public static function cari(array $row): ?array
    {
        $sekarang = (int) ($row['percobaan'] ?? 0);
        $terbaru = null;
        for ($i = $sekarang; $i >= 0; $i--) {
            $d = self::status(self::orderId($row, $i));
            if ((!$d || self::keStatus($d) !== 'berhasil') && $i === $sekarang && !empty($row['snap_token'])) {
                $t = self::statusToken($row['snap_token']);
                if ($t !== null) {
                    $t['order_id'] = self::orderId($row, $i);
                }
                if (self::milik($t, $row) && (!$d || self::keStatus($t) === 'berhasil')) {
                    $d = $t;
                    if (!isset($d['gross_amount'])) {
                        $d['gross_amount'] = $row['total'];
                    }
                }
            }
            if ($d && self::keStatus($d) === 'berhasil') return $d;
            if ($i === $sekarang) $terbaru = $d;
        }
        return $terbaru;
    }

    public static function batalkan(string $orderId): void
    {
        if (!self::siap()) {
            return;
        }
        $r = self::panggil('POST', self::urlApi() . '/v2/' . rawurlencode($orderId) . '/expire');
        if ((int) ($r['data']['status_code'] ?? 0) !== 407) {
            self::panggil('POST', self::urlApi() . '/v2/' . rawurlencode($orderId) . '/cancel');
        }
    }

    public static function keStatus(array $d): string
    {
        $ts = $d['transaction_status'] ?? '';
        $fraud = $d['fraud_status'] ?? '';
        return match ($ts) {
            'settlement' => 'berhasil',
            'capture' => $fraud === 'challenge' ? 'menunggu' : 'berhasil',
            'expire' => 'kedaluwarsa',
            'cancel', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'dibatalkan',
            default => 'menunggu',
        };
    }

    public static function terapkan(PDO $pdo, array $row, array $d, string $tabel = 'pemesanan'): string
    {
        $tabel = $tabel === 'topup' ? 'topup' : 'pemesanan';
        if (explode('-', $d['order_id'] ?? '')[0] !== $row['kode']) {
            return $row['status'];
        }
        $lama = $row['status'];
        $baru = self::keStatus($d);

        if ($baru === 'berhasil') {
            if ((int) round((float) ($d['gross_amount'] ?? 0)) !== (int) $row['total']) {
                return $lama;
            }
            if ($lama !== 'berhasil') {
                $u = $pdo->prepare("UPDATE $tabel SET status = 'berhasil', metode = ?, dibayar_pada = NOW() WHERE id = ? AND status <> 'berhasil'");
                $u->execute([$d['payment_type'] ?? null, $row['id']]);
                if ($u->rowCount() === 1) {
                    self::berhasil($pdo, $row, $tabel);
                }
            }
            return 'berhasil';
        }
        if ($lama === 'berhasil' && $baru === 'dibatalkan') {
            $u = $pdo->prepare("UPDATE $tabel SET status = 'dibatalkan' WHERE id = ? AND status = 'berhasil'");
            $u->execute([$row['id']]);
            if ($u->rowCount() === 1) {
                self::dibatalkan($pdo, $row, $tabel);
            }
            return 'dibatalkan';
        }
        if ($lama === 'menunggu' && $baru !== 'menunggu') {
            $pdo->prepare("UPDATE $tabel SET status = ? WHERE id = ? AND status = 'menunggu'")->execute([$baru, $row['id']]);
            return $baru;
        }
        return $lama;
    }

    private static function berhasil(PDO $pdo, array $row, string $tabel): void
    {
        $uid = (int) $row['user_id'];
        $total = (int) $row['total'];
        if ($tabel === 'topup') {
            $pdo->prepare('UPDATE users SET saldo = saldo + ? WHERE id = ?')->execute([$total, $uid]);
            DompetService::poinBeri($pdo, $uid, 'TOPUP:' . $row['kode'], DompetService::poinHitung('topup', $total), 'Top up ArrivoPay ' . $row['kode']);
        } else {
            DompetService::poinBeri($pdo, $uid, 'TIKET:' . $row['kode'], DompetService::poinHitung('tiket', $total), 'Pemesanan tiket ' . $row['kode']);
        }
    }

    private static function dibatalkan(PDO $pdo, array $row, string $tabel): void
    {
        $uid = (int) $row['user_id'];
        if ($tabel === 'topup') {
            $pdo->prepare('UPDATE users SET saldo = GREATEST(saldo - ?, 0) WHERE id = ?')->execute([(int) $row['total'], $uid]);
            DompetService::poinCabut($pdo, $uid, 'TOPUP:' . $row['kode'], 'Top up ' . $row['kode'] . ' dikembalikan');
        } else {
            DompetService::poinCabut($pdo, $uid, 'TIKET:' . $row['kode'], 'Pemesanan ' . $row['kode'] . ' dikembalikan');
        }
    }

    public static function sinkron(PDO $pdo, int $userId, string $tabel = 'pemesanan'): void
    {
        if (!self::siap()) {
            return;
        }
        $tabel = $tabel === 'topup' ? 'topup' : 'pemesanan';
        $q = $pdo->prepare("SELECT * FROM $tabel WHERE user_id = ? AND status = 'menunggu' AND (snap_token IS NOT NULL OR percobaan > 0) ORDER BY dibuat_pada DESC LIMIT 5");
        $q->execute([$userId]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $d = self::cari($row);
            if ($d) {
                self::terapkan($pdo, $row, $d, $tabel);
            }
        }
    }

    public static function debug(array $row): string
    {
        $o = [];
        $ds = self::status(self::orderId($row));
        $o[] = 'order_id=' . ($ds ? ($ds['transaction_status'] ?? '-') : 'tidak ketemu');
        if (!empty($row['snap_token'])) {
            $r = self::panggil('GET', self::urlSnap() . '/snap/v1/transactions/' . rawurlencode($row['snap_token']) . '/status');
            $s = is_array($r['data']) ? $r['data'] : [];
            $o[] = 'token=HTTP' . $r['http'] . ' ' . ($s['transaction_status'] ?? '-') . ' jml=' . ($s['gross_amount'] ?? 'kosong') . ' tipe=' . ($s['payment_type'] ?? '-');
        }
        $d = self::cari($row);
        $o[] = 'cari=' . ($d ? self::keStatus($d) . ' jml=' . ($d['gross_amount'] ?? 'kosong') . ' db=' . $row['total'] : 'kosong');
        return implode(' | ', $o);
    }
}
