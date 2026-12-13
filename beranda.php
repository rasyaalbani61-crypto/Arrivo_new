<?php
// Tampilan beranda, dipanggil oleh index.php
// Kalau dibuka langsung, siapkan data lewat index.php (yang akan memanggil file ini lagi)
if (!isset($h)) {
    // Tamu yang tadi mengisi form tiket dikembalikan ke kereta.php setelah login
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION["user_id"], $_SESSION["draft"])) { header("Location: kereta.php"); exit; }
    session_write_close(); // index.php membuka session sendiri
    require __DIR__ . "/index.php"; exit;
}
?>
<?php
$judulHalaman = "Beranda - Arrivo"; $menuAktif = "beranda"; $cssHalaman = "beranda";
$sapaKecil = $salam;
$sapaBesar = $login ? $h($nama) : "Selamat datang di Arrivo";
$heroKanan = $login ? "" : '<div class="aksi"><a class="bulat" style="width:auto;padding:0 20px;font-size:15px;font-weight:700" href="login.php">Masuk</a></div>';
include __DIR__ . "/layout_atas.php";
?>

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
      <a href="kereta.php"><i class="c1"><img src="img/antar-kota.jpg" alt=""></i>Antar Kota</a>
      <a href="#"><i class="c2"><img src="img/lokal.jpg" alt=""></i>Lokal</a>
      <a href="#"><i class="c3"><img src="img/komuter.jpg" alt=""></i>Komuter</a>
      <a href="#"><i class="c4"><img src="img/lrt.jpg" alt=""></i>LRT</a>
      <a href="#"><i class="c5"><img src="img/bandara.jpg" alt=""></i>Bandara</a>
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

    <div class="seksi"><h2>Promo terbaru</h2><a href="promo.php">Lihat semua</a></div>
    <div class="geser">
      <a class="kartu" href="promo.php"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></a>
      <a class="kartu" href="promo.php"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></a>
    </div>

    <div class="seksi"><h2>Artikel pilihan</h2><a href="index.php?panel=artikel">Lihat semua</a></div>
    <div class="geser">
      <?php foreach ($ARTIKEL as $i => $a): $foto = "img/artikel" . ($i + 1) . ".jpg"; if (!is_file(__DIR__ . "/" . $foto)) $foto = "img/kereta.jpg"; ?>
        <a class="kartu" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener"><img class="gbr" style="display:block;width:100%;object-fit:cover" src="<?= $foto ?>" alt=""><p><?= $h($a[0]) ?></p><small><?= $h($a[2]) ?></small></a>
      <?php endforeach; ?>
    </div>

  </div>
<?php include __DIR__ . "/layout_bawah.php"; ?>