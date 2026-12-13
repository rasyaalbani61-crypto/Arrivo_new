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
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akun - Arrivo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --navy:#0a2260; --biru:#2450e0; --oranye:#ff7a1a; --oranye-tua:#e8590c;
    --tinta:#0f1b3d; --abu:#5f6b85; --bg:#eaf0fb; --putih:#fff;
    --tinggi-bawah:64px; --lebar:min(270px,calc(100vw - 90px));
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html,body{overflow-x:hidden}
  body{font-family:Figtree,system-ui,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--tinta);min-height:100vh}
  a{text-decoration:none;color:inherit}
  :focus-visible{outline:3px solid var(--oranye);outline-offset:3px;border-radius:10px}

  /* ============ SIDEBAR MELAYANG ============ */
  .side{position:fixed;top:16px;left:16px;bottom:16px;width:var(--lebar);z-index:40;
    background:rgba(255,255,255,.92);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);
    border-radius:30px;padding:24px 14px 16px;display:flex;flex-direction:column;
    box-shadow:0 24px 60px rgba(10,34,96,.35);
    transform:translateX(-115%) scale(.96);opacity:0;visibility:hidden;
    transition:transform .5s cubic-bezier(.2,.9,.25,1.12),opacity .3s,visibility 0s .5s}
  .side.buka{transform:none;opacity:1;visibility:visible;
    transition:transform .5s cubic-bezier(.2,.9,.25,1.12),opacity .3s,visibility 0s}
  .side.buka .menu a{animation:geser .45s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--n)*70ms + 160ms)}
  @keyframes geser{from{opacity:0;transform:translateX(-18px)}to{opacity:1;transform:none}}

  /* tombol garis tiga */
  .burger{position:fixed;top:16px;left:16px;z-index:30;width:50px;height:50px;border-radius:16px;border:1px solid rgba(255,255,255,.45);
    background:rgba(10,34,96,.45);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);cursor:pointer;
    display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;transition:background .2s,transform .2s,left .55s cubic-bezier(.2,.9,.25,1)}
  .burger:hover{background:rgba(10,34,96,.75);transform:scale(1.06)}
  .burger i{display:block;width:22px;height:2.5px;border-radius:2px;background:#fff;transition:transform .35s,opacity .2s}
  body.buka .burger{left:calc(var(--lebar) + 48px)}
  body.buka .burger i:nth-child(1){transform:translateY(7.5px) rotate(45deg)}
  body.buka .burger i:nth-child(2){opacity:0}
  body.buka .burger i:nth-child(3){transform:translateY(-7.5px) rotate(-45deg)}
  .merek{display:flex;align-items:center;gap:12px;padding:0 10px 22px;font-size:24px;font-weight:800;color:var(--navy)}
  .merek img{width:46px;height:46px;object-fit:contain}
  .menu{display:flex;flex-direction:column;gap:6px}
  .menu a{position:relative;display:flex;align-items:center;gap:14px;padding:13px 16px;border-radius:18px;
    font-weight:500;color:var(--abu);transition:background .2s,color .2s,padding .2s}
  .menu a span{font-size:22px;width:28px;text-align:center}
  .menu a:hover{background:#f0f4ff;color:var(--navy);padding-left:22px}
  .menu a.aktif{background:linear-gradient(120deg,#e4ecff,#f1f5ff);color:var(--biru);font-weight:700}
  /* lampu sinyal oranye di menu aktif */
  .menu a.aktif::before{content:"";position:absolute;left:-14px;top:50%;width:6px;height:26px;margin-top:-13px;
    border-radius:0 6px 6px 0;background:var(--oranye)}
  .bantuan{margin-top:auto;padding:16px;border-radius:22px;color:#fff;font-size:13px;line-height:1.45;
    background:linear-gradient(150deg,var(--navy),var(--biru))}
  .bantuan b{display:block;font-size:15px;margin-bottom:4px}
  .bantuan a{display:inline-block;margin-top:10px;background:var(--oranye);color:#fff;font-weight:700;padding:8px 14px;border-radius:12px}

  /* ============ KONTEN UTAMA ============ */
  .utama{margin-left:0;padding-bottom:40px;transition:transform .55s cubic-bezier(.2,.9,.25,1)}
  body.buka .utama{transform:translateX(calc(var(--lebar) + 32px))}
  .hero{position:relative;overflow:hidden;color:#fff;padding:64px 44px 150px 96px;min-height:340px;
    background:linear-gradient(90deg,rgba(6,20,60,.62),rgba(6,20,60,.18) 55%,rgba(6,20,60,0) 100%),
      url("img/halaman_utama.png") center/cover no-repeat,url("img/kereta.jpg") center/cover no-repeat,
      linear-gradient(135deg,var(--navy),#1a3fc4 70%,#3b4fe0);
    border-radius:0 0 56px 56px;display:flex;justify-content:space-between;align-items:flex-start;gap:20px}
  .rel{position:absolute;left:0;right:0;bottom:0;width:100%;height:150px;pointer-events:none}
  .rel path{fill:none;vector-effect:non-scaling-stroke}
  .hero>*:not(.rel){position:relative;z-index:1}
  .sapa small{display:block;font-size:15px;text-shadow:0 2px 8px rgba(0,0,0,.5)}
  .sapa h1{font-size:clamp(22px,3vw,34px);font-weight:800;margin-top:4px;text-transform:uppercase;letter-spacing:.01em;line-height:1.15;text-shadow:0 3px 14px rgba(0,0,0,.55)}
  .aksi{display:flex;gap:10px}
  .bulat{width:44px;height:44px;border-radius:16px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.28);
    display:flex;align-items:center;justify-content:center;font-size:19px;transition:background .2s}
  .bulat:hover{background:rgba(255,255,255,.3)}

  .isi{padding:0 44px}
  @keyframes naik{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}

  /* ===== Halaman akun ===== */
  .profil{margin-top:-84px;position:relative;z-index:2;background:var(--putih);border-radius:28px;padding:28px 32px;
    display:flex;align-items:center;gap:22px;box-shadow:0 18px 40px rgba(10,34,96,.16);animation:naik .6s cubic-bezier(.2,.8,.2,1) both}
  .avatar{flex:none;width:88px;height:88px;border-radius:30px;display:flex;align-items:center;justify-content:center;
    font-size:36px;font-weight:800;color:#fff;background:linear-gradient(135deg,var(--biru),#6d3df0)}
  .profil h2{font-size:26px;font-weight:800;line-height:1.2;word-break:break-word}
  .profil small{display:block;margin-top:4px;color:var(--abu);font-size:15px;word-break:break-word}
  .kotak{margin-top:22px;background:var(--putih);border-radius:24px;padding:6px 28px;box-shadow:0 8px 24px rgba(10,34,96,.08)}
  .kotak h3{font-size:18px;font-weight:800;padding:20px 0 6px}
  .data{display:flex;justify-content:space-between;gap:20px;padding:16px 0;border-bottom:1px solid #eef1f8}
  .data:last-child{border-bottom:0}
  .data span{color:var(--abu)}
  .data b{text-align:right;word-break:break-word}
  .pilih{display:flex;align-items:center;gap:14px;padding:16px 0;border-bottom:1px solid #eef1f8;font-weight:700;transition:color .2s,padding .2s}
  .pilih:last-child{border-bottom:0}
  .pilih:hover{color:var(--biru);padding-left:6px}
  .pilih i{font-style:normal;font-size:22px;width:28px;text-align:center}
  .pilih em{margin-left:auto;font-style:normal;color:var(--abu)}
  .keluar{margin:26px 0 10px}
  .keluar button{width:100%;padding:16px;border:0;border-radius:18px;background:#fff1f0;color:#c92a2a;font:inherit;font-size:16px;font-weight:800;
    cursor:pointer;transition:background .2s,transform .2s}
  .keluar button:hover{background:#ffe0dd;transform:translateY(-2px)}

  @media (max-width:860px){
    .hero{padding:64px 20px 120px 80px;border-radius:0 0 40px 40px}
    .isi{padding:0 16px}
    .profil{flex-direction:column;text-align:center;padding:24px}
    .kotak{padding:4px 20px}
  }
  @media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>

<button class="burger" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-samping"><i></i><i></i><i></i></button>

<aside class="side" id="menu-samping" aria-label="Menu utama">
  <div class="merek"><img src="img/logo.png" alt="Logo Arrivo">Arrivo</div>
  <nav class="menu">
    <a style="--n:1" href="beranda.php"><span>🏠</span>Beranda</a>
    <a style="--n:2" href="index.php?panel=kereta"><span>🚆</span>Kereta</a>
    <a style="--n:3" href="index.php?panel=tiket"><span>🎫</span>Tiket Saya</a>
    <a style="--n:4" href="index.php?panel=promo"><span>🏷️</span>Promo</a>
    <a class="aktif" style="--n:5" href="akun.php"><span>👤</span>Akun</a>
  </nav>
  <div class="bantuan">
    <b>Butuh bantuan?</b>
    Tim kami siap membantu perjalananmu.
    <a href="#">Hubungi kami</a>
  </div>
</aside>

<main class="utama">

  <header class="hero">
    <div class="sapa">
      <small>Pengaturan</small>
      <h1>Akun saya</h1>
    </div>
  </header>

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
      <a class="pilih" href="index.php?panel=tiket"><i>🎫</i>Tiket saya<em>&rsaquo;</em></a>
      <a class="pilih" href="lupa.php"><i>🔒</i>Ubah kata sandi<em>&rsaquo;</em></a>
      <a class="pilih" href="#"><i>💬</i>Pusat bantuan<em>&rsaquo;</em></a>
    </section>

    <form class="keluar" method="post" onsubmit="return confirm('Yakin ingin keluar dari akun?')">
      <button type="submit" name="keluar">Keluar</button>
    </form>

  </div>
</main>

<script>
  const side = document.querySelector(".side"), burger = document.querySelector(".burger");
  function menu(buka){
    side.classList.toggle("buka", buka);
    document.body.classList.toggle("buka", buka);
    burger.setAttribute("aria-expanded", buka);
    burger.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
  }
  burger.onclick = () => menu(!side.classList.contains("buka"));
  document.addEventListener("keydown", e => { if (e.key === "Escape" && side.classList.contains("buka")) menu(false); });
</script>
</body>
</html>