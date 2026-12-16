@extends('layouts.app', [
    'judulHalaman' => 'Scan Tiket - Arrivo',
    'menuAktif'    => 'beranda',
    'cssHalaman'   => '',
    'temaBeranda'  => true,
    'heroSendiri'  => false,
    'login'        => true,
    'nama'         => session("admin_nama", "Admin"),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
$LABEL = ['belum_naik'=>'Belum naik','dalam_perjalanan'=>'Dalam perjalanan','selesai'=>'Selesai']; $migrasiBelum = false; $terakhir = [];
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
      <a class="sc-btn abu" style="display:block;text-align:center" href="/admin">&larr; Kembali ke panel admin</a>
    </div>
  </div>

<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var LABEL = <?= json_encode($LABEL) ?>;
  var hasil = document.getElementById("hasil"), notif = document.getElementById("notif");
  var btnK = document.getElementById("btnKamera"), scanner = null, jalan = false, terakhir = "", waktu = 0;

  function el(tag, cls, teks) { var e = document.createElement(tag); if (cls) e.className = cls; if (teks != null) e.textContent = teks; return e; }
  function pesan(teks, tipe) { notif.innerHTML = ""; if (!teks) return; var a = el("div", "alert" + (tipe === "error" ? " error" : ""), teks); notif.appendChild(a); }

  function kirim(aksi, kode) {
    var f = new FormData(); f.append("aksi", aksi); f.append("kode", kode); f.append("csrf", CSRF);
    return fetch("/admin/scan", { headers: { "X-CSRF-TOKEN": "{{ csrf_token() }}" }, method: "POST", body: f, credentials: "same-origin" })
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


@endsection
