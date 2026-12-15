<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ===== Keluar: hapus sesi lalu kembali ke halaman login =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["keluar"])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    session_destroy();
    header("Location: index.php"); exit;
}

// ===== Cek login (menerima beberapa kemungkinan kunci session) =====
$id    = $_SESSION["id"] ?? $_SESSION["user_id"] ?? $_SESSION["id_user"] ?? null;
$email = $_SESSION["email"] ?? null;
$nama  = $_SESSION["nama"] ?? null;
if (!$id && !$email && !$nama) { header("Location: login.php"); exit; }

$user = ["nama" => $nama, "email" => $email, "no_hp" => "", "created_at" => ""];
try {
    $pdo = new PDO("mysql:host=localhost;dbname=arrivo;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $q = null;
    if ($id)         { $q = $pdo->prepare("SELECT nama, email, no_hp, created_at FROM users WHERE id = ?");    $q->execute([$id]); }
    elseif ($email)  { $q = $pdo->prepare("SELECT nama, email, no_hp, created_at FROM users WHERE email = ?"); $q->execute([$email]); }
    if ($q && ($r = $q->fetch(PDO::FETCH_ASSOC))) { $user = $r; }
} catch (PDOException $e) { /* pakai data dari sesi saja */ }

$namaTampil = trim($user["nama"] ?? "") !== "" ? $user["nama"] : "Pengguna";
$inisial    = mb_strtoupper(mb_substr($namaTampil, 0, 1));
$bulan = ["", "Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
$gabung = "-";
if (!empty($user["created_at"])) {
    $t = strtotime($user["created_at"]);
    $gabung = date("j", $t) . " " . $bulan[(int)date("n", $t)] . " " . date("Y", $t);
}
?>
<?php
$judulHalaman = "Akun - Arrivo"; $menuAktif = "akun"; $cssHalaman = "akun";
$login = true; $nama = $namaTampil;
$sapaKecil = "Pengaturan";
$sapaBesar = "Akun saya";
$temaBeranda = true;
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">

    <section class="profil">
      <div class="avatar"><?= htmlspecialchars($inisial) ?></div>
      <div>
        <h2><?= htmlspecialchars($namaTampil) ?></h2>
        <small><?= htmlspecialchars($user["email"] ?? "") ?></small>
      </div>
    </section>

    <section class="kotak">
      <h3>Data diri</h3>
      <div class="data"><span>Nama lengkap</span><b><?= htmlspecialchars($namaTampil) ?></b></div>
      <div class="data"><span>Email</span><b><?= htmlspecialchars($user["email"] ?? "-") ?></b></div>
      <div class="data"><span>No. HP</span><b><?= htmlspecialchars($user["no_hp"] ?: "-") ?></b></div>
      <div class="data"><span>Bergabung sejak</span><b><?= htmlspecialchars($gabung) ?></b></div>
    </section>

    <section class="kotak">
      <a class="pilih" href="riwayat.php#member"><i>🏅</i>Riwayat &amp; Tingkat Member<em>&rsaquo;</em></a>
      <a class="pilih" href="tiket.php"><i>🎫</i>Tiket saya<em>&rsaquo;</em></a>
      <a class="pilih" href="lupa.php"><i>🔒</i>Ubah kata sandi<em>&rsaquo;</em></a>
      <a class="pilih" href="#"><i>💬</i>Pusat bantuan<em>&rsaquo;</em></a>
    </section>

    <form class="keluar" method="post" onsubmit="return confirm('Yakin ingin keluar dari akun?')">
      <button type="submit" name="keluar">Keluar</button>
    </form>

  </div>
<?php include __DIR__ . "/layout_bawah.php"; ?>