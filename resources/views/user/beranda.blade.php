@extends('layouts.app', [
    'judulHalaman' => 'Beranda - Arrivo',
    'menuAktif'    => 'beranda',
    'cssHalaman'   => 'beranda',
    'temaBeranda'  => false,
    'heroSendiri'  => true,
    'login'        => ($login ?? false),
    'nama'         => ($nama ?? session("user_nama", "")),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
$STASIUN_HERO = [
  ['nama'=>'Gambir','kota'=>'Jakarta','foto'=>'/img/stasiun_gambir.jpeg','ket'=>'Pintu gerbang kereta jarak jauh ibu kota. Stasiun pertama dibuka tahun 1871; gedung yang sekarang dibangun 1988 sampai 1992 dengan atap bergaya joglo dan berdiri di atas jalur layang.','fakta'=>['+16 m dpl','Dibuka 1871','4 jalur']],
  ['nama'=>'Bandung','kota'=>'Jawa Barat','foto'=>'/img/stasiun_bandung.jpeg','ket'=>'Stasiun terbesar di Kota Bandung. Dibuka 17 Mei 1884 dan dirombak pada 1927 sampai 1928, sehingga nuansa kolonialnya masih terasa. Tercatat sebagai stasiun pertama di Indonesia dengan sinyal listrik.','fakta'=>['+709 m dpl','Dibuka 1884','7 peron']],
  ['nama'=>'Yogyakarta','kota'=>'DI Yogyakarta','foto'=>'/img/stasiun_jogja.jpeg','ket'=>'Dikenal sebagai Stasiun Tugu, tepat di ujung Jalan Malioboro. Dibuka 20 Juli 1887 bersama jalur Cilacap sampai Yogyakarta dan kini berstatus cagar budaya. Tugu sendiri berarti monumen.','fakta'=>['+113 m dpl','Dibuka 1887','Cagar budaya']],
  ['nama'=>'Surabaya Gubeng','kota'=>'Jawa Timur','foto'=>'/img/stasiun_gubeng.jpeg','ket'=>'Stasiun terbesar di Surabaya dan Jawa Timur. Dibuka 16 Mei 1878. Bangunan lama bergaya chalet di sisi barat dilindungi sebagai cagar budaya, sedangkan gedung baru di sisi timur selesai tahun 1996.','fakta'=>['+5 m dpl','Dibuka 1878','6 jalur']],
];
?>


  <div style="position:fixed;top:22px;right:24px;z-index:40;display:flex;align-items:center;gap:10px">
    <?php if (!$login && !session()->has('admin_id')): ?>
    <a href="/login" style="display:inline-flex;align-items:center;height:50px;padding:0 20px;border-radius:16px;background:rgba(15,34,87,.58);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.28);color:#fff;font-weight:700;font-size:15px;box-shadow:0 10px 24px -8px rgba(0,0,0,.45);transition:.2s">Masuk</a>
    <?php endif; ?>
    <a href="/hubungi" aria-label="Hubungi kami lewat Email" style="display:inline-flex;align-items:center;gap:9px;height:50px;padding:0 20px;border-radius:16px;background:#2563eb;color:#fff;font-weight:700;font-size:15px;border:1px solid rgba(255,255,255,.3);box-shadow:0 10px 24px -6px rgba(37,99,235,.65);transition:.2s">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2Zm0 4-8 5-8-5V6l8 5 8-5v2Z"/></svg>
      <span>Hubungi kami</span>
    </a>
  </div>

  <!-- ================= HERO LAYAR PENUH: 4 STASIUN ================= -->
  <section class="sh" id="heroStasiun" aria-label="Stasiun ternama Indonesia">
    <img class="sh-bg intro on" src="/img/halaman_utama.png" alt="" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
<?php foreach ($STASIUN_HERO as $s): ?>
    <img class="sh-bg" src="<?= $h($s["foto"]) ?>" alt="Stasiun <?= $h($s["nama"]) ?>" decoding="async" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
<?php endforeach; ?>

    <div class="sh-teks-wrap">
      <div class="sh-teks on">
        <div class="sh-kicker"><?= $h($sapaKecil ?? $salam ?? 'Selamat datang') ?></div>
        <h1><?= $h($sapaBesar ?? 'Jelajahi Indonesia dengan Kereta') ?></h1>
        <p>Ketuk salah satu stasiun ternama untuk mengenalnya lebih dekat.</p>
      </div>
<?php foreach ($STASIUN_HERO as $s): ?>
      <div class="sh-teks">
        <div class="sh-kicker">Stasiun &middot; <?= $h($s["kota"]) ?></div>
        <h2><?= $h($s["nama"]) ?></h2>
        <p><?= $h($s["ket"]) ?></p>
        <div class="sh-chips"><?php foreach ($s["fakta"] as $f): ?><span class="sh-chip"><?= $h($f) ?></span><?php endforeach; ?></div>
        <a class="sh-cta" href="/kereta">Pesan tiket &rarr;</a>
      </div>
<?php endforeach; ?>
    </div>

    <div class="sh-thumbs">
      <div class="sh-label">Jelajahi stasiun</div>
      <div class="sh-row" role="group" aria-label="Pilih stasiun">
<?php foreach ($STASIUN_HERO as $s): ?>
        <button type="button" class="sh-thumb" aria-pressed="false" aria-label="Stasiun <?= $h($s["nama"]) ?>">
          <img src="<?= $h($s["foto"]) ?>" alt="" decoding="async" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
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
          <a class="saldo" href="/topup" style="color:inherit"><small>ArrivoPay</small><strong><?= $h(\App\Services\DompetService::fmtRp($saldo)) ?> &rsaquo;</strong></a>
          <div class="tiga">
            <a href="<?= $login ? "/topup" : "/login?perlu=1" ?>"><i>➕</i>Top Up</a>
            <a href="/riwayat"><i>🕘</i>Riwayat</a>
          </div>
        </div>
        <div class="tiket-bawah">
          <span>🪙 <b><?= number_format($poin, 0, ",", ".") ?></b> Poin</span>
          <a class="level" href="<?= $login ? "/riwayat#member" : "/login" ?>"><?= $login ? ($tier["ikon"] ?? "🌱") . " " . $h($tier["nama"] ?? "Beginner") : "Masuk / Daftar" ?> &rsaquo;</a>
        </div>
      </div>
    </div>

    <div class="layanan">
      <a href="/kereta?jenis=antar-kota"><i class="c1"><img src="/img/antar-kota.jpg" alt=""></i>Antar Kota</a>
      <a href="/kereta?jenis=lokal"><i class="c2"><img src="/img/lokal.jpg" alt=""></i>Lokal</a>
      <a href="/kereta?jenis=komuter"><i class="c3"><img src="/img/komuter.jpg" alt=""></i>Komuter</a>
      <a href="/kereta?jenis=lrt"><i class="c4"><img src="/img/lrt.jpg" alt=""></i>LRT</a>
      <a href="/game"><i class="c9">🎮</i>Lebih Banyak</a>
    </div>

    <section class="judul-besar" aria-label="Arrivo">
      <div class="jb-kicker">Perjalanan 2026</div>
      <h2>Arrivo</h2>
      <p>Pesan tiket kereta, pantau perjalanan, dan hemat dengan promo, semuanya dalam satu aplikasi.</p>
      <div class="jb-chips"><span>Tiket Kereta</span><span>Live Tracking</span><span>Promo Hemat</span></div>
    </section>

    <div class="baris">
      <section class="live">
        <div class="jalur" aria-hidden="true"><b></b><s></s><b></b><s></s><b class="hot"></b></div>
        <h2>Live Tracking <em>Baru ✦</em></h2>
        <p>Lihat lokasi dan status perjalanan kereta kamu secara real-time.</p>
        <a class="btn" href="/kereta#live-tracking">Buka Live Tracking</a>
      </section>
      <section class="iklan">
        <b>81<sup>th</sup></b>
        <span>PESAN MUDAH,<br>TIBA TEPAT WAKTU</span>
      </section>
    </div>

    <div class="seksi"><h2>Promo terbaru</h2><a href="/promo">Lihat semua</a></div>
        <div class="slider" id="sliderPromo">
      <div class="slider-track">
      <?php foreach ($PROMO as $slug => $p): if ((fn($p) => date("Y-m-d") > $p["sampai"] ? "berakhir" : (date("Y-m-d") < $p["mulai"] ? "segera" : "aktif"))($p) === "berakhir") continue; ?>
        <a class="kartu" href="/promo?id=<?= urlencode($slug) ?>"><img class="gbr" src="<?= $h($p["gambar"]) ?>" alt="" draggable="false" onerror="this.onerror=null;this.src='/img/kereta.jpg'"><p><?= $h($p["judul"]) ?></p><small><?= $h($p["hadiah"]) ?> &middot; s.d. <?= $h(\App\Services\PromoDataService::tglIndo($p["sampai"])) ?></small></a>
      <?php endforeach; ?>
      </div>
    </div>

    <div class="seksi"><h2>Artikel pilihan</h2><a href="#sliderArtikel">Lihat semua</a></div>
    <div class="slider" id="sliderArtikel">
      <div class="slider-track">
      <?php foreach ($ARTIKEL as $i => $a): $foto = "/img/artikel" . ($i + 1) . ".jpg"; if (!is_file(public_path(ltrim($foto, '/')))) $foto = "/img/kereta.jpg"; ?>
        <a class="kartu" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener"><img class="gbr" src="<?= $foto ?>" alt="" onerror="this.onerror=null;this.src='/img/kereta.jpg'"><p><?= $h($a[0]) ?></p><small><?= $h($a[2]) ?></small></a>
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
  }, { threshold: 0.01, rootMargin: "0px 0px 100px 0px" });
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
function pasangSlider(id, jeda) {
  var slider = document.getElementById(id);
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
    if (!window.matchMedia("(prefers-reduced-motion: reduce)").matches) setInterval(maju, jeda);
}
pasangSlider("sliderArtikel", 3500);
pasangSlider("sliderPromo", 3500);
</script>


@endsection
