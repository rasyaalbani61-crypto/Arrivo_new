<?php
// Pembayaran top up (Midtrans Snap). Alurnya sama dengan bayar.php untuk tiket.
require __DIR__ . "/auth.php";
wajib_login();
date_default_timezone_set("Asia/Jakarta");
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";

$login = true;
$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
$uid  = (int)$_SESSION["user_id"];
$kode = trim($_GET["kode"] ?? ($_POST["kode"] ?? ""));

// Ambil top up milik pengguna ini saja
$q = $pdo->prepare("SELECT * FROM topup WHERE kode = ? AND user_id = ?");
$q->execute([$kode, $uid]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    $_SESSION["flash"] = ["error", "Top up tidak ditemukan."];
    header("Location: topup.php"); exit;
}
$poinDapat = poin_hitung("topup", (int)$row["total"]);

// Batalkan top up yang belum dibayar
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "batal" && $row["status"] === "menunggu") {
    $d = midtrans_cari($row);
    if ($d && midtrans_terapkan($pdo, $row, $d, "topup") === "berhasil") {
        $_SESSION["flash"] = ["sukses", "Top up $kode sudah dibayar. Saldomu sudah bertambah."];
        header("Location: topup.php"); exit;
    }
    midtrans_batalkan(midtrans_order_id($row));
    $pdo->prepare("UPDATE topup SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'")->execute([$row["id"]]);
    $_SESSION["flash"] = ["sukses", "Top up $kode dibatalkan."];
    header("Location: topup.php"); exit;
}

// Kalau sudah pernah memilih metode bayar, cek dulu apakah sebenarnya sudah dibayar
if ($row["status"] === "menunggu" && (!empty($row["snap_token"]) || $row["percobaan"] > 0)) {
    $d = midtrans_cari($row);
    if ($d) $row["status"] = midtrans_terapkan($pdo, $row, $d, "topup");
}
if ($row["status"] === "berhasil") {
    header("Location: topup_sukses.php?kode=" . urlencode($row["kode"])); exit;
}

// Ganti metode pembayaran: matikan transaksi lama, lalu buat yang baru
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "ganti" && $row["status"] === "menunggu") {
    if ((int)$row["percobaan"] >= 5) {
        $_SESSION["flash"] = ["error", "Sudah terlalu sering ganti metode. Selesaikan pembayaran atau batalkan top up."];
        header("Location: topup_bayar.php?kode=" . urlencode($row["kode"])); exit;
    }
    $lama = midtrans_order_id($row);
    $pdo->prepare("UPDATE topup SET percobaan = percobaan + 1, snap_token = NULL WHERE id = ? AND percobaan = ?")
        ->execute([$row["id"], $row["percobaan"]]);
    midtrans_batalkan($lama);
    header("Location: topup_bayar.php?kode=" . urlencode($row["kode"]) . "&auto=1"); exit;
}

