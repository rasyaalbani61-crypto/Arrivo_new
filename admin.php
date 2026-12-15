<?php
require __DIR__ . "/auth.php";
wajib_admin();
// ===== TAMPILAN SEMENTARA: salinan beranda. Silakan edit bebas di file ini. =====
// Data dasar yang biasanya disiapkan index.php (di sini disiapkan sendiri)
require_once __DIR__ . "/dompet.php";   // fmt_rp()
$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
$login = true;
$nama  = $_SESSION["admin_nama"] ?? "Admin";
$jam   = (int)date("H");
$salam = $jam < 11 ? "Selamat Pagi" : ($jam < 15 ? "Selamat Siang" : ($jam < 19 ? "Selamat Sore" : "Selamat Malam"));
$tier  = ["kode" => "admin", "nama" => "Admin", "ikon" => "🛡️"];
$saldo = 0; $poin = 0;
$ARTIKEL = [
    ["Diskon 30 Persen Tiket KAI Masih Tersedia, 579 Ribu Tiket Telah Terjual untuk Nataru", " Hingga Rabu (9/12) pukul 10.00 WIB, PT Kereta Api Indonesia (Persero) (KAI) mencatat sebanyak 579.896 tiket diskon telah terjual atau mencapai 55,55 persen dari total kuota 1.043.896 tiket.", "ArtikelKAI, 09 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/diskon-30-persen-tiket-kai-masih-tersedia-579-ribu-tiket-telah-terjual-untuk-nataru"],
    ["Diskon 30% Tiket Kereta Api Nataru Makin Diminati, 53% Kuota Telah Terjual", "Hingga Selasa, 8 Desember 2026, pukul 10.00 WIB, penjualan tiket stimulus mencapai 558.983 tiket atau 53,55% dari total kuota sebanyak 1.043.896 tiket.", "ArtikelKAI, 08 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/diskon-30-tiket-kereta-api-nataru-makin-diminati-53-kuota-telah-terjual"],
    ["Daop 6 Yogyakarta masih punya kursi Nataru", "Tersedia 245.091 tempat duduk, sebagian besar untuk kereta jarak jauh.", "ANTARA, 13 Des 2026",
     "https://megapolitan.antaranews.com/berita/569311/245091-tiket-kereta-api-daop-6-yogyakarta-masih-tersedia-untuk-periode-libur-nataru"],
    ["KAI Sumut jual 32.726 tiket Nataru", "Angka per 8 Desember untuk berbagai tujuan di Sumatera Utara.", "VIVA Medan, 9 Des 2026",
     "https://medan.viva.co.id/sumut/16094-kai-sumut-catat-32726-tiket-kereta-api-nataru-20262027-ludes-terjual"],
];
?>
<?php
$judulHalaman = "Admin - Arrivo"; $menuAktif = "beranda"; $cssHalaman = "beranda";
$sapaKecil = "Panel Admin &middot; " . $salam;
$sapaBesar = $login ? $h($nama) : "Selamat datang di Arrivo";
$heroKanan = $login ? "" : '<div class="aksi"><a class="bulat" style="width:auto;padding:0 20px;font-size:15px;font-weight:700" href="login.php">Masuk</a></div>';
$heroSendiri = true;   // hero layar penuh dibuat di bawah, bukan hero bawaan layout

// ===== BAR ATAS (menempel saat di-scroll): nama, logo, tombol bantuan WhatsApp =====
// GANTI nomor ini dengan nomor WhatsApp admin/CS. Format: 62 + nomor tanpa 0 di depan, tanpa + atau spasi.
$WA_NOMOR = "62XXXXXXXXXX";   // <-- GANTI, contoh: 6281234567890
$namaBar  = $login ? trim($nama) : "Tamu";
$inisial  = mb_strtoupper(mb_substr($namaBar, 0, 1));
$linkBantuan = preg_match('/^62\d{8,13}$/', $WA_NOMOR)
    ? "https://wa.me/" . $WA_NOMOR . "?text=" . rawurlencode("Halo Arrivo, saya " . $namaBar . ". Saya butuh bantuan.")
    : "#";   // nomor belum diisi: tombol belum membuka WhatsApp
