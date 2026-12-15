<?php
// admin_lib.php - fungsi bantu login admin (OTP lewat email + penguncian percobaan salah)

const ADMIN_OTP_MENIT   = 5;    // kode OTP berlaku 5 menit
const ADMIN_MAKS_GAGAL  = 5;    // salah sandi / OTP berturut-turut sebelum dikunci
const ADMIN_KUNCI_MENIT = 15;   // lama dikunci

function admin_config(): array {
    $f = __DIR__ . "/config_admin.php";
    if (!is_file($f)) return [];
    require $f;
    return [
        "pengirim" => $ADMIN_PENGIRIM ?? "", "sandi" => $ADMIN_APP_PASSWORD ?? "",
        "ke" => $ADMIN_OTP_KE ?? "", "dev" => !empty($ADMIN_MODE_DEV),
    ];
}

// Apakah email ini milik admin? (dipakai supaya email admin tidak bisa didaftarkan sebagai pengguna biasa)
function admin_email_ada(PDO $pdo, string $email): bool {
    try {
        $q = $pdo->prepare("SELECT 1 FROM admin WHERE email = ?");
        $q->execute([$email]);
        return (bool)$q->fetchColumn();
    } catch (PDOException $e) { return false; }   // tabel admin belum dibuat
}

function admin_cari(PDO $pdo, string $email): ?array {
    try {
        $q = $pdo->prepare("SELECT * FROM admin WHERE email = ?");
        $q->execute([$email]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) { return null; }
}

// Sisa menit penguncian (0 = tidak dikunci)
function admin_sisa_kunci(PDO $pdo, int $id): int {
    $q = $pdo->prepare("SELECT GREATEST(0, CEIL(TIMESTAMPDIFF(SECOND, NOW(), terkunci_sampai) / 60)) FROM admin WHERE id = ? AND terkunci_sampai IS NOT NULL");
    $q->execute([$id]);
    return (int)$q->fetchColumn();
}

function admin_catat_gagal(PDO $pdo, int $id): void {
    $pdo->prepare("UPDATE admin SET gagal = gagal + 1 WHERE id = ?")->execute([$id]);
    $pdo->prepare("UPDATE admin SET gagal = 0, terkunci_sampai = DATE_ADD(NOW(), INTERVAL " . ADMIN_KUNCI_MENIT . " MINUTE) WHERE id = ? AND gagal >= " . ADMIN_MAKS_GAGAL)->execute([$id]);
}

function admin_reset_gagal(PDO $pdo, int $id): void {
    $pdo->prepare("UPDATE admin SET gagal = 0, terkunci_sampai = NULL WHERE id = ?")->execute([$id]);
}

// Kirim email lewat SMTP Gmail (sama seperti di lupa.php, namanya dibedakan supaya tidak bentrok)
function admin_kirim_email(string $user, string $pass, string $to, string $toName, string $subject, string $html, string &$err): bool {
    $ctx = stream_context_create(["ssl" => ["peer_name" => "smtp.gmail.com"]]);
    $fp = @stream_socket_client("tcp://smtp.gmail.com:587", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { $err = "Tidak bisa terhubung ke smtp.gmail.com ($errstr)"; return false; }
    stream_set_timeout($fp, 15);
    $baca = function () use ($fp) {
        $r = "";
        while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (isset($l[3]) && $l[3] === " ") break; }
        return $r;
    };
    $cmd = function ($perintah, $kode) use ($fp, $baca, &$err) {
        if ($perintah !== null) fwrite($fp, $perintah . "\r\n");
        $r = $baca();
        if (substr($r, 0, 3) !== (string)$kode) { $err = trim($r); return false; }
        return true;
    };
    if (!$cmd(null, 220)) return false;
    if (!$cmd("EHLO localhost", 250)) return false;
    if (!$cmd("STARTTLS", 220)) return false;
    if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $err = "Gagal mengaktifkan TLS (cek ekstensi openssl di PHP)"; return false; }
    if (!$cmd("EHLO localhost", 250)) return false;
    if (!$cmd("AUTH LOGIN", 334)) return false;
    if (!$cmd(base64_encode($user), 334)) return false;
    if (!$cmd(base64_encode($pass), 235)) { $err = "Login Gmail gagal. Cek email pengirim dan App Password. (" . $err . ")"; return false; }
    if (!$cmd("MAIL FROM:<$user>", 250)) return false;
    if (!$cmd("RCPT TO:<$to>", 250)) return false;
    if (!$cmd("DATA", 354)) return false;
    $pesan  = "Date: " . date("r") . "\r\n";
    $pesan .= "From: =?UTF-8?B?" . base64_encode("Arrivo") . "?= <$user>\r\n";
    $pesan .= "To: =?UTF-8?B?" . base64_encode($toName) . "?= <$to>\r\n";
    $pesan .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $pesan .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
    $pesan .= chunk_split(base64_encode($html)) . "\r\n.";
    if (!$cmd($pesan, 250)) return false;
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return true;
}

// Buat OTP baru, simpan (hash-nya) di sesi, lalu kirim ke email Arrivo.
// Hasil: [berhasilKirim, pesanError, otpUntukModeDev]
function admin_kirim_otp(array $admin): array {
    $c = admin_config();
    if (!$c || $c["sandi"] === "" || strpos($c["sandi"], "ISI_APP_PASSWORD") !== false) {
        return [false, "App Password belum diisi di config_admin.php.", ""];
    }
    $otp = (string)random_int(100000, 999999);
    $_SESSION["admin_otp"] = [
        "id" => (int)$admin["id"], "nama" => $admin["nama"], "email" => $admin["email"],
        "hash" => password_hash($otp, PASSWORD_DEFAULT),
        "ke" => $c["ke"], "exp" => time() + ADMIN_OTP_MENIT * 60, "kirim" => time(),
    ];
    $isi = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">'
         . '<h2 style="color:#0b3d91">Arrivo Admin</h2>'
         . '<p>Ada percobaan masuk ke panel admin dengan akun <b>' . htmlspecialchars($admin["email"]) . '</b>.</p>'
         . '<p>Kode OTP:</p>'
         . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#e8590c">' . $otp . '</p>'
         . '<p>Berlaku <b>' . ADMIN_OTP_MENIT . ' menit</b>. Jangan bagikan ke siapa pun.</p>'
         . '<p style="color:#667085;font-size:13px">Kalau bukan kamu yang mencoba masuk, abaikan email ini.</p></div>';
    $err = "";
    $ok = admin_kirim_email($c["pengirim"], $c["sandi"], $c["ke"], "Admin Arrivo", "Kode OTP admin Arrivo", $isi, $err);
    return [$ok, $err, $c["dev"] ? $otp : ""];
}