// Siapkan token pembayaran
$token = ""; $errBayar = "";
if ($row["status"] === "menunggu") {
    $token = (string)($row["snap_token"] ?? "");
    if ($token === "") {
        $uq = $pdo->prepare("SELECT nama, email, no_hp FROM users WHERE id = ?");
        $uq->execute([$uid]);
        $usr = $uq->fetch(PDO::FETCH_ASSOC) ?: ["nama" => "", "email" => "", "no_hp" => ""];
        $untukMidtrans = $row + ["item_nama" => "Top Up ArrivoPay", "selesai" => "topup_selesai.php", "nama_pemesan" => $usr["nama"], "email" => $usr["email"], "no_hp" => $usr["no_hp"]];
        list($t, $e) = midtrans_buat_token($untukMidtrans);
        if ($t) {
            $token = $t;
            $pdo->prepare("UPDATE topup SET snap_token = ? WHERE id = ?")->execute([$token, $row["id"]]);
        } else {
            $errBayar = $e;
        }
    }
}

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"], $_SESSION["panel"]);
$judulHalaman = "Bayar Top Up - Arrivo"; $menuAktif = "beranda";
$sapaKecil = "Satu langkah lagi";
$sapaBesar = "Pembayaran Top Up";
$temaBeranda = true;
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <?php if ($errBayar): ?><div class="alert error"><?= $h($errBayar) ?></div><?php endif; ?>

      <?php if ($row["status"] !== "menunggu"): ?>
        <div class="kotak kosong"><i>⌛</i>Top up ini sudah <?= $h($row["status"]) ?>.<br><a class="tombol" href="topup.php">Top Up Lagi</a></div>
      <?php else: ?>

      <div class="etiket">
        <div class="kepala" style="background:linear-gradient(120deg,#b45309,#f59e0b)"><span>Menunggu pembayaran</span><b><?= $h($row["kode"]) ?></b></div>
        <div class="rute"><div><small>Top up</small>Saldo ArrivoPay</div><div>💳</div></div>
        <div class="rinci">
          <div><small>Nominal</small><?= $h(fmt_rp((int)$row["total"])) ?></div>
          <div style="text-align:right"><small>Poin yang didapat</small>🪙 +<?= $poinDapat ?></div>
        </div>
      </div>

      <div class="kotak isi-penuh total"><span>Total bayar</span><b><?= $h(fmt_rp((int)$row["total"])) ?></b></div>

      <?php if ($token): ?>
        <div id="snapKotak" style="width:100%;min-height:600px;background:#fff;border-radius:20px;overflow:hidden;margin-top:16px"></div>
        <a class="tombol penuh" style="display:block;text-align:center;margin-top:12px" href="topup_selesai.php?kode=<?= urlencode($row["kode"]) ?>">Sudah Bayar? Cek Saldo</a>
        <form method="POST" style="margin-top:12px" onsubmit="return confirm('Ganti metode? QR / nomor VA yang lama jangan dibayar lagi.')">
          <input type="hidden" name="aksi" value="ganti">
          <input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
          <button class="tombol penuh">Ganti Metode Pembayaran</button>
        </form>
      <?php endif; ?>

      <?php if (!$MIDTRANS_PRODUCTION): ?>
        <div class="kotak isi-penuh" style="margin-top:20px;font-size:14px;line-height:1.6">
          <b>Mode uji coba (sandbox)</b> &mdash; tidak ada uang sungguhan.<br>
          Kartu uji: <b>4811 1111 1111 1114</b> &middot; CVV <b>123</b> &middot; Exp bulan/tahun bebas (masa depan) &middot; OTP <b>112233</b>
        </div>
      <?php endif; ?>

      <?php if (!$MIDTRANS_PRODUCTION && !empty($row["snap_token"])): ?>
        <div class="kotak isi-penuh" style="margin-top:16px;font-size:12px;line-height:1.6;word-break:break-all;color:var(--abu)">
          <b>Debug sandbox (hapus nanti):</b> <?= $h(midtrans_debug($row)) ?>
        </div>
      <?php endif; ?>

      <form method="POST" style="margin-top:16px" onsubmit="return confirm('Batalkan top up ini?')">
        <input type="hidden" name="aksi" value="batal">
        <input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
        <button class="batal">Batalkan Top Up</button>
      </form>

      <?php endif; ?>
    </div>
  </div>

<?php if ($token): ?>
<script src="<?= $h(midtrans_snap_js()) ?>" data-client-key="<?= $h($MIDTRANS_CLIENT_KEY) ?>"></script>
<script>
var TOKEN = <?= json_encode($token) ?>, KODE = <?= json_encode($kode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
function selesai(hasil) {
  var url = "topup_selesai.php?kode=" + encodeURIComponent(KODE);
  if (hasil && hasil.transaction_id) url += "&trx=" + encodeURIComponent(hasil.transaction_id);
  location.href = url;
}
// Cek status ke server tiap 3 detik: begitu pembayaran masuk, halaman pindah sendiri (saldo + poin sudah bertambah)
var cek = setInterval(function () {
  fetch("topup_status.php?kode=" + encodeURIComponent(KODE), { cache: "no-store" })
    .then(function (r) { return r.json(); })
    .then(function (j) {
      if (j.status === "berhasil") { clearInterval(cek); location.href = "topup_sukses.php?kode=" + encodeURIComponent(KODE); }
      else if (j.status === "dibatalkan" || j.status === "kedaluwarsa") { clearInterval(cek); location.href = "topup.php"; }
    }).catch(function () {});
}, 3000);
setTimeout(function () { clearInterval(cek); }, 15 * 60 * 1000);
window.addEventListener("load", function () {
  snap.embed(TOKEN, {
    embedId: "snapKotak",
    onSuccess: selesai,                 // status akhir tetap dicek ulang di server
    onPending: function () {},
    onError:   function () { alert("Pembayaran gagal. Silakan ganti metode atau coba lagi."); },
    onClose:   selesai
  });
});
</script>
<?php endif; ?>

<?php include __DIR__ . "/layout_bawah.php"; ?>