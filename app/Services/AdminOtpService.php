<?php

namespace App\Services;

use PDO;
use PDOException;

class AdminOtpService
{
    public const OTP_MENIT = 5;
    public const MAKS_GAGAL = 5;
    public const KUNCI_MENIT = 15;

    public static function emailAda(PDO $pdo, string $email): bool
    {
        try {
            $q = $pdo->prepare('SELECT 1 FROM admin WHERE email = ?');
            $q->execute([$email]);
            return (bool) $q->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function cari(PDO $pdo, string $email): ?array
    {
        try {
            $q = $pdo->prepare('SELECT * FROM admin WHERE email = ?');
            $q->execute([$email]);
            return $q->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function sisaKunci(PDO $pdo, int $id): int
    {
        $q = $pdo->prepare('SELECT GREATEST(0, CEIL(TIMESTAMPDIFF(SECOND, NOW(), terkunci_sampai) / 60)) FROM admin WHERE id = ? AND terkunci_sampai IS NOT NULL');
        $q->execute([$id]);
        return (int) $q->fetchColumn();
    }

    public static function catatGagal(PDO $pdo, int $id): void
    {
        $pdo->prepare('UPDATE admin SET gagal = gagal + 1 WHERE id = ?')->execute([$id]);
        $pdo->prepare('UPDATE admin SET gagal = 0, terkunci_sampai = DATE_ADD(NOW(), INTERVAL ' . self::KUNCI_MENIT . ' MINUTE) WHERE id = ? AND gagal >= ' . self::MAKS_GAGAL)->execute([$id]);
    }

    public static function resetGagal(PDO $pdo, int $id): void
    {
        $pdo->prepare('UPDATE admin SET gagal = 0, terkunci_sampai = NULL WHERE id = ?')->execute([$id]);
    }

    public static function kirimOtp(array $admin): array
    {
        $c = config('arrivo.admin_otp');
        $otp = (string) random_int(100000, 999999);
        session([
            'admin_otp' => [
                'id'    => (int) $admin['id'],
                'nama'  => $admin['nama'],
                'email' => $admin['email'],
                'hash'  => password_hash($otp, PASSWORD_DEFAULT),
                'ke'    => $c['ke'] ?? $admin['email'],
                'exp'   => time() + self::OTP_MENIT * 60,
                'kirim' => time(),
            ],
        ]);

        if (!$c || empty($c['app_password']) || strpos((string) $c['app_password'], 'ISI_APP_PASSWORD') !== false) {
            if (!empty($c['mode_dev'])) {
                return [false, 'App Password belum diisi di .env', $otp];
            }
            session()->forget('admin_otp');
            return [false, 'App Password belum diisi di file .env (ARRIVO_ADMIN_APP_PASSWORD).', ''];
        }

        $isi = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">'
             . '<h2 style="color:#0b3d91">Arrivo Admin</h2>'
             . '<p>Ada percobaan masuk ke panel admin dengan akun <b>' . htmlspecialchars($admin['email']) . '</b>.</p>'
             . '<p>Kode OTP:</p>'
             . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#e8590c">' . $otp . '</p>'
             . '<p>Berlaku <b>' . self::OTP_MENIT . ' menit</b>. Jangan bagikan ke siapa pun.</p>'
             . '<p style="color:#667085;font-size:13px">Kalau bukan kamu yang mencoba masuk, abaikan email ini.</p></div>';

        $err = '';
        $ok = SmtpMailerService::kirim($c['pengirim'], $c['app_password'], $c['ke'], 'Admin Arrivo', 'Kode OTP admin Arrivo', $isi, $err);
        return [$ok, $err, !empty($c['mode_dev']) ? $otp : ''];
    }
}
