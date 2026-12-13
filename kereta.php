<?php
require __DIR__ . "/auth.php";
tanpa_cache();
date_default_timezone_set("Asia/Jakarta");

// ============ DAFTAR STASIUN & TARIF (simulasi) ============
// Angka stasiun = jarak km dari Jakarta Gambir (perkiraan). Harga = jarak x tarif per km kelas.
$STASIUN = [
    "Jakarta Gambir" => 0,    "Bandung" => 150,        "Cirebon" => 220,
    "Purwokerto" => 390,      "Semarang Tawang" => 440, "Yogyakarta" => 510,
    "Solo Balapan" => 560,    "Madiun" => 690,          "Surabaya Gubeng" => 790,
    "Surabaya Pasar Turi" => 800, "Malang" => 880,      "Banyuwangi Baru" => 1000,
];
$KELAS = ["Ekonomi" => 450, "Bisnis" => 650, "Eksekutif" => 900]; // rupiah per km
function hitung_tarif($STASIUN, $KELAS, $asal, $tujuan, $kelas, $jml) {
    $km  = abs($STASIUN[$tujuan] - $STASIUN[$asal]);
    $per = max(50000, (int)(round($km * $KELAS[$kelas] / 1000) * 1000));
    return $per * $jml;
}
// ==========================================================

require __DIR__ . "/koneksi.php";

$login = sudah_login();
$u = ["nama" => "", "email" => "", "no_hp" => "", "created_at" => ""];
if ($login) {
    $q = $pdo->prepare("SELECT nama, email, no_hp, created_at FROM users WHERE id = ?");
    $q->execute([$_SESSION["user_id"]]);
    $u = $q->fetch(PDO::FETCH_ASSOC);
    if (!$u) { header("Location: logout.php"); exit; }
}

$nama  = $u["nama"];
$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
// Pesan sekali tampil setelah pesan / batal tiket
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"], $_SESSION["panel"]);


