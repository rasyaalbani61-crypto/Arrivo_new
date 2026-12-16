<?php
require __DIR__ . "/auth.php";
tanpa_cache();
$login = sudah_login();
require __DIR__ . "/koneksi.php";
require_once __DIR__ . "/dompet.php";
$poinAkun = $login ? dompet_ambil($pdo, (int)$_SESSION["user_id"])[1] : 0;
$hariIni  = $login ? min(GAME_MAKS_HARIAN, poin_game_hari_ini($pdo, (int)$_SESSION["user_id"])) : 0;

$judulHalaman = "Kereta Koin - Arrivo";
$menuAktif = "";
$temaBeranda = true;
$sapaKecil = "Games";
$sapaBesar = "Kereta Koin";
include __DIR__ . "/layout_atas.php";
?>

<style>
.game-kotak{text-align:center}
.game-skor{display:flex;flex-wrap:wrap;justify-content:center;gap:24px;font-weight:800;font-size:18px;margin-bottom:14px}
.game-skor b{color:#ffb347}
.game-papan{position:relative;width:100%;max-width:450px;margin:0 auto}
.game-papan canvas{display:block;width:100%;border-radius:18px;border:1px solid rgba(255,255,255,.28);touch-action:none}
.game-layar{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;
  padding:20px;border-radius:18px;background:rgba(6,21,71,.86)}
.game-layar[hidden]{display:none}
#layar{background:linear-gradient(rgba(6,21,71,.55),rgba(6,21,71,.85)),url("img/game_kereta.jpg") 80% center/cover,#061547}
.game-layar h3{font-size:24px}
.game-arah{display:grid;grid-template-columns:repeat(3,64px);gap:8px;justify-content:center;margin-top:16px}
.game-arah button{height:54px;border-radius:14px;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.12);
  color:#fff;font-size:22px;cursor:pointer;touch-action:manipulation}
.game-arah [data-a="atas"]{grid-column:2}
.game-arah [data-a="kiri"]{grid-column:1}
.petunjuk{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:18px}
.petunjuk div{display:flex;flex-direction:column;align-items:center;gap:8px;padding:14px 16px;border-radius:14px;
  background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22)}
