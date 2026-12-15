<?php
require __DIR__ . "/auth.php";
tanpa_cache();
date_default_timezone_set("Asia/Jakarta");

// ============ KONFIGURASI LAYANAN KERETA, STASIUN, KOORDINAT & TARIF ============
$LAYANAN = [
    "antar-kota" => [
        "label" => "Antar Kota",
        "ikon"  => "🚄",
        "min"   => 50000,
        "kecepatan" => 85, // km/jam (simulasi live tracking)
        "kereta" => ["Argo Bromo Anggrek", "Argo Parahyangan", "Taksaka", "Gajayana", "Turangga"],
        "kelas" => ["Ekonomi" => 450, "Bisnis" => 650, "Eksekutif" => 900],
        "stasiun" => [
            "Jakarta Gambir"      => ["km" => 0,    "lat" => -6.1767, "lng" => 106.8306],
            "Bandung"             => ["km" => 150,  "lat" => -6.9126, "lng" => 107.6024],
            "Cirebon"             => ["km" => 220,  "lat" => -6.7056, "lng" => 108.5556],
            "Purwokerto"          => ["km" => 390,  "lat" => -7.4193, "lng" => 109.2223],
            "Semarang Tawang"     => ["km" => 440,  "lat" => -6.9647, "lng" => 110.4282],
            "Yogyakarta"          => ["km" => 510,  "lat" => -7.7892, "lng" => 110.3635],
            "Solo Balapan"        => ["km" => 560,  "lat" => -7.5567, "lng" => 110.8214],
            "Madiun"              => ["km" => 690,  "lat" => -7.6194, "lng" => 111.5244],
            "Surabaya Gubeng"     => ["km" => 790,  "lat" => -7.2655, "lng" => 112.7520],
            "Surabaya Pasar Turi" => ["km" => 800,  "lat" => -7.2484, "lng" => 112.7311],
            "Malang"              => ["km" => 880,  "lat" => -7.9776, "lng" => 112.6370],
            "Banyuwangi Baru"     => ["km" => 1000, "lat" => -8.1419, "lng" => 114.3986],
        ],
    ],
    "lokal" => [
        "label" => "Lokal",
        "ikon"  => "🚆",
        "min"   => 12000,
        "kecepatan" => 55,
        "kereta" => ["KA Penataran", "KA Dhoho", "KA Tumapel", "KA Pandanwangi", "KA Jenggala"],
        "kelas" => ["Ekonomi Lokal" => 200, "Ekonomi AC" => 280],
        "stasiun" => [
            "Surabaya Gubeng" => ["km" => 0,   "lat" => -7.2655, "lng" => 112.7520],
            "Sidoarjo"        => ["km" => 25,  "lat" => -7.4478, "lng" => 112.7183],
            "Mojokerto"       => ["km" => 55,  "lat" => -7.4722, "lng" => 112.4336],
            "Jombang"         => ["km" => 78,  "lat" => -7.5558, "lng" => 112.2336],
            "Kertosono"       => ["km" => 96,  "lat" => -7.5919, "lng" => 112.1003],
            "Kediri"          => ["km" => 124, "lat" => -7.8174, "lng" => 112.0155],
            "Tulungagung"     => ["km" => 155, "lat" => -8.0631, "lng" => 111.9022],
            "Blitar"          => ["km" => 185, "lat" => -8.1006, "lng" => 112.1636],
            "Malang"          => ["km" => 250, "lat" => -7.9776, "lng" => 112.6370],
            "Pasuruan"        => ["km" => 305, "lat" => -7.6414, "lng" => 112.9064],
            "Probolinggo"     => ["km" => 345, "lat" => -7.7447, "lng" => 113.2156],
            "Jember"          => ["km" => 440, "lat" => -8.1653, "lng" => 113.7025],
        ],
    ],
    "komuter" => [
        "label" => "Komuter",
        "ikon"  => "🚈",
        "min"   => 5000,
        "kecepatan" => 48,
        "kereta" => ["KRL Commuter Bogor", "KRL Commuter Cikarang", "KRL Commuter Serpong", "KRL Commuter Tangerang"],
        "kelas" => ["Komuter Reguler" => 180],
        "stasiun" => [
            "Jakarta Kota" => ["km" => 0,  "lat" => -6.1376, "lng" => 106.8147],
            "Manggarai"    => ["km" => 10, "lat" => -6.2099, "lng" => 106.8502],
            "Tanah Abang"  => ["km" => 13, "lat" => -6.1858, "lng" => 106.8108],
            "Sudirman"     => ["km" => 14, "lat" => -6.2024, "lng" => 106.8235],
            "Tangerang"    => ["km" => 27, "lat" => -6.1767, "lng" => 106.6328],
            "Bekasi"       => ["km" => 28, "lat" => -6.2361, "lng" => 106.9994],
            "Depok"        => ["km" => 32, "lat" => -6.4049, "lng" => 106.8172],
            "Serpong"      => ["km" => 34, "lat" => -6.3204, "lng" => 106.6656],
            "Cikarang"     => ["km" => 44, "lat" => -6.2553, "lng" => 107.1453],
            "Bogor"        => ["km" => 55, "lat" => -6.5950, "lng" => 106.7905],
        ],
    ],
    "lrt" => [
        "label" => "LRT",
        "ikon"  => "🚝",
        "min"   => 10000,
        "kecepatan" => 60,
        "kereta" => ["LRT Jabodebek Lin Cibubur", "LRT Jabodebek Lin Bekasi", "LRT Jakarta"],
        "kelas" => ["LRT Reguler" => 500],
        "stasiun" => [
            "Dukuh Atas"       => ["km" => 0,  "lat" => -6.2008, "lng" => 106.8228],
            "Setiabudi"        => ["km" => 2,  "lat" => -6.2091, "lng" => 106.8295],
            "Rasuna Said"      => ["km" => 4,  "lat" => -6.2215, "lng" => 106.8323],
            "Kuningan"         => ["km" => 5,  "lat" => -6.2286, "lng" => 106.8331],
            "Pancoran"         => ["km" => 8,  "lat" => -6.2432, "lng" => 106.8425],
            "Cikoko"           => ["km" => 10, "lat" => -6.2434, "lng" => 106.8562],
            "Cawang"           => ["km" => 12, "lat" => -6.2461, "lng" => 106.8732],
            "TMII"             => ["km" => 17, "lat" => -6.2928, "lng" => 106.8891],
            "Kampung Rambutan" => ["km" => 20, "lat" => -6.3095, "lng" => 106.8825],
            "Bekasi Barat"     => ["km" => 24, "lat" => -6.2533, "lng" => 106.9905],
            "Harjamukti"       => ["km" => 25, "lat" => -6.3736, "lng" => 106.8961],
            "Jatimulya"        => ["km" => 28, "lat" => -6.2618, "lng" => 107.0185],
        ],
    ],
];

