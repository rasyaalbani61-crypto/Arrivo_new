<?php
// ===== LAYOUT BERSAMA (satu pintu) =====
// Dipakai semua halaman: beranda, kereta, tiket, promo, akun.
// Sebelum memanggil file ini, halaman mengisi:
//   $judulHalaman  judul tab browser
//   $menuAktif     beranda | kereta | tiket | promo | akun
//   $sapaKecil     teks kecil di hero (boleh HTML yang sudah di-escape)
//   $sapaBesar     judul besar di hero (boleh HTML yang sudah di-escape)
//   $heroKanan     (opsional) HTML di kanan hero, mis. tombol Masuk
//   $cssHalaman    (opsional) nama file css/<nama>.css khusus halaman itu
//   $topbarHtml    (opsional) bar tetap di atas layar (nama, logo, tombol bantuan)
//   $linkBantuan   (opsional) alamat tombol "Hubungi kami" di sidebar
//   $heroSendiri   (opsional) true = halaman membuat hero sendiri, hero bawaan tidak dicetak
//   $fontTambahan  (opsional) true = muat font Oswald + Barlow
//   $temaBeranda   (opsional) true = pakai gaya tema Beranda (dark navy + glassmorphism)
$loginMenu = !empty($login);
$temaBeranda = !empty($temaBeranda);
if ($temaBeranda) $fontTambahan = true;
$menuAktif = $menuAktif ?? "";
$menu = [
    "beranda" => ["beranda.php", "🏠", "Beranda"],
    "kereta"  => ["kereta.php",  "🚆", "Kereta"],
    "tiket"   => ["tiket.php",   "🎫", "Tiket Saya"],
    "promo"   => ["promo.php",   "🏷️", "Promo"],
    "akun"    => [$loginMenu ? "akun.php" : "login.php", "👤", "Akun"],
];
if ($temaBeranda && !isset($topbarHtml)) {
    $namaBar = $loginMenu ? trim($nama ?? ($_SESSION["user_nama"] ?? "Pengguna")) : "Tamu";
    if ($namaBar === "") $namaBar = "Pengguna";
    $inisial = mb_strtoupper(mb_substr($namaBar, 0, 1));
    $linkTopWa = $linkBantuan ?? "#";
    ob_start(); ?>
<header class="topbar">
  <div class="tb-kiri">
    <a class="tb-chip tb-nama" href="<?= $loginMenu ? "akun.php" : "login.php" ?>" title="<?= htmlspecialchars($namaBar) ?>">
      <b class="tb-avatar"><?= htmlspecialchars($inisial) ?></b><span><?= htmlspecialchars($namaBar) ?></span>
    </a>
    <a class="tb-chip tb-merek" href="beranda.php" aria-label="Arrivo, ke beranda">
      <img src="img/logo.png" alt=""><span>Arrivo</span>
    </a>
  </div>
  <div class="tb-kanan">
    <?php if (!$loginMenu): ?><a class="tb-chip tb-masuk" href="login.php">Masuk</a><?php endif; ?>
    <a class="tb-wa" href="<?= htmlspecialchars($linkTopWa) ?>"<?= $linkTopWa !== "#" ? ' target="_blank" rel="noopener"' : "" ?> aria-label="Hubungi kami lewat WhatsApp">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.27-1.38a9.9 9.9 0 0 0 4.72 1.2h.01c5.46 0 9.91-4.45 9.91-9.91A9.85 9.85 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.18-1.14l-.3-.18-3.13.82.83-3.05-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24a8.2 8.2 0 0 1 8.24 8.25c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18-.06-.1-.23-.16-.48-.29Z"/></svg>
      <span>Hubungi kami</span>
    </a>
  </div>
</header>
<?php $topbarHtml = ob_get_clean();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($judulHalaman ?? "Arrivo") ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;700;800&display=swap" rel="stylesheet">
<?php if (!empty($fontTambahan)): ?><link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
<?php endif; ?>
<link rel="stylesheet" href="css/app.css?v=<?= @filemtime(__DIR__ . "/css/app.css") ?>">
<?php if (!empty($cssHalaman)): ?><link rel="stylesheet" href="css/<?= $cssHalaman ?>.css?v=<?= @filemtime(__DIR__ . "/css/" . $cssHalaman . ".css") ?>">
<?php endif; ?>
<?php if ($temaBeranda): ?><link rel="stylesheet" href="css/tema_beranda.css?v=<?= @filemtime(__DIR__ . "/css/tema_beranda.css") ?>">
<?php endif; ?>
<?= $headTambahan ?? "" ?>
</head>
<body<?= $temaBeranda ? ' class="tema-beranda"' : "" ?>>

<button class="burger" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-samping"><i></i><i></i><i></i></button>

<?= $topbarHtml ?? "" ?>

<aside class="side" id="menu-samping" aria-label="Menu utama">
  <div class="merek"><img src="img/logo.png" alt="Logo Arrivo">Arrivo</div>
  <nav class="menu">
<?php $n = 0; foreach ($menu as $kode => $m): $n++; ?>
    <a<?= $kode === $menuAktif ? ' class="aktif"' : "" ?> style="--n:<?= $n ?>" href="<?= $m[0] ?>"><span><?= $m[1] ?></span><?= $m[2] ?></a>
<?php endforeach; ?>
  </nav>
  <div class="bantuan">
    <b>Butuh bantuan?</b>
    Tim kami siap membantu perjalananmu.
    <a href="<?= $linkBantuan ?? "#" ?>"<?= isset($linkBantuan) ? ' target="_blank" rel="noopener"' : "" ?>>Hubungi kami</a>
  </div>
</aside>

<main class="utama">

<?php if (empty($heroSendiri)): ?>
  <header class="hero">
    <div class="sapa">
      <small><?= $sapaKecil ?? "" ?></small>
      <h1><?= $sapaBesar ?? "" ?></h1>
    </div>
    <?= $heroKanan ?? "" ?>
    <svg class="rel" viewBox="0 0 1000 150" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,255,255,.22)" stroke-width="10"/>
      <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,138,61,.75)" stroke-width="3" stroke-dasharray="2 14" stroke-linecap="round"/>
    </svg>
  </header>
<?php endif; ?>
