<?php
require __DIR__ . "/auth.php";
wajib_login();
date_default_timezone_set("Asia/Jakarta");
require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";
require_once __DIR__ . "/dompet.php";

$login = true;
$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
$uid  = (int)$_SESSION["user_id"];
$kode = trim($_GET["kode"] ?? ($_POST["kode"] ?? ""));

// Ambil pesanan milik pengguna ini saja
$q = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ? AND user_id = ?");
$q->execute([$kode, $uid]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    $_SESSION["flash"] = ["error", "Pesanan tidak ditemukan."];
    header("Location: tiket.php"); exit;
}

// Batalkan pesanan yang belum dibayar
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "batal" && $row["status"] === "menunggu") {
    $d = midtrans_cari($row);
    if ($d && midtrans_terapkan($pdo, $row, $d) === "berhasil") {
        $_SESSION["flash"] = ["sukses", "Pesanan $kode sudah dibayar. Tiketmu sudah terbit."];
        header("Location: tiket.php"); exit;
    }
    midtrans_batalkan(midtrans_order_id($row));
    $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'")->execute([$row["id"]]);
    $_SESSION["flash"] = ["sukses", "Pesanan $kode dibatalkan."];
    header("Location: tiket.php"); exit;
}

// Kalau sudah pernah memilih metode bayar, cek dulu apakah sebenarnya sudah dibayar
if ($row["status"] === "menunggu" && (!empty($row["snap_token"]) || $row["percobaan"] > 0)) {
    $d = midtrans_cari($row);
    if ($d) $row["status"] = midtrans_terapkan($pdo, $row, $d);
}
if ($row["status"] === "berhasil") {
    $_SESSION["flash"] = ["sukses", "Pembayaran sudah diterima. Tiketmu sudah terbit. Kode: $kode"];
    header("Location: tiket.php"); exit;
}

// Bayar pakai saldo ArrivoPay
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "saldo" && $row["status"] === "menunggu") {
    $e = bayar_pakai_saldo($pdo, $row);
    if ($e === "") {
        midtrans_batalkan(midtrans_order_id($row));   // matikan QR / VA yang mungkin sudah dibuat
        $_SESSION["flash"] = ["sukses", "Pembayaran pakai saldo ArrivoPay berhasil! Kode: $kode"];
        header("Location: etiket.php?kode=" . urlencode($kode)); exit;
    }
    $_SESSION["flash"] = ["error", $e];
    header("Location: bayar.php?kode=" . urlencode($kode)); exit;
}

// Ganti metode pembayaran: matikan transaksi lama, lalu buat yang baru
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "ganti" && $row["status"] === "menunggu") {
    if ((int)$row["percobaan"] >= 5) {
        $_SESSION["flash"] = ["error", "Sudah terlalu sering ganti metode. Selesaikan pembayaran atau batalkan pesanan."];
        header("Location: bayar.php?kode=" . urlencode($row["kode"])); exit;
    }
    $lama = midtrans_order_id($row);
    $pdo->prepare("UPDATE pemesanan SET percobaan = percobaan + 1, snap_token = NULL WHERE id = ? AND percobaan = ?")
        ->execute([$row["id"], $row["percobaan"]]);
    midtrans_batalkan($lama);
    header("Location: bayar.php?kode=" . urlencode($row["kode"]) . "&auto=1"); exit;
}

// Siapkan token pembayaran
$token = ""; $errBayar = "";
if ($row["status"] === "menunggu") {
    $token = (string)($row["snap_token"] ?? "");
    if ($token === "") {
        list($t, $e) = midtrans_buat_token($row);
        if ($t) {
            $token = $t;
            $pdo->prepare("UPDATE pemesanan SET snap_token = ? WHERE id = ?")->execute([$token, $row["id"]]);
        } else {
            $errBayar = $e;
        }
    }
}