$jenis = $_POST["jenis"] ?? ($_GET["jenis"] ?? "antar-kota");
if (!isset($LAYANAN[$jenis])) $jenis = "antar-kota";
$cfg = $LAYANAN[$jenis];
$STASIUN = $cfg["stasiun"];
$KELAS   = $cfg["kelas"];
$KERETA  = $cfg["kereta"];

function hitung_tarif($cfg, $asal, $tujuan, $kelas, $jml) {
    $km  = abs($cfg["stasiun"][$tujuan]["km"] - $cfg["stasiun"][$asal]["km"]);
    $per = max($cfg["min"], (int)(round($km * $cfg["kelas"][$kelas] / 1000) * 1000));
    return $per * $jml;
}
// ==============================================================================

require __DIR__ . "/koneksi.php";

// Endpoint AJAX ringan: cek kursi yang sudah terisi untuk rute & tanggal tertentu
if (isset($_GET["cek_kursi"])) {
    header("Content-Type: application/json; charset=UTF-8");
    $a = trim($_GET["asal"] ?? "");
    $t = trim($_GET["tujuan"] ?? "");
    $tgl = trim($_GET["tanggal"] ?? date("Y-m-d"));
    $terisi = [];
    try {
        $q = $pdo->prepare("SELECT penumpang FROM pemesanan WHERE asal = ? AND tujuan = ? AND tanggal_berangkat = ? AND status IN ('menunggu','berhasil')");
        $q->execute([$a, $t, $tgl]);
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $json) {
            $arr = json_decode($json ?? "[]", true) ?: [];
            foreach ($arr as $p) {
                if (!empty($p["kursi"])) $terisi[] = $p["kursi"];
            }
        }
    } catch (PDOException $e) { }
    echo json_encode(["terisi" => array_values(array_unique($terisi))]);
    exit;
}

