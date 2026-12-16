<?php
require __DIR__ . "/auth.php";
tanpa_cache();
require __DIR__ . "/koneksi.php";
require_once __DIR__ . "/dompet.php";
if (!sudah_login()) { header("Location: login.php?perlu=1"); exit; }
$uid = (int)$_SESSION["user_id"];
$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (hash_equals($_SESSION["tukar_token"] ?? "-", (string)($_POST["token"] ?? ""))) {
        unset($_SESSION["tukar_token"]);   // cegah klik dobel
        if (($_POST["aksi"] ?? "") === "saldo") {
            $err = tukar_ke_saldo($pdo, $uid, (int)($_POST["poin"] ?? 0));
        } else {
            $err = bayar_pakai_poin($pdo, $uid, (int)($_POST["id"] ?? 0));
        }
        $_SESSION["pesan_tukar"] = $err ?: "Penukaran berhasil.";
    }
    header("Location: tukar_poin.php"); exit;
}
$pesan = $_SESSION["pesan_tukar"] ?? ""; unset($_SESSION["pesan_tukar"]);
$token = $_SESSION["tukar_token"] = bin2hex(random_bytes(16));
list($saldo, $poin) = dompet_ambil($pdo, $uid);
$q = $pdo->prepare("SELECT id, kode, asal, tujuan, total FROM pemesanan WHERE user_id = ? AND status = 'menunggu' AND tanggal_berangkat >= CURDATE() ORDER BY id DESC");
$q->execute([$uid]);
$pesanan = $q->fetchAll(PDO::FETCH_ASSOC);

$judulHalaman = "Tukar Poin - Arrivo";
$menuAktif = "promo";
$temaBeranda = true;
$sapaKecil = "Promo Poin";
$sapaBesar = "Tukar Poin";
include __DIR__ . "/layout_atas.php";
?>
  <div class="isi">
    <div class="wadah">
      <?php if ($pesan): ?><div class="kotak isi-penuh"><b><?= $h($pesan) ?></b></div><?php endif; ?>
      <div class="kotak isi-penuh">
        <h3>🪙 <?= number_format($poin, 0, ",", ".") ?> poin &middot; Saldo <?= $h(fmt_rp($saldo)) ?></h3>
        <p>1 poin = <?= $h(fmt_rp(POIN_NILAI_RP)) ?></p>
        <?php if ($poin >= TUKAR_MIN): ?>
          <form method="post">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="hidden" name="aksi" value="saldo">
            <input type="number" name="poin" min="<?= TUKAR_MIN ?>" max="<?= $poin ?>" value="<?= TUKAR_MIN ?>" required>
            <button class="tombol">Tukar ke ArrivoPay</button>
          </form>
        <?php else: ?>
          <p>Kumpulkan <?= number_format(TUKAR_MIN - $poin, 0, ",", ".") ?> poin lagi untuk menukar ke ArrivoPay.</p>
        <?php endif; ?>
      </div>
      <div class="kotak isi-penuh">
        <h3>Bayar tiket pakai poin</h3>
        <?php if (!$pesanan): ?><p>Belum ada tiket yang menunggu pembayaran.</p><?php endif; ?>
        <?php foreach ($pesanan as $x): $butuh = poin_dibutuhkan((int)$x["total"]); ?>
          <form method="post" style="margin-bottom:16px">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="hidden" name="aksi" value="tiket">
            <input type="hidden" name="id" value="<?= (int)$x["id"] ?>">
            <b><?= $h($x["asal"]) ?> &rarr; <?= $h($x["tujuan"]) ?></b> (<?= $h($x["kode"]) ?>)<br>
            <?= $h(fmt_rp((int)$x["total"])) ?> = <?= number_format($butuh, 0, ",", ".") ?> poin<br>
            <button class="tombol" <?= $poin < $butuh ? "disabled style=\"opacity:.5\"" : "" ?>><?= $poin < $butuh ? "Poin belum cukup" : "Bayar pakai poin" ?></button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php include __DIR__ . "/layout_bawah.php"; ?>