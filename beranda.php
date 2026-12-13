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
    <div class="slider" id="sliderArtikel">
      <div class="slider-track">
      <?php foreach ($ARTIKEL as $i => $a): $foto = "img/artikel" . ($i + 1) . ".jpg"; if (!is_file(__DIR__ . "/" . $foto)) $foto = "img/kereta.jpg"; ?>
        <a class="kartu" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener"><img class="gbr" src="<?= $foto ?>" alt="" onerror="this.onerror=null;this.src='img/kereta.jpg'"><p><?= $h($a[0]) ?></p><small><?= $h($a[2]) ?></small></a>
      <?php endforeach; ?>
      </div>
    </div>

  </div>

<script>
// Slider artikel: jalan sendiri ke kanan 1 kartu per langkah, tapi tetap bisa digeser
// (geser jari di HP, tarik pakai mouse, atau scroll horizontal) dan berputar tanpa putus.
(function () {
  var slider = document.getElementById("sliderArtikel");
  if (!slider) return;
  var track = slider.querySelector(".slider-track");
  var asli = [].slice.call(track.children), n = asli.length;
  if (n < 2) return;
  function salin(k) { var c = k.cloneNode(true); c.setAttribute("aria-hidden", "true"); c.tabIndex = -1; return c; }
  asli.forEach(function (k) { track.appendChild(salin(k)); });                              // set sesudah
  asli.slice().reverse().forEach(function (k) { track.insertBefore(salin(k), track.firstChild); }); // set sebelum

  function langkah() {
    var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
    return track.children[0].getBoundingClientRect().width + gap;
  }
  function kePosisiAwal() { slider.scrollLeft = n * langkah(); }
  function rapikan() {                       // loncat diam-diam supaya selalu di set tengah
    var w = n * langkah(), x = slider.scrollLeft;
    if (x >= 2 * w) slider.scrollLeft = x - w;
    else if (x < w) slider.scrollLeft = x + w;
  }
  function pasKartu() {                      // berhenti pas di kartu terdekat
    var st = langkah(), t = Math.round(slider.scrollLeft / st) * st;
    if (Math.abs(slider.scrollLeft - t) > 2) slider.scrollTo({ left: t, behavior: "smooth" });
  }

  var terakhir = 0, hover = false, idle;
  function disentuh() { terakhir = Date.now(); }
  slider.addEventListener("scroll", function () {
    clearTimeout(idle);
    idle = setTimeout(function () { rapikan(); pasKartu(); }, 140);
  }, { passive: true });
  ["touchstart", "wheel", "keydown"].forEach(function (e) { slider.addEventListener(e, disentuh, { passive: true }); });
  slider.addEventListener("mouseenter", function () { hover = true; });
  slider.addEventListener("mouseleave", function () { hover = false; });

  // tarik pakai mouse
  var tarik = false, geser = false, x0 = 0, s0 = 0;
  slider.addEventListener("pointerdown", function (e) {
    if (e.pointerType !== "mouse" || e.button !== 0) return;
    disentuh(); rapikan(); tarik = true; geser = false; x0 = e.clientX; s0 = slider.scrollLeft;
  });
  window.addEventListener("pointermove", function (e) {
    if (!tarik) return;
    var dx = e.clientX - x0;
    if (Math.abs(dx) > 5) { geser = true; slider.classList.add("drag"); }
    if (geser) slider.scrollLeft = s0 - dx;
  });
  window.addEventListener("pointerup", function () {
    if (!tarik) return;
    tarik = false; slider.classList.remove("drag"); disentuh(); rapikan(); pasKartu();
  });
  slider.addEventListener("click", function (e) { if (geser) { e.preventDefault(); geser = false; } }, true);
  slider.addEventListener("dragstart", function (e) { e.preventDefault(); });

  // jalan sendiri
  function maju() {
    if (tarik || document.hidden || Date.now() - terakhir < 4000) return;
    rapikan();
    slider.scrollTo({ left: Math.round(slider.scrollLeft / langkah()) * langkah() + langkah(), behavior: "smooth" });
  }
  window.addEventListener("resize", kePosisiAwal);
  window.addEventListener("load", kePosisiAwal);
  kePosisiAwal();
  if (!window.matchMedia("(prefers-reduced-motion: reduce)").matches) setInterval(maju, 3500);
})();
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>