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


?>
<?php
$judulHalaman = "Promo - Arrivo"; $menuAktif = "promo";
$sapaKecil = "Hemat perjalanan";
$sapaBesar = "Promo";
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
    <div class="wadah lebar kisi">
      <?php foreach (["g1" => "THE NUSANTARA EXPLORER", "g2" => "THE NIGHT TRAIN, DISKON 20%", "g3" => "PROMO AKHIR TAHUN, TIKET MULAI 99 RIBU", "g4" => "CASHBACK ARRIVOPAY 15%"] as $warna => $teks): ?>
        <div class="kartu"><div class="gbr <?= $warna ?>"></div><p><?= $h($teks) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>

<?php include __DIR__ . "/layout_bawah.php"; ?>