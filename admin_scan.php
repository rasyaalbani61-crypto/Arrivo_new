<?php
// Admin: scan / verifikasi tiket penumpang (pengganti petugas di pintu kereta)
require __DIR__ . "/auth.php";
wajib_admin();
date_default_timezone_set("Asia/Jakarta");
require __DIR__ . "/koneksi.php";

// false = tiket boleh diverifikasi kapan saja (enak untuk demo).
// true  = hanya boleh diverifikasi pada tanggal berangkat (seperti kondisi nyata).
const SCAN_WAJIB_HARI_H = false;

$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
if (empty($_SESSION["scan_csrf"])) $_SESSION["scan_csrf"] = bin2hex(random_bytes(16));

function jawab($d, $kode = 200) {
    http_response_code($kode);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function info_tiket($r) {
    $p = array_column(json_decode($r["penumpang"] ?? "[]", true) ?: [], "nama");
    $boleh = true; $catatan = "";
    if ($r["status"] !== "berhasil") { $boleh = false; $catatan = "Pesanan ini berstatus '" . $r["status"] . "', bukan tiket yang sah."; }
    elseif ($r["tanggal_berangkat"] !== date("Y-m-d")) {
        if (SCAN_WAJIB_HARI_H) { $boleh = false; $catatan = "Tiket ini untuk tanggal " . date("d M Y", strtotime($r["tanggal_berangkat"])) . ", bukan hari ini."; }
        else $catatan = "Perhatian: tanggal berangkat tiket ini bukan hari ini.";
    }
    return [
        "kode" => $r["kode"], "asal" => $r["asal"], "tujuan" => $r["tujuan"], "kelas" => $r["kelas"] ?? "-",
        "tanggal" => date("d M Y", strtotime($r["tanggal_berangkat"])), "pemesan" => $r["nama_pemesan"],
        "penumpang" => $p, "status" => $r["status_perjalanan"], "boleh" => $boleh, "catatan" => $catatan,
    ];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    tanpa_cache();
    if (!hash_equals($_SESSION["scan_csrf"], $_POST["csrf"] ?? "")) jawab(["ok" => false, "pesan" => "Sesi tidak valid. Muat ulang halaman."], 403);
    $aksi = $_POST["aksi"] ?? "";
    $kode = strtoupper(trim($_POST["kode"] ?? ""));
    if (!preg_match('/^[A-Z0-9]{4,12}$/', $kode)) jawab(["ok" => false, "pesan" => "Format kode tiket tidak dikenali."]);
    try {
        $q = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ?");
        $q->execute([$kode]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) jawab(["ok" => false, "pesan" => "Tiket $kode tidak ditemukan."]);
        $ket = "";
        if ($aksi === "verifikasi") {
            $i = info_tiket($row);
            if (!$i["boleh"]) jawab(["ok" => false, "pesan" => $i["catatan"], "tiket" => $i]);
            $u = $pdo->prepare("UPDATE pemesanan SET status_perjalanan = 'dalam_perjalanan', diverifikasi_pada = NOW() WHERE kode = ? AND status = 'berhasil' AND status_perjalanan = 'belum_naik'");
            $u->execute([$kode]);
            $ket = $u->rowCount() === 1 ? "Tiket $kode terverifikasi. Penumpang sedang dalam perjalanan." : "Tiket ini sudah pernah diverifikasi.";
        } elseif ($aksi === "selesai") {
            $u = $pdo->prepare("UPDATE pemesanan SET status_perjalanan = 'selesai', selesai_pada = NOW() WHERE kode = ? AND status = 'berhasil' AND status_perjalanan = 'dalam_perjalanan'");
            $u->execute([$kode]);
            $ket = $u->rowCount() === 1 ? "Perjalanan $kode ditandai selesai." : "Tiket ini belum dalam perjalanan.";
        } elseif ($aksi !== "cari") {
            jawab(["ok" => false, "pesan" => "Aksi tidak dikenal."]);
        }
        $q->execute([$kode]);
        jawab(["ok" => true, "pesan" => $ket, "tiket" => info_tiket($q->fetch(PDO::FETCH_ASSOC))]);
    } catch (PDOException $e) {
        jawab(["ok" => false, "pesan" => "Database belum siap. Jalankan migrasi_perjalanan.sql dulu."]);
    }
}

$terakhir = []; $migrasiBelum = false;
try {
    $terakhir = $pdo->query("SELECT kode, asal, tujuan, status_perjalanan FROM pemesanan WHERE diverifikasi_pada IS NOT NULL ORDER BY diverifikasi_pada DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $migrasiBelum = true; }
$LABEL = ["belum_naik" => "Belum naik", "dalam_perjalanan" => "Dalam perjalanan", "selesai" => "Selesai"];

$login = true;
$judulHalaman = "Scan Tiket - Arrivo"; $menuAktif = "beranda";
$sapaKecil = "Panel Admin";
$sapaBesar = "Scan tiket penumpang";
include __DIR__ . "/layout_atas.php";
?>
<style>
.sc-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start}
@media(max-width:820px){.sc-grid{grid-template-columns:1fr}}
#reader{width:100%;border-radius:18px;overflow:hidden;background:#0f1b3d;min-height:0}
.sc-aksi{display:flex;gap:10px;margin-top:14px}
.sc-aksi input{flex:1}
.sc-btn{border:0;border-radius:16px;padding:13px 20px;font:inherit;font-weight:800;cursor:pointer;background:var(--biru);color:#fff}
.sc-btn.oranye{background:var(--oranye-tua)}
.sc-btn.abu{background:#e6ebf7;color:var(--tinta)}
.sc-btn.penuh{width:100%;margin-top:10px}
.sc-pil{display:inline-block;border-radius:99px;padding:5px 12px;font-size:13px;font-weight:800}
.sc-belum_naik{background:#e8eefc;color:#2450e0}
.sc-dalam_perjalanan{background:#fff3e6;color:#e8590c}
.sc-selesai{background:#ebfbee;color:#1f7a34}
.sc-rute{display:flex;justify-content:space-between;gap:10px;font-size:20px;font-weight:800;margin:14px 0}
.sc-meta{color:var(--abu);font-size:14px;line-height:1.6}
.sc-pnp{margin:12px 0 0 18px;font-weight:700}
.sc-warn{margin-top:12px;padding:10px 14px;border-radius:14px;background:#fff7e0;color:#8a5a00;font-weight:700;font-size:14px}
.sc-riw{list-style:none;margin-top:8px}
.sc-riw li{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-top:1px solid #e6ebf7;font-size:14px}
.sc-kosong{color:var(--abu);text-align:center;padding:30px 10px}
</style>

  <div class="isi">
    <div class="wadah lebar">
      <?php if ($migrasiBelum): ?><div class="alert error">Kolom status perjalanan belum ada. Jalankan <b>migrasi_perjalanan.sql</b> di phpMyAdmin dulu.</div><?php endif; ?>
      <div id="notif" role="status" aria-live="polite"></div>

      <div class="sc-grid">
        <section class="kotak isi-penuh">
          <h3>Scan QR e-ticket</h3>
          <div id="reader"></div>
          <button type="button" class="sc-btn penuh" id="btnKamera">Nyalakan kamera</button>
          <form class="sc-aksi" id="formKode" autocomplete="off">
            <input type="text" id="inpKode" maxlength="12" placeholder="Atau ketik kode, mis. ARV73693" aria-label="Kode tiket">
            <button class="sc-btn abu" type="submit">Cari</button>
          </form>
        </section>

        <section class="kotak isi-penuh" id="hasil" aria-live="polite">
          <div class="sc-kosong">Belum ada tiket yang discan.<br>Arahkan kamera ke QR e-ticket penumpang.</div>
        </section>
      </div>

      <section class="kotak isi-penuh">
        <h3>Terakhir diverifikasi</h3>
        <ul class="sc-riw" id="riwayat">
          <?php foreach ($terakhir as $t): ?>
            <li data-kode="<?= $h($t["kode"]) ?>"><span><b><?= $h($t["kode"]) ?></b> &middot; <?= $h($t["asal"]) ?> &rarr; <?= $h($t["tujuan"]) ?></span><span class="sc-pil sc-<?= $h($t["status_perjalanan"]) ?>"><?= $h($LABEL[$t["status_perjalanan"]] ?? "") ?></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <a class="sc-btn abu" style="display:block;text-align:center" href="admin.php">&larr; Kembali ke panel admin</a>
    </div>
  </div>

<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
  var CSRF = <?= json_encode($_SESSION["scan_csrf"]) ?>;
  var LABEL = <?= json_encode($LABEL) ?>;
  var hasil = document.getElementById("hasil"), notif = document.getElementById("notif");
  var btnK = document.getElementById("btnKamera"), scanner = null, jalan = false, terakhir = "", waktu = 0;

  function el(tag, cls, teks) { var e = document.createElement(tag); if (cls) e.className = cls; if (teks != null) e.textContent = teks; return e; }
  function pesan(teks, tipe) { notif.innerHTML = ""; if (!teks) return; var a = el("div", "alert" + (tipe === "error" ? " error" : ""), teks); notif.appendChild(a); }

  function kirim(aksi, kode) {
    var f = new FormData(); f.append("aksi", aksi); f.append("kode", kode); f.append("csrf", CSRF);
    return fetch("admin_scan.php", { method: "POST", body: f, credentials: "same-origin" })
      .then(function (r) { return r.json(); })
      .catch(function () { return { ok: false, pesan: "Gagal menghubungi server." }; });
  }

  function riwayat(t) {
    var ul = document.getElementById("riwayat");
    [].forEach.call(ul.querySelectorAll("li"), function (li) { if (li.dataset.kode === t.kode) li.remove(); });
    var li = el("li"); li.dataset.kode = t.kode;
    var kiri = el("span"); kiri.appendChild(el("b", null, t.kode)); kiri.appendChild(document.createTextNode(" · " + t.asal + " → " + t.tujuan));
    li.appendChild(kiri); li.appendChild(el("span", "sc-pil sc-" + t.status, LABEL[t.status] || ""));
    ul.insertBefore(li, ul.firstChild);
  }

  function tampil(t) {
    hasil.innerHTML = "";
    var atas = el("div"); atas.style.cssText = "display:flex;justify-content:space-between;align-items:center;gap:10px";
    atas.appendChild(el("h3", null, t.kode)); atas.appendChild(el("span", "sc-pil sc-" + t.status, LABEL[t.status] || ""));
    hasil.appendChild(atas);
    var rute = el("div", "sc-rute"); rute.appendChild(el("span", null, t.asal)); rute.appendChild(el("span", null, "→")); rute.appendChild(el("span", null, t.tujuan));
    hasil.appendChild(rute);
    hasil.appendChild(el("div", "sc-meta", t.tanggal + " · " + t.kelas + " · Pemesan: " + (t.pemesan || "-")));
    var ol = el("ol", "sc-pnp"); t.penumpang.forEach(function (n) { ol.appendChild(el("li", null, n)); }); hasil.appendChild(ol);
    if (t.catatan) hasil.appendChild(el("div", "sc-warn", t.catatan));

    if (t.boleh && t.status === "belum_naik") {
      var b = el("button", "sc-btn oranye penuh", "Terima & verifikasi penumpang"); b.type = "button";
      b.onclick = function () { aksi("verifikasi", t.kode); }; hasil.appendChild(b);
    } else if (t.status === "dalam_perjalanan") {
      var s = el("button", "sc-btn penuh", "Tandai sudah tiba"); s.type = "button";
      s.onclick = function () { aksi("selesai", t.kode); }; hasil.appendChild(s);
    } else if (t.status === "selesai") {
      hasil.appendChild(el("div", "sc-meta", "Perjalanan ini sudah selesai."));
    }
  }

  function aksi(jenis, kode) {
    kirim(jenis, kode).then(function (d) {
      pesan(d.pesan, d.ok ? "ok" : "error");
      if (d.tiket) { tampil(d.tiket); if (d.ok && jenis !== "cari") riwayat(d.tiket); }
    });
  }

  document.getElementById("formKode").addEventListener("submit", function (e) {
    e.preventDefault(); var v = document.getElementById("inpKode").value.trim(); if (v) aksi("cari", v);
  });

  btnK.addEventListener("click", function () {
    if (jalan) { scanner.stop().then(function () { scanner.clear(); jalan = false; btnK.textContent = "Nyalakan kamera"; }); return; }
    if (!window.Html5Qrcode) { pesan("Library kamera tidak termuat (cek internet). Pakai input kode.", "error"); return; }
    scanner = new Html5Qrcode("reader");
    scanner.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 240, height: 240 } }, function (teks) {
      var k = teks.trim().toUpperCase();
      if (k === terakhir && Date.now() - waktu < 3000) return;
      terakhir = k; waktu = Date.now(); aksi("cari", k);
    }, function () {}).then(function () { jalan = true; btnK.textContent = "Matikan kamera"; })
      .catch(function (err) { pesan("Kamera tidak bisa dibuka: " + err, "error"); });
  });
})();
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>