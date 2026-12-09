<?php
session_start();
// Ganti "nama" kalau di login.php kamu menyimpan nama user dengan kunci session lain
$nama = $_SESSION["nama"] ?? "Pengguna";
$jam  = (int)date("H");
$salam = $jam < 11 ? "Selamat Pagi" : ($jam < 15 ? "Selamat Siang" : ($jam < 19 ? "Selamat Sore" : "Selamat Malam"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda - Arrivo</title>
<style>
  :root{--ungu:#6d28d9;--ungu2:#8b5cf6;--biru:#2563eb;--oranye:#e8590c;--abu:#667085;--bg:#f5f6fb}
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:Arial,Helvetica,sans-serif;background:#e9eaf2;color:#101828}
  .app{max-width:480px;margin:0 auto;background:var(--bg);min-height:100vh;padding-bottom:84px;position:relative}
  a{text-decoration:none;color:inherit}

  /* Header */
  .head{background:linear-gradient(160deg,#4f46e5,#7c3aed 60%,#a855f7);color:#fff;padding:22px 18px 90px;display:flex;justify-content:space-between;align-items:center}
  .head small{opacity:.85;font-size:13px}
  .head b{display:block;font-size:16px;margin-top:2px;max-width:190px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .aksi{display:flex;gap:8px}
  .bulat{width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,.22);display:flex;align-items:center;justify-content:center;font-size:17px}

  /* Kartu saldo */
  .dompet{background:#fff;margin:-70px 14px 0;border-radius:18px;box-shadow:0 4px 18px rgba(16,24,40,.1);overflow:hidden}
  .dompet-atas{display:flex;align-items:center;padding:16px 14px}
  .saldo{flex:1.1;border-right:1px solid #eaecf0}
  .saldo span{font-size:13px;font-weight:bold;color:var(--oranye)}
  .saldo strong{display:block;font-size:20px;margin-top:4px}
  .menu-mini{flex:1.6;display:flex;justify-content:space-around}
  .menu-mini a{text-align:center;font-size:12px;color:#344054;font-weight:bold}
  .menu-mini i{display:block;font-style:normal;font-size:22px;margin-bottom:4px}
  .dompet-bawah{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-top:1px solid #eaecf0;font-size:13px;color:var(--abu)}
  .premium{background:#fff4cc;color:#a16207;font-weight:bold;padding:8px 16px;border-radius:20px}

  /* Layanan */
  .layanan{display:grid;grid-template-columns:repeat(5,1fr);gap:14px 4px;padding:20px 12px 6px;text-align:center;font-size:12px}
  .layanan i{display:flex;width:56px;height:56px;margin:0 auto 6px;border-radius:50%;align-items:center;justify-content:center;font-style:normal;font-size:24px;color:#fff}
  .layanan .l2 i{background:#eaf1ff;color:var(--biru)}
  .c1{background:linear-gradient(135deg,#4338ca,#6366f1)}.c2{background:linear-gradient(135deg,#f97316,#fbbf24)}
  .c3{background:linear-gradient(135deg,#dc2626,#f97316)}.c4{background:linear-gradient(135deg,#c026d3,#e879f9)}
  .c5{background:linear-gradient(135deg,#0ea5e9,#38bdf8)}

  /* Banner */
  .banner{margin:18px 14px 0;border-radius:16px;padding:18px;color:#fff;background:linear-gradient(120deg,#4f46e5,#9333ea 60%,#ec4899)}
  .banner h3{font-size:19px}
  .banner h3 em{font-style:normal;font-size:11px;background:#fff;color:#be123c;padding:2px 8px;border-radius:6px;margin-left:6px;vertical-align:middle}
  .banner p{font-size:13px;margin:6px 0 12px;opacity:.95;max-width:260px}
  .banner a{display:inline-block;background:#fff;color:var(--biru);font-weight:bold;font-size:14px;padding:10px 26px;border-radius:10px}
  .iklan{margin:14px 14px 0;border-radius:16px;height:130px;background:linear-gradient(120deg,#fef3c7,#fde68a);display:flex;align-items:center;justify-content:space-between;padding:0 20px;border:1px solid #e5e7eb}
  .iklan b{font-size:34px;color:#1e3a8a}.iklan span{font-size:15px;font-weight:bold;color:#b45309}

  /* Seksi geser */
  .seksi{display:flex;justify-content:space-between;align-items:center;margin:26px 14px 12px}
  .seksi h2{font-size:19px}
  .seksi a{border:1.5px solid var(--biru);color:var(--biru);font-weight:bold;font-size:13px;padding:8px 16px;border-radius:12px}
  .geser{display:flex;gap:12px;overflow-x:auto;padding:0 14px;scroll-snap-type:x mandatory}
  .geser::-webkit-scrollbar{display:none}
  .kartu{flex:0 0 78%;scroll-snap-align:start}
  .kartu .gbr{height:105px;border-radius:14px;margin-bottom:8px}
  .kartu p{font-size:13px;font-weight:bold;line-height:1.4}
  .g1{background:linear-gradient(120deg,#064e3b,#16a34a)}.g2{background:linear-gradient(120deg,#1e1b4b,#4338ca)}
  .g3{background:linear-gradient(120deg,#0f766e,#14b8a6)}.g4{background:linear-gradient(120deg,#9a3412,#f97316)}

  /* Navigasi bawah */
  .nav{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;max-width:480px;background:#fff;display:flex;justify-content:space-around;padding:10px 0 14px;box-shadow:0 -2px 12px rgba(16,24,40,.08)}
  .nav a{text-align:center;font-size:12px;color:var(--abu)}
  .nav a i{display:block;font-style:normal;font-size:22px;margin-bottom:2px}
  .nav a.aktif{color:var(--biru);font-weight:bold}
</style>
</head>
<body>
<div class="app">

  <div class="head">
    <div><small><?= $salam ?></small><b><?= htmlspecialchars(strtoupper($nama)) ?></b></div>
    <div class="aksi"><div class="bulat">🛒</div><div class="bulat">✉️</div></div>
  </div>

  <div class="dompet">
    <div class="dompet-atas">
      <div class="saldo"><span>ArrivoPay</span><strong>Rp0 &rsaquo;</strong></div>
      <div class="menu-mini">
        <a href="#"><i>📷</i>Scan</a>
        <a href="#"><i>➕</i>Top Up</a>
        <a href="#"><i>🕘</i>Riwayat</a>
      </div>
    </div>
    <div class="dompet-bawah"><span>🪙 <b>0</b> Poin</span><span class="premium">Premium &rsaquo;</span></div>
  </div>

  <div class="layanan">
    <a href="#"><i class="c1">🚆</i>Antar Kota</a>
    <a href="#"><i class="c2">🚊</i>Lokal</a>
    <a href="#"><i class="c3">🚇</i>Komuter</a>
    <a href="#"><i class="c4">🚈</i>LRT</a>
    <a href="#"><i class="c5">✈️</i>Bandara</a>
  </div>
  <div class="layanan" style="grid-template-columns:repeat(4,1fr);padding-top:8px">
    <a class="l2" href="#"><i>🏠</i>Hotel</a>
    <a class="l2" href="#"><i>🚗</i>Taksi</a>
    <a class="l2" href="#"><i>💳</i>Kartu Multi Trip</a>
    <a class="l2" href="#"><i>▦</i>Lebih Banyak</a>
  </div>

  <div class="banner">
    <h3>Live Tracking <em>Baru ✦</em></h3>
    <p>Lihat lokasi dan status perjalanan kereta kamu secara real-time.</p>
    <a href="#">Buka Live Tracking</a>
  </div>

  <div class="iklan"><b>81<sup style="font-size:12px">th</sup></b><span>SEMAKIN<br>MELAYANI</span></div>

  <div class="seksi"><h2>Promo Terbaru</h2><a href="#">Lihat Semua</a></div>
  <div class="geser">
    <div class="kartu"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></div>
    <div class="kartu"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></div>
  </div>

  <div class="seksi"><h2>Artikel Pilihan</h2><a href="#">Lihat Semua</a></div>
  <div class="geser">
    <div class="kartu"><div class="gbr g3"></div><p>Persiapan Armada Menjelang Libur Akhir Tahun</p></div>
    <div class="kartu"><div class="gbr g4"></div><p>Angkutan Barang Kereta Api Terus Meningkat</p></div>
  </div>

  <nav class="nav">
    <a class="aktif" href="beranda.php"><i>🏠</i>Beranda</a>
    <a href="#"><i>🚆</i>Kereta</a>
    <a href="#"><i>🎫</i>Tiket Saya</a>
    <a href="#"><i>🏷️</i>Promo</a>
    <a href="#"><i>👤</i>Akun</a>
  </nav>
</div>
</body>
</html>