$login = sudah_login();
$u = ["nama" => "", "email" => "", "no_hp" => "", "created_at" => ""];
if ($login) {
    $q = $pdo->prepare("SELECT nama, email, no_hp, created_at FROM users WHERE id = ?");
    $q->execute([$_SESSION["user_id"]]);
    $u = $q->fetch(PDO::FETCH_ASSOC);
    if (!$u) { header("Location: logout.php"); exit; }
}

$nama = $u["nama"];
$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"], $_SESSION["panel"]);

$old = [];
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "pesan") {
    if (!$login) { $_SESSION["draft"] = $_POST; header("Location: login.php?perlu=1"); exit; }

    $old    = $_POST;
    $asal   = $_POST["asal"] ?? "";
    $tujuan = $_POST["tujuan"] ?? "";
    $tgl    = $_POST["tanggal"] ?? "";
    $kelas  = $_POST["kelas"] ?? "";
    $kereta = $_POST["kereta"] ?? ($KERETA[0] ?? "");
    $jml    = (int)($_POST["jumlah"] ?? 0);
    $pNama  = trim($_POST["nama_pemesan"] ?? "");
    $pHp    = trim($_POST["no_hp"] ?? "");
    $pEmail = trim($_POST["email"] ?? "");
    $nm     = (array)($_POST["p_nama"] ?? []);
    $nk     = (array)($_POST["p_nik"] ?? []);
    $kr     = (array)($_POST["p_kursi"] ?? []);
    $err    = "";
    $daftar = [];
    $kode   = "";

    $d = DateTime::createFromFormat("Y-m-d", $tgl);
    if (!isset($STASIUN[$asal]) || !isset($STASIUN[$tujuan]))      $err = "Pilih stasiun asal dan stasiun tujuan sesuai layanan " . $cfg["label"] . ".";
    elseif ($asal === $tujuan)                                     $err = "Stasiun asal dan tujuan tidak boleh sama.";
    elseif (!$d || $d->format("Y-m-d") !== $tgl || $tgl < date("Y-m-d") || $tgl > date("Y-m-d", strtotime("+90 days")))
                                                                   $err = "Tanggal berangkat tidak valid (paling lambat 90 hari ke depan).";
    elseif (!isset($KELAS[$kelas]))                                $err = "Pilih kelas kereta.";
    elseif ($jml < 1 || $jml > 4)                                  $err = "Jumlah penumpang 1 sampai 4 orang.";
    elseif ($pNama === "")                                         $err = "Nama pemesan wajib diisi.";
    elseif (!preg_match('/^08\d{8,12}$/', $pHp))                   $err = "No. HP harus diawali 08 (10-14 digit).";
    elseif (!filter_var($pEmail, FILTER_VALIDATE_EMAIL))           $err = "Format email belum benar.";
    else {
        $pakaiKursi = [];
        for ($i = 0; $i < $jml; $i++) {
            $n = trim($nm[$i] ?? "");
            $k = trim($nk[$i] ?? "");
            $s = strtoupper(trim($kr[$i] ?? ""));
            if ($n === "")                                         { $err = "Nama penumpang " . ($i + 1) . " wajib diisi."; break; }
            if (!preg_match('/^\d{16}$/', $k))                     { $err = "NIK penumpang " . ($i + 1) . " harus 16 digit angka."; break; }
            if (!preg_match('/^G[1-3]-[1-8][A-D]$/', $s))          { $err = "Pilih kursi untuk penumpang " . ($i + 1) . "."; break; }
            if (isset($pakaiKursi[$s]))                            { $err = "Kursi $s tidak boleh dipilih ganda."; break; }
            $pakaiKursi[$s] = true;
            $daftar[] = ["nama" => $n, "nik" => $k, "kursi" => $s];
        }
    }

    if ($err === "") {
        $total = hitung_tarif($cfg, $asal, $tujuan, $kelas, $jml);
        $kode  = "ARV" . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
        try {
            $pdo->prepare("INSERT INTO pemesanan (user_id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total, status, nama_pemesan, no_hp, email, penumpang)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?, ?, ?, ?)")
                ->execute([$_SESSION["user_id"], $kode, $asal, $tujuan, $kelas, $jml, $tgl, $total, $pNama, $pHp, $pEmail,
                           json_encode($daftar, JSON_UNESCAPED_UNICODE)]);
        } catch (PDOException $e) {
            $err = "Pemesanan gagal disimpan. Pastikan tabel pemesanan sudah diperbarui.";
        }
    }

    if ($err === "") {
        header("Location: bayar.php?kode=" . urlencode($kode) . "&auto=1"); exit;
    }
    $flash = ["error", $err];
} elseif ($login && isset($_SESSION["draft"])) {
    $old = $_SESSION["draft"];
    if (!empty($old["jenis"]) && isset($LAYANAN[$old["jenis"]])) {
        $jenis = $old["jenis"];
        $cfg = $LAYANAN[$jenis];
        $STASIUN = $cfg["stasiun"];
        $KELAS   = $cfg["kelas"];
        $KERETA  = $cfg["kereta"];
    }
    $flash = ["sukses", "Kamu sudah masuk. Periksa pesananmu, lalu tekan Lanjut ke Pembayaran."];
    unset($_SESSION["draft"]);
}
?>
<?php
$judulHalaman = "Pesan Tiket " . $cfg["label"] . " - Arrivo";
$menuAktif = "kereta";
$temaBeranda = true;
$sapaKecil = $cfg["label"];
$sapaBesar = "Pesan tiket " . $cfg["label"];
$headTambahan = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">';
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
    <div class="wadah">
      <div class="jenis-tabs" role="tablist" aria-label="Jenis layanan kereta">
        <?php foreach ($LAYANAN as $k => $v): ?>
          <a class="jenis-tab <?= $k === $jenis ? "aktif" : "" ?>" href="kereta.php?jenis=<?= urlencode($k) ?>">
            <span><?= $v["ikon"] ?></span> <?= $h($v["label"]) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <form method="POST" id="fPesan" autocomplete="off">
        <input type="hidden" name="aksi" value="pesan">
        <input type="hidden" name="jenis" value="<?= $h($jenis) ?>">

        <div class="kotak isi-penuh">
          <h3>Perjalanan <?= $h($cfg["label"]) ?></h3>
          <div class="dua">
            <div><label>Stasiun asal</label>
              <select name="asal" id="asal" required><option value="">Pilih stasiun <?= $h($cfg["label"]) ?></option><?php foreach ($STASIUN as $st => $info): ?><option value="<?= $h($st) ?>" <?= ($old["asal"] ?? "") === $st ? "selected" : "" ?>><?= $h($st) ?></option><?php endforeach; ?></select></div>
            <div><label>Stasiun tujuan</label>
              <select name="tujuan" id="tujuan" required><option value="">Pilih stasiun <?= $h($cfg["label"]) ?></option><?php foreach ($STASIUN as $st => $info): ?><option value="<?= $h($st) ?>" <?= ($old["tujuan"] ?? "") === $st ? "selected" : "" ?>><?= $h($st) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="dua">
            <div><label>Kereta <?= $h($cfg["label"]) ?></label>
              <select name="kereta" id="kereta" required>
                <?php foreach ($KERETA as $kr): ?><option value="<?= $h($kr) ?>" <?= ($old["kereta"] ?? $KERETA[0]) === $kr ? "selected" : "" ?>><?= $h($kr) ?></option><?php endforeach; ?>
              </select></div>
            <div><label>Kelas</label>
              <select name="kelas" id="kelas" required>
                <?php $defKelas = array_key_first($KELAS); foreach ($KELAS as $k => $tarif): ?><option value="<?= $h($k) ?>" <?= ($old["kelas"] ?? $defKelas) === $k ? "selected" : "" ?>><?= $h($k) ?></option><?php endforeach; ?>
              </select></div>
          </div>
          <div class="dua">
            <div><label>Tanggal berangkat</label>
              <input type="date" name="tanggal" id="tanggal" min="<?= date("Y-m-d") ?>" max="<?= date("Y-m-d", strtotime("+90 days")) ?>" value="<?= $h($old["tanggal"] ?? date("Y-m-d")) ?>" required></div>
            <div><label>Jumlah penumpang</label>
              <select name="jumlah" id="jml" required>
                <?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= (int)($old["jumlah"] ?? 1) === $i ? "selected" : "" ?>><?= $i ?> orang</option><?php endfor; ?>
              </select></div>
          </div>
        </div>

        <!-- LIVE TRACKING & MAPS (muncul otomatis saat asal & tujuan dipilih) -->
        <div class="kotak isi-penuh live-box" id="live-tracking" style="display:none">
          <div class="live-head">
            <h3 style="padding-bottom:0">Live Tracking &amp; Peta Rute</h3>
            <span class="live-badge"><i class="live-dot"></i> Live Radar Aktif</span>
          </div>
          <div id="mapLive"></div>
          <div class="live-stats">
            <div class="live-stat"><small>Kereta</small><b id="ltKereta">-</b></div>
            <div class="live-stat"><small>Jarak Rute</small><b id="ltJarak">-</b></div>
            <div class="live-stat"><small>Estimasi Tiba</small><b id="ltWaktu">-</b></div>
            <div class="live-stat"><small>Posisi Live</small><b id="ltPosisi">-</b></div>
          </div>
        </div>

        <div class="kotak isi-penuh">
          <h3>Data pemesan</h3>
          <label>Nama lengkap</label>
          <input type="text" name="nama_pemesan" value="<?= $h($old["nama_pemesan"] ?? $nama) ?>" required>
          <div class="dua">
            <div><label>No. HP</label>
              <input type="tel" name="no_hp" placeholder="08xxxxxxxxxx" value="<?= $h($old["no_hp"] ?? $u["no_hp"]) ?>" required></div>
            <div><label>Email</label>
              <input type="email" name="email" value="<?= $h($old["email"] ?? $u["email"]) ?>" required></div>
          </div>
        </div>

        <div class="kotak isi-penuh">
          <h3>Data penumpang &amp; Pilihan Kursi</h3>
          <div id="boxP"></div>

          <div id="kursiPrompt" class="kursi-info" style="margin-top:14px;padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.08);border:1px dashed rgba(255,255,255,.25)">
            Pilih <b>stasiun asal</b> dan <b>stasiun tujuan</b> terlebih dahulu untuk menampilkan Live Tracking dan memilih kursi penumpang.
          </div>

          <div id="kursiWrap" style="display:none;margin-top:18px;padding-top:16px;border-top:2px dashed rgba(255,255,255,.22)">
            <label style="margin-top:0">Pilih Kursi Penumpang</label>
            <p class="kursi-info">Ketuk penumpang di bawah lalu pilih kursi yang tersedia pada denah gerbong.</p>
            <div class="kursi-pnp-tabs" id="kursiPnpTabs"></div>
            <div class="kursi-gerbong" id="kursiGerbong">
              <button type="button" class="gerbong-btn aktif" data-g="1">Gerbong 1</button>
              <button type="button" class="gerbong-btn" data-g="2">Gerbong 2</button>
              <button type="button" class="gerbong-btn" data-g="3">Gerbong 3</button>
            </div>
            <div class="kursi-legenda">
              <span><i style="background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.3)"></i>Tersedia</span>
              <span><i style="background:linear-gradient(120deg,#ff7a1a,#ffb347)"></i>Pilihanmu</span>
              <span><i style="background:rgba(148,163,184,.25)"></i>Terisi</span>
            </div>
            <div class="kursi-grid" id="kursiGrid"></div>
          </div>
        </div>

        <div class="kotak isi-penuh total"><span>Total</span><b id="tot">Rp0</b></div>
        <button class="tombol penuh">Lanjut ke Pembayaran</button>
      </form>
    </div>
  </div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
