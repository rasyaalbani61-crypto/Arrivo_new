<?php
require __DIR__ . "/auth.php";
tanpa_cache();
date_default_timezone_set("Asia/Jakarta");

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


if ($login && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "batal") {
    try {
        $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'berhasil' AND tanggal_berangkat >= CURDATE()")
            ->execute([(int)($_POST["id"] ?? 0), $_SESSION["user_id"]]);
        $_SESSION["flash"] = ["sukses", "Pemesanan berhasil dibatalkan."];
    } catch (PDOException $e) {
        $_SESSION["flash"] = ["error", "Gagal membatalkan pemesanan."];
    }
    header("Location: tiket.php"); exit;
}

// Tiket aktif = berhasil dan belum lewat tanggal berangkat
$tiket = [];
if ($login) {
    try {
        $r = $pdo->prepare("SELECT id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total FROM pemesanan WHERE user_id = ? AND status = 'berhasil' AND tanggal_berangkat >= ? ORDER BY tanggal_berangkat");
        $r->execute([$_SESSION["user_id"], date("Y-m-d")]);
        $tiket = $r->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { /* tabel belum ada */ }
}


?>
<?php
$judulHalaman = "Tiket Saya - Arrivo"; $menuAktif = "tiket";
$sapaKecil = "Perjalananmu";
$sapaBesar = "Tiket saya";
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <?php if (!$login): ?>
        <div class="kotak kosong"><i>🎫</i>Masuk untuk melihat tiketmu.<br><a class="tombol" href="login.php">Masuk / Daftar</a></div>
      <?php elseif (!$tiket): ?>
        <div class="kotak kosong"><i>🎫</i>Belum ada tiket aktif.<br><a class="tombol" href="kereta.php">Pesan Tiket</a></div>
      <?php else: foreach ($tiket as $x): ?>
        <div class="etiket">
          <div class="kepala"><span><?= $h($x["kelas"] ?? "Antar Kota") ?></span><b><?= $h($x["kode"]) ?></b></div>
          <div class="rute">
            <div><small>Asal</small><?= $h($x["asal"]) ?></div>
            <div>🚆</div>
            <div style="text-align:right"><small>Tujuan</small><?= $h($x["tujuan"]) ?></div>
          </div>
          <div class="rinci">
            <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($x["tanggal_berangkat"]))) ?></div>
            <div><small>Penumpang</small><?= (int)$x["jumlah_penumpang"] ?> orang</div>
            <div style="text-align:right"><small>Total</small>Rp<?= number_format((int)$x["total"], 0, ",", ".") ?></div>
          </div>
          <form method="POST" onsubmit="return confirm('Batalkan pemesanan ini?')">
            <input type="hidden" name="aksi" value="batal">
            <input type="hidden" name="id" value="<?= (int)$x["id"] ?>">
            <button class="batal">Batalkan Pemesanan</button>
          </form>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

<?php include __DIR__ . "/layout_bawah.php"; ?>