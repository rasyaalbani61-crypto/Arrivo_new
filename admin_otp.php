<?php
// Langkah ke-2 login admin: masukkan kode OTP yang dikirim ke email Arrivo
require __DIR__ . "/auth.php";
wajib_tamu();
require __DIR__ . "/koneksi.php";
require __DIR__ . "/admin_lib.php";

if (isset($_GET["batal"])) { unset($_SESSION["admin_otp"]); header("Location: login.php"); exit; }
$p = $_SESSION["admin_otp"] ?? null;
if (!$p) { header("Location: login.php"); exit; }

$pesan = ""; $tipe = "error";
if (!empty($_SESSION["admin_info"])) { $pesan = $_SESSION["admin_info"]; $tipe = "sukses"; unset($_SESSION["admin_info"]); }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $sisa = admin_sisa_kunci($pdo, $p["id"]);

    if ($sisa > 0) {
        $pesan = "Terlalu banyak percobaan. Coba lagi dalam $sisa menit.";

    } elseif ($aksi === "kirim_ulang") {
        $tunggu = 60 - (time() - $p["kirim"]);
        if ($tunggu > 0) {
            $pesan = "Tunggu $tunggu detik sebelum meminta kode baru.";
        } else {
            $q = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
            $q->execute([$p["id"]]);
            $admin = $q->fetch(PDO::FETCH_ASSOC);
            if ($admin) {
                list($ok, $err, $dev) = admin_kirim_otp($admin);
                $p = $_SESSION["admin_otp"] ?? $p;
                if ($ok)            { $pesan = "Kode baru sudah dikirim."; $tipe = "sukses"; }
                elseif ($dev !== "") { $pesan = "MODE TES - email gagal ($err). Kode OTP kamu: $dev"; $tipe = "sukses"; }
                else                 { $pesan = "Gagal mengirim email: $err"; }
            }
        }

    } elseif ($aksi === "verifikasi") {
        $kode = trim($_POST["otp"] ?? "");
        if (time() > $p["exp"]) {
            $pesan = "Kode OTP kedaluwarsa. Kirim ulang kode.";
        } elseif (password_verify($kode, $p["hash"])) {
            session_regenerate_id(true);
            $_SESSION["admin_id"]   = $p["id"];
            $_SESSION["admin_nama"] = $p["nama"];
            unset($_SESSION["admin_otp"]);
            admin_reset_gagal($pdo, $p["id"]);
            header("Location: admin.php"); exit;
        } else {
            admin_catat_gagal($pdo, $p["id"]);
            $pesan = "Kode OTP salah.";
        }
    }
}

// samarkan email penerima: ar***@gmail.com
$ke = $p["ke"] ?? "";
$at = strpos($ke, "@");
$tampilKe = $at !== false ? substr($ke, 0, min(2, $at)) . "***" . substr($ke, $at) : "email Arrivo";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi Admin - Arrivo</title>
<link rel="stylesheet" href="css/style.css?v=3">
</head>
<body>
<div class="box">
  <img src="img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Verifikasi admin</h1>
  <p class="sub">Kode 6 digit dikirim ke <b><?= htmlspecialchars($tampilKe) ?></b></p>

  <?php if ($pesan): ?><div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>

  <form method="POST">
    <input type="hidden" name="aksi" value="verifikasi">
    <label>Kode OTP</label>
    <input type="text" name="otp" maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="123456"
           autocomplete="one-time-code" autofocus style="text-align:center;letter-spacing:8px;font-size:20px" required>
    <button class="btn">Verifikasi</button>
  </form>

  <form method="POST" style="margin-top:6px">
    <input type="hidden" name="aksi" value="kirim_ulang">
    <p class="foot" style="margin-top:12px"><button style="background:none;border:0;color:#ffd0a8;cursor:pointer;font:inherit;text-decoration:underline">Kirim ulang kode</button></p>
  </form>
  <p class="foot"><a href="admin_otp.php?batal=1">&larr; Batal, kembali ke halaman masuk</a></p>
</div>
</body>
</html>