$fontTambahan = true;   // font Oswald + Barlow untuk judul hero dan bar atas
ob_start(); ?>
<header class="topbar">
  <div class="tb-kiri">
    <a class="tb-chip tb-nama" href="admin.php" title="<?= $h($namaBar) ?>">
      <b class="tb-avatar"><?= $h($inisial) ?></b><span><?= $h($namaBar) ?></span>
    </a>
    <a class="tb-chip tb-merek" href="beranda.php" aria-label="Arrivo, ke beranda">
      <img src="img/logo.png" alt=""><span>Arrivo</span>
    </a>
  </div>
  <div class="tb-kanan">
    <a class="tb-chip tb-masuk" href="logout.php">Keluar</a>
    <?php if (!$login): ?><a class="tb-chip tb-masuk" href="login.php">Masuk</a><?php endif; ?>
    <a class="tb-wa" href="<?= $h($linkBantuan) ?>" target="_blank" rel="noopener" aria-label="Hubungi kami lewat WhatsApp">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.27-1.38a9.9 9.9 0 0 0 4.72 1.2h.01c5.46 0 9.91-4.45 9.91-9.91A9.85 9.85 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.18-1.14l-.3-.18-3.13.82.83-3.05-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24a8.2 8.2 0 0 1 8.24 8.25c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18-.06-.1-.23-.16-.48-.29Z"/></svg>
      <span>Hubungi kami</span>
    </a>
  </div>
</header>
<?php $topbarHtml = ob_get_clean();

// ===== 4 STASIUN UNTUK HERO (ubah teks / foto di sini) =====
// foto = file di folder img/, ket = tentang stasiun, fakta = 3 label kecil
$STASIUN_HERO = [
    ["nama" => "Gambir", "kota" => "Jakarta", "foto" => "img/stasiun_gambir.jpeg",
     "ket" => "Pintu gerbang kereta jarak jauh ibu kota. Stasiun pertama dibuka tahun 1871; gedung yang sekarang dibangun 1988 sampai 1992 dengan atap bergaya joglo dan berdiri di atas jalur layang.",
     "fakta" => ["+16 m dpl", "Dibuka 1871", "4 jalur"]],
    ["nama" => "Bandung", "kota" => "Jawa Barat", "foto" => "img/stasiun_bandung.jpeg",
     "ket" => "Stasiun terbesar di Kota Bandung. Dibuka 17 Mei 1884 dan dirombak pada 1927 sampai 1928, sehingga nuansa kolonialnya masih terasa. Tercatat sebagai stasiun pertama di Indonesia dengan sinyal listrik.",
     "fakta" => ["+709 m dpl", "Dibuka 1884", "7 peron"]],
    ["nama" => "Yogyakarta", "kota" => "DI Yogyakarta", "foto" => "img/stasiun_jogja.jpeg",
     "ket" => "Dikenal sebagai Stasiun Tugu, tepat di ujung Jalan Malioboro. Dibuka 20 Juli 1887 bersama jalur Cilacap sampai Yogyakarta dan kini berstatus cagar budaya. Tugu sendiri berarti monumen.",
     "fakta" => ["+113 m dpl", "Dibuka 1887", "Cagar budaya"]],
    ["nama" => "Surabaya Gubeng", "kota" => "Jawa Timur", "foto" => "img/stasiun_gubeng.jpeg",
     "ket" => "Stasiun terbesar di Surabaya dan Jawa Timur. Dibuka 16 Mei 1878. Bangunan lama bergaya chalet di sisi barat dilindungi sebagai cagar budaya, sedangkan gedung baru di sisi timur selesai tahun 1996.",
     "fakta" => ["+5 m dpl", "Dibuka 1878", "6 jalur"]],
];
include __DIR__ . "/layout_atas.php";
?>

  <!-- ================= HERO LAYAR PENUH: 4 STASIUN ================= -->
  <section class="sh" id="heroStasiun" aria-label="Stasiun ternama Indonesia">
    <img class="sh-bg intro on" src="img/halaman_utama.png" alt="" onerror="this.onerror=null;this.src='img/kereta.jpg'">
<?php foreach ($STASIUN_HERO as $s): ?>
    <img class="sh-bg" src="<?= $h($s["foto"]) ?>" alt="Stasiun <?= $h($s["nama"]) ?>" decoding="async" onerror="this.onerror=null;this.src='img/kereta.jpg'">
<?php endforeach; ?>

    <div class="sh-teks-wrap">
      <div class="sh-teks on">
        <div class="sh-kicker"><?= $sapaKecil ?></div>
        <h1><?= $sapaBesar ?></h1>
        <p>Ketuk salah satu stasiun ternama untuk mengenalnya lebih dekat.</p>
      </div>
