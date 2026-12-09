<?php
// ================= PENGATURAN (isi sesuai punyamu) =================
$GMAIL_USER         = "emailpengirim@gmail.com";   // Gmail yang dipakai untuk MENGIRIM
$GMAIL_APP_PASSWORD = "xxxxxxxxxxxxxxxx";          // App Password 16 huruf (tanpa spasi)
$BASE_URL           = "http://localhost/arrivo";   // alamat webmu
$MODE_DEV           = true;                        // true = kalau email gagal, tampilkan tautan + detail error di layar
// ====================================================================

// Fungsi kirim email lewat SMTP Gmail (tanpa PHPMailer)
function kirim_email($user, $pass, $to, $toName, $subject, $html, &$err) {
    $ctx = stream_context_create(["ssl" => ["verify_peer" => false, "verify_peer_name" => false]]); // untuk localhost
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

session_start();
try {
    $pdo = new PDO("mysql:host=localhost;dbname=arrivo;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$pesan = "";
$tipe  = "error";
$linkDev = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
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
            // Mode dev: token 6 huruf (A-Z) disimpan polos supaya kelihatan di database.
            // Mode asli: token panjang 64 karakter, yang disimpan hanya hash-nya.
            if ($MODE_DEV) {
                $token = "";
                for ($i = 0; $i < 6; $i++) { $token .= chr(random_int(65, 90)); }
                $simpan = $token;
            } else {
                $token  = bin2hex(random_bytes(32));
                $simpan = hash("sha256", $token);
            }
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user["id"]]);
            $up = $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))");
            $up->execute([$user["id"], $simpan]);

            $link = $BASE_URL . "/reset.php?token=" . $token;

            $isi = '
              <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">
                <h2 style="color:#0b3d91">Arrivo</h2>
                <p>Halo ' . htmlspecialchars($user["nama"]) . ',</p>
                <p>Kami menerima permintaan untuk mengatur ulang kata sandi akunmu.
                   Klik tombol di bawah untuk melanjutkan. Tautan berlaku 30 menit.</p>
                <p><a href="' . $link . '" style="display:inline-block;background:#e8590c;color:#fff;
                   padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold">Verify it\'s you</a></p>
                <p style="color:#667085;font-size:13px">Kalau bukan kamu yang meminta, abaikan email ini.</p>
              </div>';

            $err = "";
            if (kirim_email($GMAIL_USER, $GMAIL_APP_PASSWORD, $email, $user["nama"], "Atur ulang kata sandi Arrivo", $isi, $err)) {
                $pesan = "Tautan telah dikirim ke email kamu. Cek kotak masuk atau folder spam.";
                $tipe  = "sukses";
            } else {
                // Sementara: pesan error disembunyikan, hanya tampil tautan mode tes
                if ($MODE_DEV) {
                    $linkDev = $link;
                } else {
                    $pesan = "Email gagal dikirim.";
                }
            }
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
  <h1>Lupa kata sandi</h1>
  <p class="sub">Masukkan email akunmu, kami kirim tautan untuk mengatur ulang kata sandi.</p>

  <?php if ($pesan): ?>
    <div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
  <?php endif; ?>
  <?php if ($linkDev): ?>
    <div class="pesan sukses">Mode tes, buka tautan ini: <a href="<?= htmlspecialchars($linkDev) ?>">atur ulang sandi</a></div>
  <?php endif; ?>

  <form method="POST">
    <label>Email</label>
    <input type="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    <button class="btn">Kirim tautan</button>
  </form>
  <p class="foot"><a href="login.php">&larr; Kembali ke halaman masuk</a></p>
</div>
</body>
</html>