.petunjuk span{display:flex;gap:5px;align-items:center;min-height:42px}
.petunjuk kbd{display:inline-block;min-width:40px;padding:8px 10px;border-radius:9px;background:#fff;color:#0f2257;
  font:900 18px/1.3 sans-serif;box-shadow:0 4px 0 #94a3b8}
.petunjuk kbd.lebar{min-width:150px;background:#ffb347}
.petunjuk .geser{font-size:30px}
.petunjuk b{font-size:16px}
.notif-poin{position:fixed;z-index:9999;padding:12px 18px;border-radius:14px;background:#0f2257;border:1px solid rgba(255,255,255,.25);
  color:#fff;font-weight:800;white-space:nowrap;box-shadow:0 8px 24px rgba(0,0,0,.35)}
</style>

<?php if ($login): ?>
<div class="notif-poin" id="notifPoin" style="top:90px;left:16px">🪙 <b id="totalPoin"><?= number_format($poinAkun, 0, ",", ".") ?></b> poin</div>
<?php endif; ?>

<div class="isi">
  <div class="wadah">
    <div class="kotak isi-penuh game-kotak">
      <div class="game-skor">
        <span>🪙 Koin: <b id="koin">0</b></span>
        <span>🏆 Terbaik: <b id="terbaik">0</b></span>
        <?php if ($login): ?>
        <span>📅 Hari ini: <b><span id="hariIni"><?= $hariIni ?></span>/<?= GAME_MAKS_HARIAN ?></b></span>
        <?php endif; ?>
      </div>

      <div class="game-papan">
        <canvas id="papan" width="450" height="414" aria-label="Papan permainan Kereta Koin"></canvas>
        <div class="game-layar" id="layar">
          <h3 id="judul">🚂 Kereta Koin</h3>
          <p id="pesan">Kumpulkan koin. Tiap koin menambah satu gerbong. Jangan tabrak dinding, batu, atau gerbongmu sendiri.</p>
          <button type="button" class="tombol" id="mulai">Mulai Main</button>
        </div>
      </div>

      <div class="game-arah" id="arah">
        <button type="button" data-a="atas" aria-label="Atas">▲</button>
        <button type="button" data-a="kiri" aria-label="Kiri">◀</button>
        <button type="button" data-a="bawah" aria-label="Bawah">▼</button>
        <button type="button" data-a="kanan" aria-label="Kanan">▶</button>
      </div>
      <div class="petunjuk">
        <div><span><kbd>▲</kbd><kbd>◀</kbd><kbd>▼</kbd><kbd>▶</kbd></span><b>Gerak</b></div>
        <div><span><kbd>W</kbd><kbd>A</kbd><kbd>S</kbd><kbd>D</kbd></span><b>Gerak</b></div>
        <div><span><kbd class="lebar">SPASI</kbd></span><b>📢 Klakson</b></div>
        <div><span class="geser">👆↔</span><b>Geser (HP)</b></div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var N = 15, S = 30;   // 15 x 15 petak, tiap petak 30px
  var cv = document.getElementById("papan"), g = cv.getContext("2d");
  var layar = document.getElementById("layar");
  var ARAH = { atas: [0, -1], bawah: [0, 1], kiri: [-1, 0], kanan: [1, 0] };
  var kereta, arah, antre, koin, skor, timer = null;
  var terbaik = 0;
  var ekor = null, dimakan = null, waktu = 0, lama = 0, maju = 1;   // untuk gerak halus (maju: 0 sampai 1)
  try { terbaik = +localStorage.getItem("arrivo_kereta_koin") || 0; } catch (e) {}
  document.getElementById("terbaik").textContent = terbaik;

  // ===== Poin akun: simpan koin + notif di samping ARRIVO =====
  var sesi = null;
  var BATAS = <?= GAME_MAKS_HARIAN ?>, hariIni = <?= $hariIni ?>;
  function tampilHariIni(n) {
    var el = document.getElementById("hariIni");
    if (el) el.textContent = Math.min(BATAS, n);
  }
  function kirim(data) {
    return fetch("simpan_koin.php", { method: "POST", body: new URLSearchParams(data) }).then(function (r) {
      return r.text().then(function (t) {
        try { return JSON.parse(t); }
        catch (e) { console.error("simpan_koin.php:", r.status, t); throw e; }
      });
    });
  }
  function simpanKoin(jumlah) {
    var awalan = "Kamu mengumpulkan " + jumlah + " koin. ";
    var pesan = document.getElementById("pesan"), s = sesi;
    sesi = null;
    pesan.textContent = awalan + "Menyimpan...";
    (s || Promise.resolve({ ok: false, pesan: "Poin belum tersimpan." }))
      .then(function (m) { return m.ok ? kirim({ aksi: "selesai", id: m.id, koin: jumlah }) : m; })
      .then(function (h) {
        pesan.textContent = awalan + h.pesan;
        if (h.hariIni !== undefined) { hariIni = h.hariIni; tampilHariIni(hariIni); }
        var total = document.getElementById("totalPoin");
        if (total && h.poin !== undefined) total.textContent = Number(h.poin).toLocaleString("id-ID");
        aturNotif();
      })
      .catch(function () { pesan.textContent = awalan + "Gagal menyimpan (cek Console, F12)."; });
  }
  function aturNotif() {
    var notif = document.getElementById("notifPoin");
    if (!notif) return;
    var el = Array.prototype.find.call(document.querySelectorAll("body *"), function (e) {
      return !e.children.length && e.textContent.trim().toUpperCase() === "ARRIVO";
    });
    while (el && el.parentElement && el.parentElement.textContent.trim().toUpperCase() === "ARRIVO") el = el.parentElement;
    var r = el && el.getBoundingClientRect();
    if (!r || !r.width) return;
    var muat = r.right + 12 + notif.offsetWidth < window.innerWidth;
    notif.style.left = (muat ? r.right + 12 : r.left) + "px";
    notif.style.top = (muat ? r.top + (r.height - notif.offsetHeight) / 2 : r.bottom + 8) + "px";
  }
  window.addEventListener("load", aturNotif);
  window.addEventListener("resize", aturNotif);
  window.addEventListener("scroll", aturNotif, { passive: true });

  // ===== Suara: musik saat main + klakson pakai spasi =====
  var musik = new Audio("lagu/sound_game.mp3"), klakson = new Audio("lagu/sound_klakson.mp3");
  musik.loop = true; musik.volume = 0.5;
  klakson.loop = true; klakson.preload = "auto";   // diulang selama spasi ditahan
  var stopKlakson = null;
  function putarSuara(a) { var janji = a.play(); if (janji) janji.catch(function () {}); }
  function bunyiKlakson() {
    clearTimeout(stopKlakson);
    klakson.currentTime = 0; putarSuara(klakson);   // tiap ditekan mulai dari awal
  }
  function lepasKlakson() {
    clearTimeout(stopKlakson);
    stopKlakson = setTimeout(function () { klakson.pause(); }, 1000);   // berhenti 1 detik setelah dilepas
  }
  window.addEventListener("blur", lepasKlakson);   // jaga-jaga kalau pindah tab saat spasi ditahan
  function spasi(e) {
    if (e.code !== "Space" || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) return;
    e.preventDefault();   // spasi tidak menggulir halaman atau menekan tombol
    if (e.type === "keyup") lepasKlakson();
    else if (!e.repeat) bunyiKlakson();
  }
  document.addEventListener("keydown", spasi);
  document.addEventListener("keyup", spasi);

  // ===== Batu, ledakan, dan angka "+1" =====
  var JEDA_BATU = 5000, LAMA_BATU = 3000, JUMLAH_BATU = 3;   // milidetik, milidetik, banyak batu
  var batu = [], batuMuncul = 0, batuHilang = 0, melayang = [], ledakan = null, tunda = null;

  function urusBatu() {
    if (!timer) return;
    var kini = performance.now();
    if (batu.length && kini >= batuHilang) batu = [];
    if (kini < batuMuncul) return;
    batuMuncul = kini + JEDA_BATU;
    batuHilang = kini + LAMA_BATU;
    var kosong = [];
    for (var x = 0; x < N; x++)
      for (var y = 0; y < N; y++) {
        // tidak muncul di kereta, di koin, atau terlalu dekat kepala kereta
        if (diKereta(x, y, kereta) || (koin && koin.x === x && koin.y === y)) continue;
        if (Math.abs(x - kereta[0].x) + Math.abs(y - kereta[0].y) < 4) continue;
        kosong.push({ x: x, y: y });
      }
    batu = [];
    while (batu.length < JUMLAH_BATU && kosong.length)
      batu.push(kosong.splice(Math.floor(Math.random() * kosong.length), 1)[0]);
  }

  function gambarBatu(b) {
    if (batuHilang - performance.now() < 700 && Math.floor(performance.now() / 100) % 2) return;   // berkedip sebelum hilang
    var x = b.x * S, y = ATAS + b.y * T;
    bayang(x + 17, y + 19, 13, 6);
    segi([[x + 3, y + 19], [x + 5, y + 6], [x + 12, y - 3], [x + 22, y - 1], [x + 28, y + 10], [x + 26, y + 20], [x + 14, y + 23]], "#64748b");
    segi([[x + 5, y + 6], [x + 12, y - 3], [x + 22, y - 1], [x + 17, y + 8]], "#cbd5e1");
    segi([[x + 17, y + 8], [x + 22, y - 1], [x + 28, y + 10], [x + 26, y + 20]], "#475569");
  }

  function meledak(x, y) {
    clearTimeout(timer); timer = null; lama = 0; musik.pause();
    var serpih = [], warna = ["#fde047", "#fb923c", "#ef4444", "#94a3b8"];
    for (var i = 0; i < 36; i++) {
      var sudut = Math.random() * 6.28, laju = 40 + Math.random() * 110;
      serpih.push({ vx: Math.cos(sudut) * laju, vy: Math.sin(sudut) * laju, r: 2 + Math.random() * 5, warna: warna[i % 4] });
    }
    ledakan = { x: x * S + S / 2, y: ATAS + y * T + T / 2, mulai: performance.now(), serpih: serpih };
    tunda = setTimeout(selesai, 900);   // tunggu animasi selesai baru tampilkan layar akhir
  }

  function gambarEfek() {
    var kini = performance.now();
    if (ledakan) {
      var t = (kini - ledakan.mulai) / 900;
      if (t < 1) {
        g.save();
        g.globalAlpha = 1 - t;
        g.fillStyle = "#f97316"; g.beginPath(); g.arc(ledakan.x, ledakan.y, 10 + t * 55, 0, 7); g.fill();
        g.fillStyle = "#fef08a"; g.beginPath(); g.arc(ledakan.x, ledakan.y, 6 + t * 30, 0, 7); g.fill();
        ledakan.serpih.forEach(function (p) {
          g.fillStyle = p.warna; g.beginPath();
          g.arc(ledakan.x + p.vx * t, ledakan.y + p.vy * t + 60 * t * t, p.r * (1 - t / 2), 0, 7); g.fill();
        });
        g.restore();
      }
    }
    melayang = melayang.filter(function (m) { return kini - m.mulai < 800; });
    melayang.forEach(function (m) {
      var t = (kini - m.mulai) / 800, naik = 48 * (1 - (1 - t) * (1 - t));
      g.save();
      g.globalAlpha = t < 0.6 ? 1 : (1 - t) / 0.4;
      g.font = "900 22px sans-serif"; g.textAlign = "center";
      g.lineWidth = 4; g.strokeStyle = "#0b1020"; g.fillStyle = "#fde047";
      g.strokeText(m.teks, m.x, m.y - naik); g.fillText(m.teks, m.x, m.y - naik);
      g.restore();
    });
  }

  function awal() {
    batu = []; melayang = []; ledakan = null; clearTimeout(tunda);
    batuMuncul = performance.now() + JEDA_BATU;
    kereta = [{ x: 4, y: 7 }, { x: 3, y: 7 }, { x: 2, y: 7 }];
    arah = ARAH.kanan; antre = []; skor = 0;
    ekor = null; dimakan = null; lama = 0;
    document.getElementById("koin").textContent = 0;
    taruhKoin();
  }

  function diKereta(x, y, daftar) {
    return daftar.some(function (p) { return p.x === x && p.y === y; });
  }

  function taruhKoin() {
    var kosong = [];
    for (var x = 0; x < N; x++)
      for (var y = 0; y < N; y++)
        if (!diKereta(x, y, kereta) && !diKereta(x, y, batu)) kosong.push({ x: x, y: y });
    koin = kosong.length ? kosong[Math.floor(Math.random() * kosong.length)] : null;
  }

  // ===== Tampilan 3D: papan dimiringkan, tiap benda punya tinggi dan bayangan =====
  var T = 24, ATAS = 40;   // T = tinggi petak di layar (lebih pendek dari lebar = kesan miring)

  function segi(titik, warna) {
    g.fillStyle = warna; g.beginPath();
    titik.forEach(function (t, i) { g[i ? "lineTo" : "moveTo"](t[0], t[1]); });
    g.closePath(); g.fill();
  }

  // balok 3D: sisi depan + sisi atas
  function balok(x, y, w, d, t, dasar, atas, depan) {
    var bawah = y + d;
    g.fillStyle = depan; g.fillRect(x, bawah - dasar - t, w, t);
    var gr = g.createLinearGradient(x, y - dasar - t, x + w, bawah - dasar - t);
    gr.addColorStop(0, atas[0]); gr.addColorStop(1, atas[1]);
    g.fillStyle = gr; g.fillRect(x, y - dasar - t, w, d);
  }

  function bayang(cx, cy, rx, ry) {
    g.fillStyle = "rgba(0,0,0,.35)"; g.beginPath(); g.ellipse(cx, cy, rx, ry, 0, 0, 7); g.fill();
  }

  function gambarPapan() {
    g.clearRect(0, 0, cv.width, cv.height);
    g.fillStyle = "#071436"; g.fillRect(0, 0, cv.width, cv.height);
    for (var x = 0; x < N; x++)
      for (var y = 0; y < N; y++) {
        g.fillStyle = (x + y) % 2 ? "#12307f" : "#102b73";
        g.fillRect(x * S, ATAS + y * T, S, T);
      }
    var b = ATAS + N * T;
    segi([[0, b], [cv.width, b], [cv.width, b + 14], [0, b + 14]], "#06123a");   // tebal papan
  }

  // posisi gerbong di antara petak lama dan petak baru
  function posisi(i) {
    var p = kereta[i];
    var q = !lama ? p : (kereta[i + 1] || ekor || p);
    return { x: q.x + (p.x - q.x) * maju, y: q.y + (p.y - q.y) * maju, dx: p.x - q.x, dy: p.y - q.y };
  }

  function gambarKoin(koin) {
    var cx = koin.x * S + S / 2, cy = ATAS + koin.y * T + T / 2;
    var putar = Math.abs(Math.cos(Date.now() / 400)) * 8 + 3;   // koin berputar pelan
    bayang(cx, cy + 5, 10, 4);
    g.fillStyle = "#a16207"; g.beginPath(); g.ellipse(cx + 2, cy - 7, putar, 11, 0, 0, 7); g.fill();
    var gr = g.createLinearGradient(cx - 10, cy - 18, cx + 10, cy + 4);
    gr.addColorStop(0, "#fff1a8"); gr.addColorStop(1, "#eab308");
    g.fillStyle = gr; g.beginPath(); g.ellipse(cx, cy - 7, putar, 11, 0, 0, 7); g.fill();
  }

  function gambarGerbong(i) {
    var p = posisi(i), x = p.x * S, y = ATAS + p.y * T;
    var datar = (p.dx || p.dy) ? p.dx !== 0 : (i === 0 ? arah[0] !== 0 : kereta[i - 1].x !== kereta[i].x);
    var w = datar ? 28 : 22, d = datar ? 17 : 22;
    var bx = x + (S - w) / 2, by = y + (T - d) / 2;
    bayang(x + S / 2 + 3, y + T / 2 + 6, w / 2 + 2, d / 2 + 1);

    balok(bx + 2, by + 2, w - 4, d - 4, 5, 0, ["#1f2937", "#111827"], "#0b1020");   // rangka + roda
    var loko = i === 0;
    balok(bx, by, w, d, 13, 4, loko ? ["#f8fafc", "#cbd5e1"] : ["#e2e8f0", "#94a3b8"], loko ? "#e2e8f0" : "#cbd5e1");

    var fy = by + d - 17;   // bagian atas sisi depan
    g.fillStyle = "#1e3a8a"; g.fillRect(bx, fy + 8, w, 3);                 // garis biru
    g.fillStyle = "#ea580c"; g.fillRect(bx, fy + 11, w, 2);                // garis oranye
    g.fillStyle = "#0f172a";
    for (var j = 3; j + 5 <= w - 2; j += 8) g.fillRect(bx + j, fy + 2, 5, 5);   // jendela

    if (loko) {   // kabin lebih tinggi di bagian depan + lampu
      var kx = bx + w / 2 - 7 + arah[0] * 6, ky = by + d / 2 - 6 + arah[1] * 4;
      balok(kx, ky, 14, 12, 6, 17, ["#fb923c", "#c2410c"], "#9a3412");
      g.fillStyle = "#fde68a"; g.beginPath();
      g.arc(x + S / 2 + arah[0] * (w / 2 - 1), y + T / 2 + arah[1] * (d / 2 - 1) - 10, 2.5, 0, 7); g.fill();
    } else {
      balok(bx + 3, by + 3, w - 6, d - 6, 2, 17, ["#64748b", "#475569"], "#334155");   // atap
    }
  }

  function gambar() {
    urusBatu();
    maju = lama ? Math.min(1, (performance.now() - waktu) / lama) : 1;
    gambarPapan();
    var benda = [];
    kereta.forEach(function (_, i) { benda.push({ y: posisi(i).y, urut: kereta.length - i, buat: function () { gambarGerbong(i); } }); });
    [koin, maju < 0.8 ? dimakan : null].forEach(function (k) {
      if (k) benda.push({ y: k.y, urut: 0, buat: function () { gambarKoin(k); } });
    });
    batu.forEach(function (b) { benda.push({ y: b.y, urut: 0, buat: function () { gambarBatu(b); } }); });
    // digambar dari belakang ke depan supaya tumpukannya benar
    benda.sort(function (a, b) { return a.y - b.y || a.urut - b.urut; });
    benda.forEach(function (o) { o.buat(); });
    gambarEfek();
  }

  function langkah() {
    urusBatu();
    if (antre.length) arah = antre.shift();
    var kepala = { x: kereta[0].x + arah[0], y: kereta[0].y + arah[1] };
    var makan = koin && kepala.x === koin.x && kepala.y === koin.y;
    var badan = makan ? kereta : kereta.slice(0, -1);   // ekor ikut maju kalau tidak makan koin
    if (kepala.x < 0 || kepala.y < 0 || kepala.x >= N || kepala.y >= N || diKereta(kepala.x, kepala.y, badan)) {
      return selesai();
    }
    if (diKereta(kepala.x, kepala.y, batu)) {
      batu = batu.filter(function (b) { return b.x !== kepala.x || b.y !== kepala.y; });
      return meledak(kepala.x, kepala.y);
    }
    kereta.unshift(kepala);
    ekor = null; dimakan = null;
    if (makan) {
      dimakan = koin;
      skor++;
      melayang.push({ x: koin.x * S + S / 2, y: ATAS + koin.y * T, teks: "+1", mulai: performance.now() });
      document.getElementById("koin").textContent = skor;
      tampilHariIni(hariIni + skor);   // ikut naik selagi main
      taruhKoin();
      if (!koin) return selesai();
    } else {
      ekor = kereta.pop();
    }
    waktu = performance.now();
    lama = Math.max(90, 200 - skor * 4);   // makin banyak koin, makin cepat
    timer = setTimeout(langkah, lama);
  }

  function mulai() {
    clearTimeout(timer);
    awal();
    sesi = kirim({ aksi: "mulai" }).catch(function () { return { ok: false, pesan: "Gagal terhubung ke simpan_koin.php." }; });
    layar.hidden = true;
    musik.currentTime = 0; putarSuara(musik);
    timer = setTimeout(langkah, 400);
  }

  function selesai() {
    clearTimeout(timer); timer = null; batu = []; musik.pause();
    if (skor > terbaik) {
      terbaik = skor;
      try { localStorage.setItem("arrivo_kereta_koin", terbaik); } catch (e) {}
      document.getElementById("terbaik").textContent = terbaik;
    }
    document.getElementById("judul").textContent = "Permainan selesai";
    document.getElementById("pesan").textContent = "Kamu mengumpulkan " + skor + " koin.";
    simpanKoin(skor);
    document.getElementById("mulai").textContent = "Main Lagi";
    layar.hidden = false;
  }

  function belok(nama) {
    var baru = ARAH[nama];
    var lama = antre.length ? antre[antre.length - 1] : arah;
    if (!timer || antre.length >= 2) return;
    if (baru[0] === -lama[0] && baru[1] === -lama[1]) return;   // tidak boleh putar balik
    if (baru === lama) return;
    antre.push(baru);
  }

  var TOMBOL = { ArrowUp: "atas", ArrowDown: "bawah", ArrowLeft: "kiri", ArrowRight: "kanan",
                 w: "atas", s: "bawah", a: "kiri", d: "kanan" };
  document.addEventListener("keydown", function (e) {
    var n = TOMBOL[e.key.length === 1 ? e.key.toLowerCase() : e.key];
    if (!n || !timer) return;
    e.preventDefault();
    belok(n);
  });
  document.getElementById("arah").addEventListener("click", function (e) {
    var b = e.target.closest("button");
    if (b) belok(b.dataset.a);
  });
  var x0, y0;
  cv.addEventListener("pointerdown", function (e) { x0 = e.clientX; y0 = e.clientY; });
  cv.addEventListener("pointerup", function (e) {
    var dx = e.clientX - x0, dy = e.clientY - y0;
    if (Math.max(Math.abs(dx), Math.abs(dy)) < 20) return;
    belok(Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? "kanan" : "kiri") : (dy > 0 ? "bawah" : "atas"));
  });
  document.getElementById("mulai").addEventListener("click", mulai);

  awal();
  (function putar() { gambar(); requestAnimationFrame(putar); })();
})();
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>