$old = [];
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "pesan") {
    // Tamu: simpan isian dulu, lalu ke halaman login
    if (!$login) { $_SESSION["draft"] = $_POST; header("Location: login.php?perlu=1"); exit; }

    $old = $_POST;
    $asal   = $_POST["asal"] ?? "";   $tujuan = $_POST["tujuan"] ?? "";
    $tgl    = $_POST["tanggal"] ?? ""; $kelas  = $_POST["kelas"] ?? "";
    $jml    = (int)($_POST["jumlah"] ?? 0);
    $pNama  = trim($_POST["nama_pemesan"] ?? "");
    $pHp    = trim($_POST["no_hp"] ?? "");
    $pEmail = trim($_POST["email"] ?? "");
    $nm = (array)($_POST["p_nama"] ?? []); $nk = (array)($_POST["p_nik"] ?? []);
    $err = ""; $daftar = []; $kode = "";

    $d = DateTime::createFromFormat("Y-m-d", $tgl);
    if (!isset($STASIUN[$asal]) || !isset($STASIUN[$tujuan]))      $err = "Pilih stasiun asal dan stasiun tujuan.";
    elseif ($asal === $tujuan)                                     $err = "Stasiun asal dan tujuan tidak boleh sama.";
    elseif (!$d || $d->format("Y-m-d") !== $tgl || $tgl < date("Y-m-d") || $tgl > date("Y-m-d", strtotime("+90 days")))
                                                                   $err = "Tanggal berangkat tidak valid (paling lambat 90 hari ke depan).";
    elseif (!isset($KELAS[$kelas]))                                $err = "Pilih kelas kereta.";
    elseif ($jml < 1 || $jml > 4)                                  $err = "Jumlah penumpang 1 sampai 4 orang.";
    elseif ($pNama === "")                                         $err = "Nama pemesan wajib diisi.";
    elseif (!preg_match('/^08\d{8,12}$/', $pHp))                   $err = "No. HP harus diawali 08 (10-14 digit).";
    elseif (!filter_var($pEmail, FILTER_VALIDATE_EMAIL))           $err = "Format email belum benar.";
    else {
        for ($i = 0; $i < $jml; $i++) {
            $n = trim($nm[$i] ?? ""); $k = trim($nk[$i] ?? "");
            if ($n === "")                      { $err = "Nama penumpang " . ($i + 1) . " wajib diisi."; break; }
            if (!preg_match('/^\d{16}$/', $k))  { $err = "NIK penumpang " . ($i + 1) . " harus 16 digit angka."; break; }
            $daftar[] = ["nama" => $n, "nik" => $k];
        }
    }

    if ($err === "") {
        $total = hitung_tarif($STASIUN, $KELAS, $asal, $tujuan, $kelas, $jml);
        $kode  = "ARV" . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
        try {
            $pdo->prepare("INSERT INTO pemesanan (user_id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total, status, nama_pemesan, no_hp, email, penumpang)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'berhasil', ?, ?, ?, ?)")
                ->execute([$_SESSION["user_id"], $kode, $asal, $tujuan, $kelas, $jml, $tgl, $total, $pNama, $pHp, $pEmail,
                           json_encode($daftar, JSON_UNESCAPED_UNICODE)]);
        } catch (PDOException $e) {
            $err = "Pemesanan gagal disimpan. Pastikan tabel pemesanan sudah diperbarui (jalankan pemesanan_update.sql).";
        }
    }

    if ($err === "") {
        $_SESSION["flash"] = ["sukses", "Pemesanan berhasil! Kode pemesanan: $kode"];
        header("Location: tiket.php"); exit;
    }
    $flash = ["error", $err];
} elseif ($login && isset($_SESSION["draft"])) {
    $old = $_SESSION["draft"];
    $flash = ["sukses", "Kamu sudah masuk. Periksa pesananmu, lalu tekan Pesan Tiket."];
    unset($_SESSION["draft"]);
}
?>
<?php
$judulHalaman = "Pesan Tiket - Arrivo"; $menuAktif = "kereta";
$sapaKecil = "Antar Kota";
$sapaBesar = "Pesan tiket";
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <form method="POST" id="fPesan" autocomplete="off">
        <input type="hidden" name="aksi" value="pesan">

        <div class="kotak isi-penuh">
          <h3>Perjalanan</h3>
          <div class="dua">
            <div><label>Stasiun asal</label>
              <select name="asal" required><option value="">Pilih stasiun</option><?php foreach ($STASIUN as $st => $km): ?><option value="<?= $h($st) ?>" <?= ($old["asal"] ?? "") === $st ? "selected" : "" ?>><?= $h($st) ?></option><?php endforeach; ?></select></div>
            <div><label>Stasiun tujuan</label>
              <select name="tujuan" required><option value="">Pilih stasiun</option><?php foreach ($STASIUN as $st => $km): ?><option value="<?= $h($st) ?>" <?= ($old["tujuan"] ?? "") === $st ? "selected" : "" ?>><?= $h($st) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="dua">
            <div><label>Tanggal berangkat</label>
              <input type="date" name="tanggal" min="<?= date("Y-m-d") ?>" max="<?= date("Y-m-d", strtotime("+90 days")) ?>" value="<?= $h($old["tanggal"] ?? "") ?>" required></div>
            <div><label>Kelas</label>
              <select name="kelas" required>
                <?php foreach ($KELAS as $k => $tarif): ?><option value="<?= $h($k) ?>" <?= ($old["kelas"] ?? "Ekonomi") === $k ? "selected" : "" ?>><?= $h($k) ?></option><?php endforeach; ?>
              </select></div>
          </div>
          <label>Jumlah penumpang</label>
          <select name="jumlah" id="jml" required>
            <?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= (int)($old["jumlah"] ?? 1) === $i ? "selected" : "" ?>><?= $i ?> orang</option><?php endfor; ?>
          </select>
        </div>

        <div class="kotak isi-penuh">
          <h3>Data pemesan</h3>
          <label>Nama lengkap</label>
          <input type="text" name="nama_pemesan" value="<?= $h($old["nama_pemesan"] ?? $nama) ?>" required>
          <label>No. HP</label>
          <input type="tel" name="no_hp" placeholder="08xxxxxxxxxx" value="<?= $h($old["no_hp"] ?? $u["no_hp"]) ?>" required>
          <label>Email</label>
          <input type="email" name="email" value="<?= $h($old["email"] ?? $u["email"]) ?>" required>
        </div>

        <div class="kotak isi-penuh">
          <h3>Data penumpang</h3>
          <div id="boxP"></div>
        </div>

        <div class="kotak isi-penuh total"><span>Estimasi total</span><b id="tot">Rp0</b></div>
        <button class="tombol penuh">Pesan Tiket</button>
      </form>
    </div>
  </div>

<script>
var STASIUN = <?= json_encode($STASIUN) ?>, KELAS = <?= json_encode($KELAS) ?>;
var LAMA = <?= json_encode(["nama" => array_values((array)($old["p_nama"] ?? [])), "nik" => array_values((array)($old["p_nik"] ?? []))], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var DEF_NAMA = <?= json_encode($nama, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var form = document.getElementById("fPesan");

function rp(n) { return "Rp" + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, "."); }
function hitung() {
  var a = form.asal.value, t = form.tujuan.value, k = form.kelas.value, j = +form.jumlah.value, tot = 0;
  if (a && t && a !== t && KELAS[k]) {
    tot = Math.max(50000, Math.round(Math.abs(STASIUN[t] - STASIUN[a]) * KELAS[k] / 1000) * 1000) * j;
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
      '<label>Nama (sesuai identitas)</label><input type="text" name="p_nama[]" required>' +
      '<label>NIK (16 digit)</label><input type="text" name="p_nik[]" inputmode="numeric" maxlength="16" pattern="\\d{16}" placeholder="16 digit angka" required></div>';
  }
  box.innerHTML = html;
  var a = box.querySelectorAll("[name='p_nama[]']"), b = box.querySelectorAll("[name='p_nik[]']");
  for (var i = 0; i < n; i++) {
    a[i].value = nm[i] !== undefined ? nm[i] : (LAMA.nama[i] !== undefined ? LAMA.nama[i] : (i === 0 ? DEF_NAMA : ""));
    b[i].value = nk[i] !== undefined ? nk[i] : (LAMA.nik[i] || "");
  }
  hitung();
}
form.addEventListener("change", function (e) { if (e.target.name === "jumlah") buatP(); else hitung(); });
buatP();
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>