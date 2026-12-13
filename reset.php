<?php
require __DIR__ . "/auth.php";
wajib_tamu();

// Hanya bisa dibuka kalau OTP sudah diverifikasi
if (!isset($_SESSION["reset_verified"])) {
    header("Location: lupa.php"); exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=arrivo;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$pesan = "";
$tipe  = "error";
$email = $_SESSION["reset_verified"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pass1 = $_POST["password"] ?? "";
    $pass2 = $_POST["konfirmasi"] ?? "";

    if (strlen($pass1) < 6) {
        $pesan = "Kata sandi minimal 6 karakter.";
    } elseif ($pass1 !== $pass2) {
        $pesan = "Konfirmasi kata sandi tidak sama.";
    } else {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hash, $email]);

        unset($_SESSION["reset_verified"]);
        header("Location: login.php?reset=sukses"); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atur Ulang Kata Sandi - Arrivo</title>
<link rel="stylesheet" href="css/style.css?v=3">
</head>
<body>
<div class="box">
  <img src="img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Atur ulang kata sandi</h1>
  <p class="sub">Buat kata sandi baru untuk <b><?= htmlspecialchars($email) ?></b></p>

  <?php if ($pesan): ?>
    <div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
  <?php endif; ?>

  <form method="POST">
    <label>Kata sandi baru</label>
    <input type="password" name="password" placeholder="Minimal 6 karakter" required>

    <label>Konfirmasi kata sandi</label>
    <input type="password" name="konfirmasi" placeholder="Ulangi kata sandi" required>

    <button class="btn">Simpan kata sandi</button>
  </form>
  <p class="foot"><a href="login.php">&larr; Kembali ke halaman masuk</a></p>
</div>
</body>
</html>