<?php
// ================= PENGATURAN =================
$GMAIL_USER         = "rasyaalbani61@gmail.com";   // GANTI: Gmail pengirim
$GMAIL_APP_PASSWORD = "ugawtkmxywmzvmny";          // GANTI kalau kamu buat yang baru (tanpa spasi)
$MODE_DEV           = true;                        // true = kalau email gagal, OTP ditampilkan di layar (untuk tes)
// ==============================================

function kirim_email($user, $pass, $to, $toName, $subject, $html, &$err) {
    $ctx = stream_context_create(["ssl" => ["verify_peer" => false, "verify_peer_name" => false]]);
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

require __DIR__ . "/auth.php";
wajib_tamu();
try {
    $pdo = new PDO("mysql:host=localhost;dbname=arrivo;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// tombol "ganti email / kirim ulang"
if (isset($_GET["ulang"])) {
    unset($_SESSION["reset_email"]);
    header("Location: lupa.php"); exit;
}

$pesan = "";
$tipe  = "error";
$step  = isset($_SESSION["reset_email"]) ? 2 : 1;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // ========== STEP 1: kirim OTP ==========
    if (isset($_POST["kirim"])) {
        $email = trim($_POST["email"] ?? "");

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan = "Format email belum benar.";
        } else {
            $q = $pdo->prepare("SELECT id, nama FROM users WHERE email = ?");
            $q->execute([$email]);
            $user = $q->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $pesan = "Email tidak terdaftar.";
            } else {
                $otp  = (string) random_int(100000, 999999);
                $hash = password_hash($otp, PASSWORD_DEFAULT);

                $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
                $pdo->prepare("INSERT INTO password_resets (email, otp_hash, expires_at)
                               VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))")
                    ->execute([$email, $hash]);

                $isi = '
                  <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">
                    <h2 style="color:#0b3d91">Arrivo</h2>
                    <p>Halo ' . htmlspecialchars($user["nama"]) . ',</p>
                    <p>Gunakan kode OTP berikut untuk mengatur ulang kata sandi akunmu:</p>
                    <p style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#e8590c">' . $otp . '</p>
                    <p>Kode berlaku <b>5 menit</b>. Jangan bagikan ke siapa pun.</p>
                    <p style="color:#667085;font-size:13px">Kalau bukan kamu yang meminta, abaikan email ini.</p>
                  </div>';

                $err = "";
                if (kirim_email($GMAIL_USER, $GMAIL_APP_PASSWORD, $email, $user["nama"], "Kode OTP reset kata sandi Arrivo", $isi, $err)) {
                    $_SESSION["reset_email"] = $email;
                    $step  = 2;
                    $pesan = "Kode OTP sudah dikirim. Cek kotak masuk atau folder spam.";
                    $tipe  = "sukses";
                } elseif ($MODE_DEV) {
                    // email gagal, tapi di mode tes tetap lanjut dan OTP ditampilkan
                    $_SESSION["reset_email"] = $email;
                    $step  = 2;
                    $pesan = "MODE TES - email gagal ($err). Kode OTP kamu: $otp";
                    $tipe  = "sukses";
                } else {
                    $pesan = "Email gagal dikirim. Coba lagi nanti.";
                }
            }
        }
    }

    // ========== STEP 2: verifikasi OTP ==========
    if (isset($_POST["verifikasi"]) && isset($_SESSION["reset_email"])) {
        $email = $_SESSION["reset_email"];
        $kode  = trim($_POST["otp"] ?? "");
        $step  = 2;

        $q = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND expires_at > NOW()");
        $q->execute([$email]);
        $row = $q->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $pesan = "Kode OTP kedaluwarsa. Silakan kirim ulang.";
        } elseif ($row["attempts"] >= 5) {
            $pesan = "Terlalu banyak percobaan. Silakan kirim ulang kode.";
        } elseif (password_verify($kode, $row["otp_hash"])) {
            // OTP BENAR
            $_SESSION["reset_verified"] = $email;
            unset($_SESSION["reset_email"]);
            $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
            header("Location: reset.php"); exit;
        } else {
            // OTP SALAH
            $pdo->prepare("UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?")->execute([$row["id"]]);
            $pesan = "Kode OTP salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lupa Kata Sandi - Arrivo</title>
<link rel="stylesheet" href="css/style.css?v=3">
</head>
<body>
<div class="box">
  <img src="img/logo.png" alt="Logo Arrivo" class="logo">

  <?php if ($step === 1): ?>
    <h1>Lupa kata sandi</h1>
    <p class="sub">Masukkan email akunmu, kami kirim kode OTP untuk mengatur ulang kata sandi.</p>

    <?php if ($pesan): ?>
      <div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>Email</label>
      <input type="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      <button class="btn" name="kirim">Kirim kode</button>
    </form>

  <?php else: ?>
    <h1>Masukkan kode OTP</h1>
    <p class="sub">Kode 6 digit dikirim ke <b><?= htmlspecialchars($_SESSION["reset_email"]) ?></b></p>

    <?php if ($pesan): ?>
      <div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>Kode OTP</label>
      <input type="text" name="otp" maxlength="6" inputmode="numeric" pattern="\d{6}"
             placeholder="123456" autocomplete="one-time-code"
             style="text-align:center;letter-spacing:8px;font-size:20px" required>
      <button class="btn" name="verifikasi">Verifikasi</button>
    </form>
    <p class="foot"><a href="lupa.php?ulang=1">Kirim ulang / ganti email</a></p>
  <?php endif; ?>

  <p class="foot"><a href="login.php">&larr; Kembali ke halaman masuk</a></p>
</div>
</body>
</html>