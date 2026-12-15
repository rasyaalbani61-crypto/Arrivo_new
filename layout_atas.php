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
$loginMenu = !empty($login);
$menuAktif = $menuAktif ?? "";
$menu = [
    "beranda" => ["beranda.php", "🏠", "Beranda"],
    "kereta"  => ["kereta.php",  "🚆", "Kereta"],
    "tiket"   => ["tiket.php",   "🎫", "Tiket Saya"],
    "promo"   => ["promo.php",   "🏷️", "Promo"],
    "akun"    => [$loginMenu ? "akun.php" : "login.php", "👤", "Akun"],
];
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
</head>
<body>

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