list($saldo, $poinSaya) = dompet_ambil($pdo, $uid);
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"], $_SESSION["panel"]);
$nama = $_SESSION["user_nama"] ?? "";
?>
<?php
$judulHalaman = "Pembayaran - Arrivo"; $menuAktif = "kereta";
$sapaKecil = "Satu langkah lagi";
$sapaBesar = "Pembayaran";
$temaBeranda = true;
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <?php if ($errBayar): ?><div class="alert error"><?= $h($errBayar) ?></div><?php endif; ?>

      <?php if ($row["status"] !== "menunggu"): ?>
        <div class="kotak kosong"><i>⌛</i>Pesanan ini sudah <?= $h($row["status"]) ?>.<br><a class="tombol" href="kereta.php">Pesan Tiket Baru</a></div>
      <?php else: ?>

      <div class="etiket">
        <div class="kepala" style="background:linear-gradient(120deg,#b45309,#f59e0b)"><span>Menunggu pembayaran</span><b><?= $h($row["kode"]) ?></b></div>
        <div class="rute">
          <div><small>Asal</small><?= $h($row["asal"]) ?></div>
          <div>🚆</div>
          <div style="text-align:right"><small>Tujuan</small><?= $h($row["tujuan"]) ?></div>
        </div>
        <div class="rinci">
          <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($row["tanggal_berangkat"]))) ?></div>
          <div><small>Kelas</small><?= $h($row["kelas"]) ?> &middot; <?= (int)$row["jumlah_penumpang"] ?> orang</div>
        </div>
      </div>

      <div class="kotak isi-penuh total"><span>Total bayar</span><b>Rp<?= number_format((int)$row["total"], 0, ",", ".") ?></b></div>

      <div class="kotak isi-penuh" style="margin-top:16px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
          <div><small style="color:var(--abu);font-weight:700">Saldo ArrivoPay</small><br><b style="font-size:22px"><?= $h(fmt_rp($saldo)) ?></b></div>
          <?php if ($saldo >= (int)$row["total"]): ?>
            <form method="POST" onsubmit="return confirm('Bayar <?= $h(fmt_rp((int)$row["total"])) ?> pakai saldo ArrivoPay?')">
              <input type="hidden" name="aksi" value="saldo"><input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
              <button class="tombol">Bayar Pakai Saldo</button>
            </form>
          <?php else: ?>
            <a class="tombol" href="topup.php">Saldo kurang &middot; Top Up</a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($token): ?>
        <div id="snapKotak" style="width:100%;min-height:600px;background:#fff;border-radius:20px;overflow:hidden;margin-top:16px"></div>
        <a class="tombol penuh" style="display:block;text-align:center;margin-top:12px" href="bayar_selesai.php?kode=<?= urlencode($row["kode"]) ?>">Sudah Bayar? Lihat Tiket Saya</a>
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

      <form method="POST" style="margin-top:16px" onsubmit="return confirm('Batalkan pesanan ini?')">
        <input type="hidden" name="aksi" value="batal">
        <input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
        <button class="batal">Batalkan Pesanan</button>
      </form>

      <?php endif; ?>
    </div>
  </div>

<?php if ($token): ?>
<script src="<?= $h(midtrans_snap_js()) ?>" data-client-key="<?= $h($MIDTRANS_CLIENT_KEY) ?>"></script>
<script>
var TOKEN = <?= json_encode($token) ?>, KODE = <?= json_encode($kode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
function selesai(hasil) {
  var url = "bayar_selesai.php?kode=" + encodeURIComponent(KODE);
  if (hasil && hasil.transaction_id) url += "&trx=" + encodeURIComponent(hasil.transaction_id);
  location.href = url;
}
// Ditanam di halaman (bukan popup), jadi tidak bisa tertutup sendiri
window.addEventListener("load", function () {
  snap.embed(TOKEN, {
    embedId: "snapKotak",
    onSuccess: selesai,                 // status akhir tetap dicek ulang di server
    onPending: function () {},
    onError:   function () { alert("Pembayaran gagal. Silakan ganti metode atau coba lagi."); },
    onClose:   selesai                  // tombol di dalam kotak Midtrans: cek status di server
  });
});
</script>
<?php endif; ?>

<?php include __DIR__ . "/layout_bawah.php"; ?>