<?php
require __DIR__ . "/auth.php";
tanpa_cache();
date_default_timezone_set("Asia/Jakarta");

require __DIR__ . "/koneksi.php";
require __DIR__ . "/midtrans.php";
require_once __DIR__ . "/dompet.php";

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
// Warna + teks status perjalanan (diubah petugas lewat admin_scan.php)
$STATUS_JALAN = [
    "belum_naik"       => ["Belum naik",             "#e8eefc", "#2450e0"],
    "dalam_perjalanan" => ["Sedang dalam perjalanan", "#fff3e6", "#e8590c"],
    "selesai"          => ["Perjalanan selesai",      "#ebfbee", "#1f7a34"],
];
function catatan_jalan($x) {
    if (($x["status_perjalanan"] ?? "belum_naik") === "dalam_perjalanan") return "Terverifikasi petugas, " . date("d M H.i", strtotime($x["diverifikasi_pada"]));
    if (($x["status_perjalanan"] ?? "") === "selesai") return "Tiba " . date("d M H.i", strtotime($x["selesai_pada"]));
    return "Tunjukkan QR di e-ticket ke petugas saat naik.";
}
// Pesan sekali tampil setelah pesan / batal tiket
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"], $_SESSION["panel"]);


if ($login && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "batal") {
    try {
        $st = $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'berhasil' AND status_perjalanan = 'belum_naik' AND tanggal_berangkat >= CURDATE()");
        $st->execute([(int)($_POST["id"] ?? 0), $_SESSION["user_id"]]);
        if ($st->rowCount() === 1) poin_cabut_pemesanan($pdo, (int)$_POST["id"], (int)$_SESSION["user_id"]);   // poin tiket ikut ditarik
        $_SESSION["flash"] = ["sukses", "Pemesanan berhasil dibatalkan."];
    } catch (PDOException $e) {
        $_SESSION["flash"] = ["error", "Gagal membatalkan pemesanan."];
    }
    header("Location: tiket.php"); exit;
}

// Pesanan yang belum dibayar: cek dulu ke Midtrans (siapa tahu sudah dibayar), lalu tampilkan sisanya
$menunggu = [];
if ($login) {
    try {
        midtrans_sinkron($pdo, (int)$_SESSION["user_id"]);
        $m = $pdo->prepare("SELECT id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total FROM pemesanan WHERE user_id = ? AND status = 'menunggu' ORDER BY dibuat_pada DESC");
        $m->execute([$_SESSION["user_id"]]);
        $menunggu = $m->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { /* tabel belum diperbarui */ }
}

// Tiket aktif = berhasil dan belum lewat tanggal berangkat
$tiket = [];
if ($login) {
    try {
        // Tiket yang sedang dalam perjalanan tetap tampil walau tanggal sudah lewat tengah malam;
    // tiket selesai tampil 3 hari lalu pindah ke riwayat.
        $r = $pdo->prepare("SELECT id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total, status_perjalanan, diverifikasi_pada, selesai_pada FROM pemesanan WHERE user_id = ? AND status = 'berhasil' AND (tanggal_berangkat >= ? OR status_perjalanan <> 'belum_naik') AND NOT (status_perjalanan = 'selesai' AND selesai_pada < DATE_SUB(NOW(), INTERVAL 3 DAY)) ORDER BY FIELD(status_perjalanan, 'dalam_perjalanan', 'belum_naik', 'selesai'), tanggal_berangkat");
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
      <?php foreach ($menunggu as $m): ?>
        <div class="etiket">
          <div class="kepala" style="background:linear-gradient(120deg,#b45309,#f59e0b)"><span>Menunggu pembayaran</span><b><?= $h($m["kode"]) ?></b></div>
          <div class="rute">
            <div><small>Asal</small><?= $h($m["asal"]) ?></div>
            <div>🚆</div>
            <div style="text-align:right"><small>Tujuan</small><?= $h($m["tujuan"]) ?></div>
          </div>
          <div class="rinci">
            <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($m["tanggal_berangkat"]))) ?></div>
            <div><small>Penumpang</small><?= (int)$m["jumlah_penumpang"] ?> orang</div>
            <div style="text-align:right"><small>Total</small>Rp<?= number_format((int)$m["total"], 0, ",", ".") ?></div>
          </div>
          <div style="padding:0 24px 12px"><a class="tombol penuh" style="text-align:center" href="bayar.php?kode=<?= urlencode($m["kode"]) ?>&auto=1">Bayar Sekarang</a></div>
          <form method="POST" action="bayar.php" style="padding:0 24px 12px" onsubmit="return confirm('Ganti metode? QR / nomor VA yang lama jangan dibayar lagi.')">
            <input type="hidden" name="aksi" value="ganti">
            <input type="hidden" name="kode" value="<?= $h($m["kode"]) ?>">
            <button class="tombol penuh">Ganti Metode Pembayaran</button>
          </form>
          <form method="POST" action="bayar.php" onsubmit="return confirm('Batalkan pesanan ini?')">
            <input type="hidden" name="aksi" value="batal">
            <input type="hidden" name="kode" value="<?= $h($m["kode"]) ?>">
            <button class="batal">Batalkan Pesanan</button>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$login): ?>
        <div class="kotak kosong"><i>🎫</i>Masuk untuk melihat tiketmu.<br><a class="tombol" href="login.php">Masuk / Daftar</a></div>
      <?php elseif (!$tiket && !$menunggu): ?>
        <div class="kotak kosong"><i>🎫</i>Belum ada tiket aktif.<br><a class="tombol" href="kereta.php">Pesan Tiket</a></div>
      <?php elseif ($tiket): foreach ($tiket as $x): ?>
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
          <?php $sp = $x["status_perjalanan"] ?? "belum_naik"; $st = $STATUS_JALAN[$sp] ?? $STATUS_JALAN["belum_naik"]; ?>
          <div style="margin:0 24px 14px;padding:12px 16px;border-radius:16px;font-weight:800;background:<?= $st[1] ?>;color:<?= $st[2] ?>">
            <?= $h($st[0]) ?>
            <small style="color:inherit;opacity:.85"><?= $h(catatan_jalan($x)) ?></small>
          </div>
          <div style="padding:0 24px 12px"><a class="tombol penuh" style="display:block;text-align:center" href="etiket.php?kode=<?= urlencode($x["kode"]) ?>">Lihat &amp; Unduh E-Ticket</a></div>
          <?php if ($sp === "belum_naik"): ?>
          <form method="POST" onsubmit="return confirm('Batalkan pemesanan ini?')">
            <input type="hidden" name="aksi" value="batal">
            <input type="hidden" name="id" value="<?= (int)$x["id"] ?>">
            <button class="batal">Batalkan Pemesanan</button>
          </form>
          <?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

<?php include __DIR__ . "/layout_bawah.php"; ?>