<?php foreach ($STASIUN_HERO as $s): ?>
      <div class="sh-teks">
        <div class="sh-kicker">Stasiun &middot; <?= $h($s["kota"]) ?></div>
        <h2><?= $h($s["nama"]) ?></h2>
        <p><?= $h($s["ket"]) ?></p>
        <div class="sh-chips"><?php foreach ($s["fakta"] as $f): ?><span class="sh-chip"><?= $h($f) ?></span><?php endforeach; ?></div>
        <a class="sh-cta" href="kereta.php">Pesan tiket &rarr;</a>
      </div>
<?php endforeach; ?>
    </div>

    <div class="sh-thumbs">
      <div class="sh-label">Jelajahi stasiun</div>
      <div class="sh-row" role="group" aria-label="Pilih stasiun">
<?php foreach ($STASIUN_HERO as $s): ?>
        <button type="button" class="sh-thumb" aria-pressed="false" aria-label="Stasiun <?= $h($s["nama"]) ?>">
          <img src="<?= $h($s["foto"]) ?>" alt="" decoding="async" onerror="this.onerror=null;this.src='img/kereta.jpg'">
          <span><?= $h($s["nama"]) ?><small><?= $h($s["kota"]) ?></small></span>
        </button>
<?php endforeach; ?>
      </div>
    </div>
    <a class="sh-scroll" href="#isiBeranda" aria-label="Geser ke bawah">Geser<i></i></a>
  </section>

  <div class="isi" id="isiBeranda">

    <div class="tiket-bungkus">
      <div class="tiket">
        <div class="tiket-atas">
          <a class="saldo" href="topup.php" style="color:inherit"><small>ArrivoPay</small><strong><?= $h(fmt_rp($saldo)) ?> &rsaquo;</strong></a>
          <div class="tiga">
            <a href="#"><i>📷</i>Scan</a>
            <a href="<?= $login ? "topup.php" : "login.php?perlu=1" ?>"><i>➕</i>Top Up</a>
            <a href="index.php?panel=riwayat"><i>🕘</i>Riwayat</a>
          </div>
        </div>
        <div class="tiket-bawah">
          <span>🪙 <b><?= number_format($poin, 0, ",", ".") ?></b> Poin</span>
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
// Animasi muncul: tiap blok mengambang naik saat masuk layar (hanya sekali).
(function () {
  var daftar = [
    [".tiket-bungkus", 0],
    [".layanan a", 70],            // satu per satu, selang 70 ms
    [".baris > section", 120],
    [".seksi", 0],
    [".geser .kartu", 110],
    [".slider", 0]
  ];
  var semua = [];
  daftar.forEach(function (d) {
    [].forEach.call(document.querySelectorAll(d[0]), function (el, i) {
      el.classList.add("rv");
      el.style.setProperty("--d", (i * d[1]) + "ms");
      semua.push(el);
    });
  });
  if (!("IntersectionObserver" in window)) { semua.forEach(function (el) { el.classList.add("in"); }); return; }
  var io = new IntersectionObserver(function (hasil) {
    hasil.forEach(function (h) {
      if (h.isIntersecting) { h.target.classList.add("in"); io.unobserve(h.target); }
    });
  }, { threshold: 0.12, rootMargin: "0px 0px -6% 0px" });
  semua.forEach(function (el) { io.observe(el); });
})();
</script>

<script>
// Hero stasiun: klik foto kecil, foto besar memudar masuk dan teks tentang stasiun muncul di kiri.
// Klik foto yang sama lagi (atau tekan Esc) untuk kembali ke tampilan awal.
(function () {
  var hero = document.getElementById("heroStasiun");
  if (!hero) return;
  var bgs = hero.querySelectorAll(".sh-bg"), teks = hero.querySelectorAll(".sh-teks"), thumbs = hero.querySelectorAll(".sh-thumb");
  function pilih(i) {                       // i = -1 : tampilan awal, 0..3 : stasiun
    [].forEach.call(bgs, function (b, k) { b.classList.toggle("on", k === i + 1); });
    [].forEach.call(teks, function (t, k) { t.classList.toggle("on", k === i + 1); });
    [].forEach.call(thumbs, function (t, k) { t.classList.toggle("aktif", k === i); t.setAttribute("aria-pressed", k === i); });
  }
  [].forEach.call(thumbs, function (t, k) {
    t.addEventListener("click", function () { pilih(t.classList.contains("aktif") ? -1 : k); });
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") pilih(-1); });
})();
</script>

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