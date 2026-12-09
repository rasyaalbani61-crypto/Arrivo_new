<?php
session_start();

// Samakan dengan login.php: true = sandi apa adanya, false = di-hash
$SANDI_POLOS = true;

// Harus sama dengan $MODE_DEV di lupa.php
$MODE_DEV = true;
try {
    $pdo = new PDO("mysql:host=localhost;dbname=arrivo;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$token = $_GET["token"] ?? "";
$pesan = "";
$tipe  = "error";
$selesai = false;

// Cari user dengan token yang cocok dan belum kedaluwarsa
$q = $pdo->prepare("SELECT user_id AS id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()");
$cari = $MODE_DEV ? strtoupper(trim($token)) : hash("sha256", $token);
$q->execute([$cari]);
$user = $q->fetch(PDO::FETCH_ASSOC);

if ($user && $_SERVER["REQUEST_METHOD"] === "POST") {
    $password  = $_POST["password"] ?? "";
    $password2 = $_POST["password2"] ?? "";

    if (strlen($password) < 6) {
        $pesan = "Kata sandi minimal 6 karakter.";
    } elseif ($password !== $password2) {
        $pesan = "Konfirmasi kata sandi tidak sama.";
    } else {
        // Samakan dengan login.php. Kalau login.php sudah kembali pakai hash,
        // ganti baris di bawah jadi: $passwordSimpan = password_hash($password, PASSWORD_DEFAULT);
        $passwordSimpan = $SANDI_POLOS ? $password : password_hash($password, PASSWORD_DEFAULT);

        $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $up->execute([$passwordSimpan, $user["id"]]);
        // Hapus token supaya tautan tidak bisa dipakai lagi
        $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user["id"]]);
        $pesan = "Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.";
        $tipe  = "sukses";
        $selesai = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ganti Kata Sandi - Arrivo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="box">
  <img src="img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Ganti kata sandi</h1>

  <?php if ($pesan): ?>
    <div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
  <?php endif; ?>

  <?php if ($selesai): ?>
    <p class="foot"><a href="login.php">Ke halaman masuk &rarr;</a></p>

  <?php elseif (!$user): ?>
    <div class="pesan error">Tautan tidak valid atau sudah kedaluwarsa.</div>
    <p class="foot"><a href="lupa.php">Minta tautan baru</a></p>

  <?php else: ?>
    <p class="sub">Buat kata sandi baru untuk akunmu.</p>
    <form method="POST">
      <label>Kata sandi baru</label>
      <input type="password" name="password" placeholder="Minimal 6 karakter" required>
      <label>Konfirmasi kata sandi</label>
      <input type="password" name="password2" placeholder="Ulangi kata sandi baru" required>
      <button class="btn">Simpan kata sandi</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>