var CFG = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var STASIUN = CFG.stasiun, KELAS = CFG.kelas, MIN_TARIF = CFG.min, KEC = CFG.kecepatan;
var LAMA = <?= json_encode([
    "nama" => array_values((array)($old["p_nama"] ?? [])),
    "nik" => array_values((array)($old["p_nik"] ?? [])),
    "kursi" => array_values((array)($old["p_kursi"] ?? []))
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var DEF_NAMA = <?= json_encode($nama, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var form = document.getElementById("fPesan");

var kursiDipilih = [];
var aktifPnp = 0;
var gerbongAktif = 1;
var kursiTerisiDB = [];

// Live Tracking Map State
var map = null, routeLine = null, markerAsal = null, markerTujuan = null, markerKereta = null, animTimer = null;

function rp(n) { return "Rp" + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, "."); }

function ruteValid() {
  var a = form.asal.value, t = form.tujuan.value;
  return !!(a && t && a !== t && STASIUN[a] && STASIUN[t]);
}

function hitung() {
  var a = form.asal.value, t = form.tujuan.value, k = form.kelas.value, j = +form.jumlah.value, tot = 0;
  if (ruteValid() && KELAS[k]) {
    var km = Math.abs(STASIUN[t].km - STASIUN[a].km);
    tot = Math.max(MIN_TARIF, Math.round(km * KELAS[k] / 1000) * 1000) * j;
  }
  document.getElementById("tot").textContent = rp(tot);
}

function buatP() {
  var box = document.getElementById("boxP"), n = +form.jumlah.value;
  var nm = [].map.call(box.querySelectorAll("[name='p_nama[]']"), function (e) { return e.value; });
  var nk = [].map.call(box.querySelectorAll("[name='p_nik[]']"), function (e) { return e.value; });
  var html = "";
  for (var i = 0; i < n; i++) {
    html += '<div class="pnp"><b>Penumpang ' + (i + 1) + '</b>' +
      '<input type="hidden" name="p_kursi[]" value="">' +
      '<label>Nama (sesuai identitas)</label><input type="text" name="p_nama[]" required>' +
      '<div class="dua"><div><label>NIK (16 digit)</label><input type="text" name="p_nik[]" inputmode="numeric" maxlength="16" pattern="\\d{16}" placeholder="16 digit angka" required></div>' +
      '<div><label>Kursi terpilih</label><input type="text" class="kursi-label" readonly placeholder="Pilih di denah kursi"></div></div></div>';
  }
  box.innerHTML = html;
  var a = box.querySelectorAll("[name='p_nama[]']"), b = box.querySelectorAll("[name='p_nik[]']");
  var baruKursi = [];
  for (var i = 0; i < n; i++) {
    a[i].value = nm[i] !== undefined ? nm[i] : (LAMA.nama[i] !== undefined ? LAMA.nama[i] : (i === 0 ? DEF_NAMA : ""));
    b[i].value = nk[i] !== undefined ? nk[i] : (LAMA.nik[i] || "");
    baruKursi[i] = kursiDipilih[i] || LAMA.kursi[i] || "";
  }
  kursiDipilih = baruKursi;
  if (aktifPnp >= n) aktifPnp = 0;
  sinkronKursi();
  hitung();
}

function sinkronKursi() {
  var hid = document.querySelectorAll("[name='p_kursi[]']");
  var lbl = document.querySelectorAll(".kursi-label");
  for (var i = 0; i < hid.length; i++) {
    hid[i].value = kursiDipilih[i] || "";
    if (lbl[i]) lbl[i].value = kursiDipilih[i] ? kursiDipilih[i] : "";
  }
  renderPnpTabs();
  renderKursiGrid();
}

function kursiSimulasiTerisi(a, t, tgl) {
  var s = a + "|" + t + "|" + tgl;
  var hash = 0;
  for (var i = 0; i < s.length; i++) hash = ((hash << 5) - hash + s.charCodeAt(i)) | 0;
  var list = [], cols = ["A", "B", "C", "D"];
  for (var g = 1; g <= 3; g++) {
    for (var r = 1; r <= 8; r++) {
      for (var c = 0; c < 4; c++) {
        var v = Math.abs((hash + g * 31 + r * 17 + c * 7) % 13);
        if (v === 0 || v === 5) list.push("G" + g + "-" + r + cols[c]);
      }
    }
  }
  return list;
}

function semuaTerisi() {
  var set = {};
  kursiSimulasiTerisi(form.asal.value, form.tujuan.value, form.tanggal.value).forEach(function (k) { set[k] = true; });
  kursiTerisiDB.forEach(function (k) { set[k] = true; });
  return set;
}

function autoIsiKursiKosong() {
  if (!ruteValid()) return;
  var terisi = semuaTerisi();
  var cols = ["A", "B", "C", "D"];
  for (var i = 0; i < kursiDipilih.length; i++) {
    if (kursiDipilih[i] && !terisi[kursiDipilih[i]]) continue;
    kursiDipilih[i] = "";
    outer:
    for (var g = 1; g <= 3; g++) {
      for (var r = 1; r <= 8; r++) {
        for (var c = 0; c < 4; c++) {
          var kode = "G" + g + "-" + r + cols[c];
          if (!terisi[kode] && kursiDipilih.indexOf(kode) === -1) {
            kursiDipilih[i] = kode;
            break outer;
          }
        }
      }
    }
  }
  sinkronKursi();
}

function renderPnpTabs() {
  var wrap = document.getElementById("kursiPnpTabs");
  if (!wrap) return;
  var html = "";
  for (var i = 0; i < kursiDipilih.length; i++) {
    html += '<button type="button" class="kursi-pnp-tab' + (i === aktifPnp ? ' aktif' : '') + '" data-p="' + i + '">' +
      'Penumpang ' + (i + 1) + ' <span>' + (kursiDipilih[i] || 'Belum pilih') + '</span></button>';
  }
  wrap.innerHTML = html;
}

function renderKursiGrid() {
  var grid = document.getElementById("kursiGrid");
  if (!grid || !ruteValid()) return;
  var terisi = semuaTerisi();
  var cols = ["A", "B", "C", "D"];
  var html = "";
  for (var r = 1; r <= 8; r++) {
    for (var c = 0; c < 4; c++) {
      if (c === 2) html += '<div class="kursi-aisle">' + r + '</div>';
      var kode = "G" + gerbongAktif + "-" + r + cols[c];
      var dipakaiLain = terisi[kode];
      var dipilih = kursiDipilih.indexOf(kode) !== -1;
      html += '<button type="button" class="kursi-btn' + (dipilih ? ' dipilih' : '') + '" data-k="' + kode + '"' + (dipakaiLain ? ' disabled' : '') + '>' + r + cols[c] + '</button>';
    }
  }
  grid.innerHTML = html;
}

function cekKursiServer() {
  if (!ruteValid()) return;
  fetch("kereta.php?cek_kursi=1&asal=" + encodeURIComponent(form.asal.value) + "&tujuan=" + encodeURIComponent(form.tujuan.value) + "&tanggal=" + encodeURIComponent(form.tanggal.value))
    .then(function (r) { return r.json(); })
    .then(function (d) {
      kursiTerisiDB = Array.isArray(d.terisi) ? d.terisi : [];
      autoIsiKursiKosong();
    })
    .catch(function () { autoIsiKursiKosong(); });
}

function updateLiveTracking() {
  var box = document.getElementById("live-tracking");
  var kWrap = document.getElementById("kursiWrap");
  var kPrompt = document.getElementById("kursiPrompt");
  if (!ruteValid()) {
    box.style.display = "none";
    kWrap.style.display = "none";
    kPrompt.style.display = "block";
    if (animTimer) { clearInterval(animTimer); animTimer = null; }
    return;
  }

  box.style.display = "block";
  kWrap.style.display = "block";
  kPrompt.style.display = "none";

  var a = STASIUN[form.asal.value], t = STASIUN[form.tujuan.value];
  var km = Math.abs(t.km - a.km);
  var jamTotal = km / KEC;
  var jam = Math.floor(jamTotal);
  var mnt = Math.max(5, Math.round((jamTotal - jam) * 60));

  document.getElementById("ltKereta").textContent = form.kereta.value;
  document.getElementById("ltJarak").textContent = km + " km";
  document.getElementById("ltWaktu").textContent = (jam > 0 ? jam + " jam " : "") + mnt + " mnt";

  if (typeof L !== "undefined") {
    if (!map) {
      map = L.map("mapLive", { zoomControl: true });
      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap"
      }).addTo(map);
    }
    setTimeout(function () { map.invalidateSize(); }, 120);

    var p1 = [a.lat, a.lng], p2 = [t.lat, t.lng];
    if (routeLine) map.removeLayer(routeLine);
    if (markerAsal) map.removeLayer(markerAsal);
    if (markerTujuan) map.removeLayer(markerTujuan);
    if (markerKereta) map.removeLayer(markerKereta);

    routeLine = L.polyline([p1, p2], { color: "#ff7a1a", weight: 4, dashArray: "8, 8" }).addTo(map);
    markerAsal = L.circleMarker(p1, { radius: 8, color: "#fff", weight: 2, fillColor: "#22c55e", fillOpacity: 1 }).addTo(map).bindPopup("Asal: " + form.asal.value);
    markerTujuan = L.circleMarker(p2, { radius: 8, color: "#fff", weight: 2, fillColor: "#ff7a1a", fillOpacity: 1 }).addTo(map).bindPopup("Tujuan: " + form.tujuan.value);

    var trainIcon = L.divIcon({
      html: '<div style="font-size:22px;line-height:1;filter:drop-shadow(0 2px 6px rgba(0,0,0,.6))">🚆</div>',
      className: "", iconSize: [26, 26], iconAnchor: [13, 13]
    });
    var prog = 0.28;
    markerKereta = L.marker([a.lat + (t.lat - a.lat) * prog, a.lng + (t.lng - a.lng) * prog], { icon: trainIcon }).addTo(map);
    map.fitBounds(L.latLngBounds([p1, p2]), { padding: [36, 36] });

    if (animTimer) clearInterval(animTimer);
    animTimer = setInterval(function () {
      prog += 0.015;
      if (prog > 0.92) prog = 0.12;
      var lat = a.lat + (t.lat - a.lat) * prog;
      var lng = a.lng + (t.lng - a.lng) * prog;
      markerKereta.setLatLng([lat, lng]);
      var kecLive = Math.round(KEC * (0.9 + Math.sin(prog * 10) * 0.1));
      document.getElementById("ltPosisi").textContent = Math.round(prog * 100) + "% · " + kecLive + " km/j";
    }, 1000);
    document.getElementById("ltPosisi").textContent = "28% · " + KEC + " km/j";
  } else {
    document.getElementById("mapLive").innerHTML = '<div style="padding:24px;text-align:center;color:#cbd5e1">Rute aktif: <b>' + form.asal.value + '</b> &rarr; <b>' + form.tujuan.value + '</b> (' + km + ' km)</div>';
    document.getElementById("ltPosisi").textContent = "Dalam Jalur · " + KEC + " km/j";
  }
}

