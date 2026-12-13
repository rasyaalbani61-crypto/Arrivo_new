<?php
// Tampilan beranda, dipanggil oleh index.php
// Kalau dibuka langsung, siapkan data lewat index.php (yang akan memanggil file ini lagi)
if (!isset($h)) { require __DIR__ . "/index.php"; exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda - Arrivo</title>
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

  /* Kartu ArrivoPay bergaya tiket */
  .tiket-bungkus{margin-top:-84px;position:relative;z-index:2;filter:drop-shadow(0 18px 30px rgba(10,34,96,.2));animation:naik .6s cubic-bezier(.2,.8,.2,1) both}
  @keyframes naik{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
  .tiket{background:var(--putih);border-radius:28px;
    -webkit-mask:radial-gradient(circle 13px at 0 calc(100% - var(--tinggi-bawah)),#0000 98%,#000) left/51% 100% no-repeat,
                 radial-gradient(circle 13px at 100% calc(100% - var(--tinggi-bawah)),#0000 98%,#000) right/51% 100% no-repeat;
            mask:radial-gradient(circle 13px at 0 calc(100% - var(--tinggi-bawah)),#0000 98%,#000) left/51% 100% no-repeat,
                 radial-gradient(circle 13px at 100% calc(100% - var(--tinggi-bawah)),#0000 98%,#000) right/51% 100% no-repeat}
  .tiket-atas{display:flex;align-items:center;padding:26px 32px}
  .saldo{flex:1}
  .saldo small{font-size:14px;font-weight:700;color:var(--oranye-tua)}
  .saldo strong{display:block;font-size:34px;font-weight:800;margin-top:2px}
  .tiga{display:flex;gap:10px;flex:1.4;justify-content:flex-end}
  .tiga a{flex:0 1 130px;text-align:center;padding:12px 8px;border-radius:18px;font-weight:700;font-size:14px;transition:background .2s,transform .2s}
  .tiga a:hover{background:#eef3ff;transform:translateY(-3px)}
  .tiga i{display:block;font-style:normal;font-size:26px;margin-bottom:4px}
  .tiket-bawah{height:var(--tinggi-bawah);margin:0 28px;border-top:2px dashed #d6ddee;display:flex;align-items:center;justify-content:space-between;color:var(--abu);font-size:14px}
  .level{background:#e6f6ff;color:#0369a1;font-weight:700;padding:9px 18px;border-radius:999px}

  /* Layanan */
/* Layanan */
.layanan{display:grid;grid-template-columns:repeat(9,1fr);gap:10px;margin-top:34px;text-align:center;font-size:14px;font-weight:600}
.layanan a{display:block;padding:10px 2px;border-radius:22px;transition:background .25s,transform .25s}
.layanan a:hover{background:rgba(255,255,255,.8);transform:translateY(-2px)}
.layanan i{position:relative;display:flex;width:64px;height:64px;margin:0 auto 8px;border-radius:22px;
  align-items:center;justify-content:center;font-style:normal;font-size:34px;color:#fff;
  background:linear-gradient(145deg,var(--c1),var(--c2));
  box-shadow:0 10px 22px -6px var(--c1),inset 0 2px 0 rgba(255,255,255,.45);
  transition:transform .3s cubic-bezier(.34,1.56,.64,1),box-shadow .3s}
  /* Layanan versi 3D */
  .layanan i{position:relative;border-radius:22px;
    background:linear-gradient(145deg,var(--c1),var(--c2));
    box-shadow:0 10px 22px -6px var(--c1),inset 0 2px 0 rgba(255,255,255,.45);
    transition:transform .3s cubic-bezier(.34,1.56,.64,1),box-shadow .3s}
  .layanan i::after{content:"";position:absolute;inset:0;border-radius:inherit;pointer-events:none;
    background:linear-gradient(160deg,rgba(255,255,255,.38),transparent 55%)}
  .layanan i img{position:relative;z-index:1;width:74%;height:74%;object-fit:contain;
    filter:drop-shadow(0 5px 6px rgba(0,0,0,.28));transition:transform .3s cubic-bezier(.34,1.56,.64,1)}
  .layanan a:hover i{transform:translateY(-6px) scale(1.1) rotate(-4deg);
    box-shadow:0 18px 30px -8px var(--c1),inset 0 2px 0 rgba(255,255,255,.5)}
  .layanan a:hover i img{transform:scale(1.15) rotate(4deg)}
  .layanan .c1{--c1:#3b4fe0;--c2:#8b5cf6}
  .layanan .c2{--c1:#ff7a1a;--c2:#ffc837}
  .layanan .c3{--c1:#ef2d2d;--c2:#ff7a45}
  .layanan .c4{--c1:#c026d3;--c2:#ff6ad5}
  .layanan .c5{--c1:#0ea5e9;--c2:#38e1ff}
  .layanan .c6{--c1:#0d9488;--c2:#2dd4bf}
  .layanan .c7{--c1:#eab308;--c2:#fde047}
  .layanan .c8{--c1:#16a34a;--c2:#4ade80}
  .layanan .c9{--c1:#475569;--c2:#94a3b8}

  /* Banner */
  .baris{display:grid;grid-template-columns:1.6fr 1fr;gap:20px;margin-top:28px}
  .live{position:relative;overflow:hidden;border-radius:30px;padding:32px;color:#fff;
    background:linear-gradient(120deg,#1e3fd0,#6d3df0 65%,#c43fb5)}
  .live h2{font-size:28px;font-weight:800}
  .live h2 em{font-style:normal;font-size:12px;background:#fff;color:#be123c;padding:3px 10px;border-radius:8px;margin-left:8px;vertical-align:middle}
  .live p{margin:8px 0 18px;max-width:340px;opacity:.95;line-height:1.5}
  .live .btn{display:inline-block;background:#fff;color:var(--biru);font-weight:800;padding:12px 26px;border-radius:14px;transition:transform .2s}
  .live .btn:hover{transform:translateY(-2px)}
  /* jalur stasiun dekoratif */
  .jalur{position:absolute;right:28px;top:30px;display:flex;align-items:center;gap:0;opacity:.9}
  .jalur b{width:14px;height:14px;border-radius:50%;background:#fff;box-shadow:0 0 0 5px rgba(255,255,255,.25)}
  .jalur s{width:46px;height:0;border-top:3px dotted rgba(255,255,255,.7)}
  .jalur b.hot{background:var(--oranye);box-shadow:0 0 0 5px rgba(255,122,26,.35)}
  .iklan{border-radius:30px;padding:28px;display:flex;align-items:center;justify-content:space-between;gap:12px;
    background:linear-gradient(135deg,#fff3c4,#fde08a);color:#1e3a8a}
  .iklan b{font-size:56px;font-weight:800;line-height:1}
  .iklan sup{font-size:18px}
  .iklan span{font-weight:800;color:#b45309;text-align:right;line-height:1.3}

  /* Seksi geser */
  .seksi{display:flex;justify-content:space-between;align-items:center;margin:38px 0 14px}
  .seksi h2{font-size:24px;font-weight:800}
  .seksi a{background:#fff;color:var(--biru);font-weight:700;font-size:14px;padding:9px 18px;border-radius:999px;transition:background .2s}
  .seksi a:hover{background:#dfe8ff}
  .geser{display:flex;gap:18px;overflow-x:auto;padding:4px 2px 12px;scroll-snap-type:x mandatory;scrollbar-width:none}
  .geser::-webkit-scrollbar{display:none}
  .kartu{flex:0 0 min(340px,80%);scroll-snap-align:start}
  .kartu .gbr{height:150px;border-radius:26px;margin-bottom:10px;transition:transform .25s}
  .kartu:hover .gbr{transform:translateY(-4px)}
  .kartu p{font-weight:700;line-height:1.4;padding:0 4px}
  .g1{background:linear-gradient(120deg,#064e3b,#16a34a)}.g2{background:linear-gradient(120deg,#1e1b4b,#4338ca)}
  .g3{background:linear-gradient(120deg,#0f766e,#14b8a6)}.g4{background:linear-gradient(120deg,#9a3412,#f97316)}

  /* ============ HP / LAYAR KECIL ============ */
  @media (max-width:980px){
    .layanan{grid-template-columns:repeat(5,1fr)}
    .baris{grid-template-columns:1fr}
  }
  @media (max-width:860px){
    .hero{padding:64px 20px 120px 80px;border-radius:0 0 40px 40px}
    .isi{padding:0 16px}
    .tiket-atas{flex-direction:column;align-items:stretch;gap:12px;padding:20px}
    .tiga{justify-content:space-around}
    .saldo strong{font-size:28px}
    .tiket-bawah{margin:0 20px}
  }
  @media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
<script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
</head>
<body>

<button class="burger" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-samping"><i></i><i></i><i></i></button>

<aside class="side" id="menu-samping" aria-label="Menu utama">
  <div class="merek"><img src="img/logo.png" alt="Logo Arrivo">Arrivo</div>
  <nav class="menu">
    <a class="aktif" style="--n:1" href="beranda.php"><span>🏠</span>Beranda</a>
    <a style="--n:2" href="index.php?panel=kereta"><span>🚆</span>Kereta</a>
    <a style="--n:3" href="index.php?panel=tiket"><span>🎫</span>Tiket Saya</a>
    <a style="--n:4" href="index.php?panel=promo"><span>🏷️</span>Promo</a>
    <a style="--n:5" href="<?= $login ? "akun.php" : "login.php" ?>"><span>👤</span>Akun</a>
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
      <small><?= $salam ?></small>
      <h1><?= $login ? $h($nama) : "Selamat datang di Arrivo" ?></h1>
    </div>
    <?php if (!$login): ?><div class="aksi"><a class="bulat" style="width:auto;padding:0 20px;font-size:15px;font-weight:700" href="login.php">Masuk</a></div><?php endif; ?>
    <!-- rel kereta dekoratif -->
    <svg class="rel" viewBox="0 0 1000 150" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,255,255,.22)" stroke-width="10"/>
      <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,138,61,.75)" stroke-width="3" stroke-dasharray="2 14" stroke-linecap="round"/>
    </svg>
  </header>

  <div class="isi">

    <div class="tiket-bungkus">
      <div class="tiket">
        <div class="tiket-atas">
          <div class="saldo"><small>ArrivoPay</small><strong>Rp0 &rsaquo;</strong></div>
          <div class="tiga">
            <a href="#"><i>📷</i>Scan</a>
            <a href="#"><i>➕</i>Top Up</a>
            <a href="index.php?panel=riwayat"><i>🕘</i>Riwayat</a>
          </div>
        </div>
        <div class="tiket-bawah">
          <span>🪙 <b>0</b> Poin</span>
          <a class="level" href="<?= $login ? "index.php?panel=riwayat" : "login.php" ?>"><?= $login ? $tier["ikon"] . " " . $h($tier["nama"]) : "Masuk / Daftar" ?> &rsaquo;</a>
        </div>
      </div>
    </div>

    <div class="layanan">
      <a href="#" onclick="buka('kereta');return false"><i class="c1"><img src="img/antar-kota.jpg" alt=""></i>Antar Kota</a>
      <a href="#"><i class="c2"><img src="img/lokal.jpg" alt=""></i>Lokal</a>
      <a href="#"><i class="c3"><img src="img/komuter.jpg" alt=""></i>Komuter</a>
      <a href="#"><i class="c4"><img src="img/lrt.jpg" alt=""></i>LRT</a>
      <a href="#"><i class="c5"><img src="img/bandara.jpg" alt=""></i>Bandara</a>
    </div>
    <div class="layanan empat">
      <a href="#"><i class="c6"><img src="img/hotel.jpg" alt=""></i>Hotel</a>
      <a href="#"><i class="c7"><img src="img/taksi.jpg" alt=""></i>Taksi</a>
      <a href="#"><i class="c8"><img src="img/kartu.jpg" alt=""></i>Kartu Multi Trip</a>
      <a href="#"><i class="c9"><img src="img/lainnya.jpg" alt=""></i>Lebih Banyak</a>
    </div>

    <div class="baris">
      <section class="live">
        <div class="jalur" aria-hidden="true"><b></b><s></s><b></b><s></s><b class="hot"></b></div>
        <h2>Live Tracking <em>Baru ✦</em></h2>
        <p>Lihat lokasi dan status perjalanan kereta kamu secara real-time.</p>
        <a class="btn" href="#">Buka Live Tracking</a>
      </section>
      <section class="iklan">
        <b>81<sup>th</sup></b>
        <span>PESAN MUDAH,<br>TIBA TEPAT WAKTU</span>
      </section>
    </div>

    <div class="seksi"><h2>Promo terbaru</h2><a href="index.php?panel=promo">Lihat semua</a></div>
    <div class="geser">
      <a class="kartu" href="index.php?panel=promo"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></a>
      <a class="kartu" href="index.php?panel=promo"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></a>
    </div>

    <div class="seksi"><h2>Artikel pilihan</h2><a href="index.php?panel=artikel">Lihat semua</a></div>
    <div class="geser">
      <?php foreach ($ARTIKEL as $i => $a): $foto = "img/artikel" . ($i + 1) . ".jpg"; if (!is_file(__DIR__ . "/" . $foto)) $foto = "img/kereta.jpg"; ?>
        <a class="kartu" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener"><img class="gbr" style="display:block;width:100%;object-fit:cover" src="<?= $foto ?>" alt=""><p><?= $h($a[0]) ?></p><small><?= $h($a[2]) ?></small></a>
      <?php endforeach; ?>
    </div>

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