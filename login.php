<?php
require __DIR__ . "/auth.php";
wajib_tamu();
require_once __DIR__ . "/admin_lib.php";

// true = sandi disimpan apa adanya (hanya untuk belajar), false = di-hash (aman)
$SANDI_POLOS = true;


// Koneksi database (default WAMP: user root, password kosong)
try {
    $pdo = new PDO("mysql:host=localhost;dbname=arrivo;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$pesan = "";
$tipe  = "error";
$tab   = "masuk";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi     = $_POST["aksi"] ?? "";
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($aksi === "login") {
        // ---------- ADMIN: sandi benar -> kirim kode OTP ke email Arrivo ----------
        $admin = admin_cari($pdo, $email);
        if ($admin) {
            $sisa = admin_sisa_kunci($pdo, (int)$admin["id"]);
            if ($sisa > 0) {
                $pesan = "Terlalu banyak percobaan. Coba lagi dalam $sisa menit.";
            } elseif (password_verify($password, $admin["password"])) {
                list($ok, $err, $dev) = admin_kirim_otp($admin);
                if ($ok || $dev !== "") {
                    if (!$ok) $_SESSION["admin_info"] = "MODE TES - email gagal ($err). Kode OTP kamu: $dev";
                    header("Location: admin_otp.php"); exit;
                }
                unset($_SESSION["admin_otp"]);
                $pesan = "Gagal mengirim kode OTP: $err";
            } else {
                admin_catat_gagal($pdo, (int)$admin["id"]);
                $pesan = "Email atau kata sandi salah.";
            }
        } else {
        // ---------- PROSES MASUK (pengguna biasa) ----------
        $q = $pdo->prepare("SELECT id, nama, password FROM users WHERE email = ?");
        $q->execute([$email]);
        $user = $q->fetch(PDO::FETCH_ASSOC);

        if ($user && (password_verify($password, $user["password"]) || (!password_get_info($user["password"])["algo"] && hash_equals($user["password"], $password)))) {
            session_regenerate_id(true);
            $_SESSION["user_id"]   = $user["id"];
            $_SESSION["user_nama"] = $user["nama"];
            header("Location: " . tujuan_login());
            header("Content-Length: 0");
            exit;
        }
        $pesan = "Email atau kata sandi salah.";
        }  // akhir: pengguna biasa

    } elseif ($aksi === "daftar") {
        // ---------- PROSES DAFTAR ----------
        $tab   = "daftar";
        $nama  = trim($_POST["nama"] ?? "");
        $no_hp = trim($_POST["no_hp"] ?? "");
        $pw2   = $_POST["password2"] ?? "";

        if ($nama === "")                               $pesan = "Nama wajib diisi.";
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $pesan = "Format email belum benar.";
        elseif (!preg_match('/^08\d{8,12}$/', $no_hp))  $pesan = "No. HP harus diawali 08 (10-14 digit).";
        elseif (strlen($password) < 6)                  $pesan = "Kata sandi minimal 6 karakter.";
        elseif ($password !== $pw2)                     $pesan = "Konfirmasi kata sandi tidak sama.";
        else {
            $cek = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $cek->execute([$email]);
            if ($cek->fetch() || admin_email_ada($pdo, $email)) {
                $pesan = "Email sudah terdaftar. Silakan masuk.";
            } else {
                $hash = $SANDI_POLOS ? $password : password_hash($password, PASSWORD_DEFAULT);
                $simpan = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password) VALUES (?, ?, ?, ?)");
                $simpan->execute([$nama, $email, $no_hp, $hash]);
                $pesan = "Akun berhasil dibuat. Silakan masuk.";
                $tipe  = "sukses";
                $tab   = "masuk";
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
<title>Masuk / Daftar - Arrivo</title>
<link rel="stylesheet" href="css/style.css?v=2">
</head>
<body>
<div class="box">
  <img src="img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Arrivo</h1>
  <p class="sub">Pesan mudah, tiba tepat waktu.</p>

  <div class="tabs">
    <button type="button" class="tab <?= $tab === 'masuk' ? 'on' : '' ?>" onclick="ganti('masuk')" id="tab-masuk">Masuk</button>
    <button type="button" class="tab <?= $tab === 'daftar' ? 'on' : '' ?>" onclick="ganti('daftar')" id="tab-daftar">Daftar</button>
  </div>

  <?php if ($pesan): ?>
    <div class="pesan <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
  <?php endif; ?>

  <?php if (isset($_GET["reset"]) && $_GET["reset"] === "sukses"): ?>
    <div class="pesan sukses">Kata sandi berhasil diubah. Silakan masuk.</div>
  <?php endif; ?>

  <?php if (isset($_GET["perlu"]) && !$pesan): ?>
    <div class="pesan error">Masuk atau daftar dulu untuk memesan tiket.</div>
  <?php endif; ?>

  <!-- FORM MASUK -->
  <form method="POST" id="form-masuk" class="<?= $tab === 'masuk' ? '' : 'hide' ?>">
    <input type="hidden" name="aksi" value="login">
    <label>Email</label>
    <input type="email" name="email" placeholder="nama@email.com" required>
    <label>Kata sandi</label>
    <input type="password" name="password" placeholder="Kata sandi" required>
    <button class="btn">Masuk</button>
  </form>

  <!-- FORM DAFTAR -->
  <form method="POST" id="form-daftar" class="<?= $tab === 'daftar' ? '' : 'hide' ?>">
    <input type="hidden" name="aksi" value="daftar">
    <label>Nama lengkap</label>
    <input type="text" name="nama" placeholder="Nama sesuai KTP" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
    <label>Email</label>
    <input type="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    <label>No. HP</label>
    <input type="tel" name="no_hp" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required>
    <label>Kata sandi</label>
    <input type="password" name="password" placeholder="Minimal 6 karakter" required>
    <label>Ulangi kata sandi</label>
    <input type="password" name="password2" placeholder="Ulangi kata sandi" required>
    <button class="btn">Buat akun</button>
  </form>

  <p class="foot"><a href="lupa.php">Lupa kata sandi?</a></p>
</div>

<script>
function ganti(t) {
  document.getElementById("form-masuk").classList.toggle("hide", t !== "masuk");
  document.getElementById("form-daftar").classList.toggle("hide", t !== "daftar");
  document.getElementById("tab-masuk").classList.toggle("on", t === "masuk");
  document.getElementById("tab-daftar").classList.toggle("on", t === "daftar");
}
</script>
</body>
</html>