document.getElementById("kursiPnpTabs").addEventListener("click", function (e) {
  var btn = e.target.closest(".kursi-pnp-tab");
  if (!btn) return;
  aktifPnp = +btn.dataset.p;
  renderPnpTabs();
});

document.getElementById("kursiGerbong").addEventListener("click", function (e) {
  var btn = e.target.closest(".gerbong-btn");
  if (!btn) return;
  gerbongAktif = +btn.dataset.g;
  [].forEach.call(document.querySelectorAll(".gerbong-btn"), function (b) { b.classList.toggle("aktif", +b.dataset.g === gerbongAktif); });
  renderKursiGrid();
});

document.getElementById("kursiGrid").addEventListener("click", function (e) {
  var btn = e.target.closest(".kursi-btn");
  if (!btn || btn.disabled) return;
  var kode = btn.dataset.k;
  var idxLain = kursiDipilih.indexOf(kode);
  if (idxLain !== -1 && idxLain !== aktifPnp) {
    kursiDipilih[idxLain] = kursiDipilih[aktifPnp] || "";
  }
  kursiDipilih[aktifPnp] = kode;
  if (aktifPnp + 1 < kursiDipilih.length) aktifPnp++;
  sinkronKursi();
});

form.addEventListener("change", function (e) {
  if (e.target.name === "jumlah") {
    buatP();
    autoIsiKursiKosong();
  } else if (e.target.name === "asal" || e.target.name === "tujuan" || e.target.name === "tanggal") {
    hitung();
    updateLiveTracking();
    cekKursiServer();
  } else {
    hitung();
    if (e.target.name === "kereta") updateLiveTracking();
  }
});

buatP();
updateLiveTracking();
if (ruteValid()) cekKursiServer();
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>
