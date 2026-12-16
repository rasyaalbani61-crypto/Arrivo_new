<?php

namespace App\Services;

class SmtpMailerService
{
    public static function kirim(string $user, string $pass, string $to, string $toName, string $subject, string $html, string &$err): bool
    {
        $ctx = stream_context_create(['ssl' => ['peer_name' => 'smtp.gmail.com']]);
        $fp = @stream_socket_client('tcp://smtp.gmail.com:587', $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $err = "Tidak bisa terhubung ke smtp.gmail.com ($errstr)";
            return false;
        }
        stream_set_timeout($fp, 15);

        $baca = function () use ($fp) {
            $r = '';
            while (($l = fgets($fp, 515)) !== false) {
                $r .= $l;
                if (isset($l[3]) && $l[3] === ' ') {
                    break;
                }
            }
            return $r;
        };

        $cmd = function ($perintah, $kode) use ($fp, $baca, &$err) {
            if ($perintah !== null) {
                fwrite($fp, $perintah . "\r\n");
            }
            $r = $baca();
            if (substr($r, 0, 3) !== (string) $kode) {
                $err = trim($r);
                return false;
            }
            return true;
        };

        if (!$cmd(null, 220)) return false;
        if (!$cmd('EHLO localhost', 250)) return false;
        if (!$cmd('STARTTLS', 220)) return false;
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $err = 'Gagal mengaktifkan TLS (cek ekstensi openssl di PHP)';
            return false;
        }
        if (!$cmd('EHLO localhost', 250)) return false;
        if (!$cmd('AUTH LOGIN', 334)) return false;
        if (!$cmd(base64_encode($user), 334)) return false;
        if (!$cmd(base64_encode($pass), 235)) {
            $err = 'Login Gmail gagal. Cek email pengirim dan App Password. (' . $err . ')';
            return false;
        }
        if (!$cmd("MAIL FROM:<$user>", 250)) return false;
        if (!$cmd("RCPT TO:<$to>", 250)) return false;
        if (!$cmd('DATA', 354)) return false;

        $pesan  = 'Date: ' . date('r') . "\r\n";
        $pesan .= 'From: =?UTF-8?B?' . base64_encode('Arrivo') . "?= <$user>\r\n";
        $pesan .= 'To: =?UTF-8?B?' . base64_encode($toName) . "?= <$to>\r\n";
        $pesan .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n";
        $pesan .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $pesan .= chunk_split(base64_encode($html)) . "\r\n.";
        if (!$cmd($pesan, 250)) return false;

        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    }
}
