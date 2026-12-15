<?php
require __DIR__ . "/auth.php";
tanpa_cache();
date_default_timezone_set("Asia/Jakarta");

require __DIR__ . "/koneksi.php";
require __DIR__ . "/promo_data.php";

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
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

// Tabel klaim dibuat otomatis kalau belum ada (jadi tidak wajib impor ulang arrivo.sql)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS klaim_promo (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        promo VARCHAR(60) NOT NULL,
        dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY user_promo (user_id, promo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (PDOException $e) { /* dibiarkan; dicek lagi saat dipakai */ }

// Token CSRF untuk tombol klaim
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(16));

$id = $_GET["id"] ?? ($_POST["id"] ?? "");
$detail = (is_string($id) && isset($PROMO[$id])) ? $PROMO[$id] : null;
if ($id !== "" && !$detail) { header("Location: promo.php"); exit; }

// ---------- Tamu menekan Klaim: simpan tujuan, lempar ke login ----------
$perluLogin = function ($slug) {
    $_SESSION["setelah_login"] = "promo.php?id=" . $slug;
    header("Location: login.php?perlu=promo"); exit;
};
if ($detail && !$login && ($_GET["klaim"] ?? "") === "1") $perluLogin($id);

// ---------- Proses klaim (POST) ----------
if ($detail && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "klaim") {
    if (!$login) $perluLogin($id);
    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
        $_SESSION["flash"] = ["error", "Sesi tidak valid. Silakan coba lagi."];
    } elseif (promo_status($detail) !== "aktif") {
        $_SESSION["flash"] = ["error", "Promo ini sedang tidak aktif."];
    } else {
        try {
            $ins = $pdo->prepare("INSERT IGNORE INTO klaim_promo (user_id, promo) VALUES (?, ?)");
            $ins->execute([$_SESSION["user_id"], $id]);
            $_SESSION["flash"] = $ins->rowCount() > 0
                ? ["sukses", "Promo berhasil diklaim! Kode promo kamu: " . $detail["kode"]]
                : ["sukses", "Promo ini sudah pernah kamu klaim."];
        } catch (PDOException $e) {
            $_SESSION["flash"] = ["error", "Klaim gagal diproses. Coba lagi nanti."];
        }
    }
    header("Location: promo.php?id=" . urlencode($id)); exit;
}

// ---------- Data klaim milik user ----------
$klaim = []; // slug => waktu klaim
if ($login) {
    try {
        $r = $pdo->prepare("SELECT promo, dibuat_pada FROM klaim_promo WHERE user_id = ?");
        $r->execute([$_SESSION["user_id"]]);
        foreach ($r->fetchAll(PDO::FETCH_ASSOC) as $row) $klaim[$row["promo"]] = $row["dibuat_pada"];
    } catch (PDOException $e) { /* tabel belum ada */ }
}

// Progres pembelian (untuk promo bertarget) = pemesanan berhasil sejak diklaim
function progres_pembelian($pdo, $userId, $sejak) {
    try {
        $q = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE user_id = ? AND status = 'berhasil' AND dibuat_pada >= ?");
        $q->execute([$userId, $sejak]);
        return (int)$q->fetchColumn();
    } catch (PDOException $e) { return 0; }
}
?>
<?php
$cssHalaman = "promo"; $menuAktif = "promo";
if ($detail) {
    $judulHalaman = $detail["judul"] . " - Arrivo";
    $sapaKecil = "Promo";
    $sapaBesar = "Detail promo";
} else {
    $judulHalaman = "Promo - Arrivo";
    $sapaKecil = "Hemat perjalanan";
    $sapaBesar = "Promo";
}
$temaBeranda = true;
include __DIR__ . "/layout_atas.php";
?>

  <div class="isi">
<?php if ($detail):
    $st = promo_status($detail);
    $sudah = isset($klaim[$id]);
    $target = (int)($detail["target"] ?? 0);
    $jumlah = ($sudah && $target) ? min($target, progres_pembelian($pdo, $_SESSION["user_id"], $klaim[$id])) : 0;
?>
    <div class="wadah lebar">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <a class="balik" href="promo.php">&larr; Semua promo</a>

      <article class="detail kotak">
        <img class="detail-gbr" src="<?= $h($detail["gambar"]) ?>" alt="<?= $h($detail["judul"]) ?>" onerror="this.onerror=null;this.src='img/kereta.jpg'">
        <div class="detail-isi">
          <div class="lencana-baris">
            <span class="lencana <?= $h($detail["kategori"]) ?>"><?= $h($detail["label"]) ?></span>
            <?php if ($st === "berakhir"): ?><span class="lencana habis">Berakhir</span>
            <?php elseif ($st === "belum"): ?><span class="lencana segera">Segera hadir</span><?php endif; ?>
          </div>
          <h2><?= $h($detail["judul"]) ?></h2>
          <p class="isi-teks"><?= $h($detail["deskripsi"]) ?></p>

          <div class="info">
            <div><small>Hadiah</small><b><?= $h($detail["hadiah"]) ?></b></div>
            <div><small>Periode</small><b><?= $h(tgl_indo($detail["mulai"])) ?> - <?= $h(tgl_indo($detail["sampai"])) ?></b></div>
            <div><small>Kode promo</small><b class="kode"><?= $h($detail["kode"]) ?></b></div>
          </div>

          <?php if ($sudah && $target): ?>
            <div class="progres">
              <div class="progres-atas"><b>Progres pembelianmu</b><span><?= $jumlah ?> / <?= $target ?> tiket</span></div>
              <div class="bar"><i style="width:<?= (int)round($jumlah / $target * 100) ?>%"></i></div>
              <small><?= $jumlah >= $target
                    ? "Target tercapai! Cashback diproses ke DANA dengan nomor " . $h($u["no_hp"]) . "."
                    : "Pesan " . ($target - $jumlah) . " tiket lagi untuk mendapatkan " . $h($detail["hadiah"]) . "." ?></small>
            </div>
          <?php endif; ?>

          <div class="aksi-klaim">
            <?php if ($st === "berakhir"): ?>
              <button class="tombol nonaktif" disabled>Promo telah berakhir</button>
            <?php elseif ($st === "belum"): ?>
              <button class="tombol nonaktif" disabled>Promo belum dimulai</button>
            <?php elseif (!$login): ?>
              <a class="tombol penuh" href="promo.php?id=<?= urlencode($id) ?>&amp;klaim=1">Klaim Promo</a>
            <?php elseif ($sudah): ?>
              <button class="tombol sukses" disabled>&#10003; Promo sudah diklaim</button>
              <a class="tombol-garis" href="kereta.php">Pesan tiket sekarang</a>
            <?php else: ?>
              <form method="POST">
                <input type="hidden" name="aksi" value="klaim">
                <input type="hidden" name="id" value="<?= $h($id) ?>">
                <input type="hidden" name="csrf" value="<?= $h($_SESSION["csrf"]) ?>">
                <button class="tombol penuh">Klaim Promo</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>

      <section class="kotak isi-penuh syarat">
        <h3>Syarat &amp; ketentuan</h3>
        <ol class="daftar">
          <?php foreach (array_merge($detail["syarat"], $SYARAT_UMUM) as $s): ?><li><?= $h($s) ?></li><?php endforeach; ?>
        </ol>
      </section>

      <div class="seksi-kecil">Promo lainnya</div>
      <div class="kisi kecil">
        <?php $n = 0; foreach ($PROMO as $k => $p): if ($k === $id) continue; if (++$n > 3) break; ?>
          <a class="kartu" href="promo.php?id=<?= urlencode($k) ?>">
            <img class="gbr" src="<?= $h($p["gambar"]) ?>" alt="" onerror="this.onerror=null;this.src='img/kereta.jpg'">
            <p><?= $h($p["judul"]) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

<?php else: ?>
    <div class="wadah lebar">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <div class="kotak filter" role="tablist" aria-label="Filter promo">
        <button type="button" class="chip on" data-kat="semua">Semua</button>
        <button type="button" class="chip" data-kat="cashback">Cashback</button>
        <button type="button" class="chip" data-kat="diskon">Diskon</button>
        <button type="button" class="chip" data-kat="member">Member &amp; Spesial</button>
        <?php if (!$login): ?><span class="filter-info">&#128274; Login untuk bisa klaim promo</span>
        <?php else: ?><span class="filter-info">Halo, <?= $h(strtok($nama, " ")) ?>! <?= count($klaim) ?> promo sudah kamu klaim</span><?php endif; ?>
      </div>

      <div class="kisi promo-kisi">
        <?php foreach ($PROMO as $k => $p): $st = promo_status($p); ?>
          <a class="kartu<?= $st === "berakhir" ? " berakhir" : "" ?>" data-kat="<?= $h($p["kategori"]) ?>" href="promo.php?id=<?= urlencode($k) ?>">
            <div class="gbr-wrap">
              <img class="gbr" src="<?= $h($p["gambar"]) ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='img/kereta.jpg'">
              <?php if (isset($klaim[$k])): ?><span class="stempel">&#10003; Diklaim</span><?php endif; ?>
            </div>
            <p><?= $h($p["judul"]) ?></p>
            <small class="ringkas"><?= $h($p["ringkas"]) ?></small>
            <small class="periode">&#128197; s.d. <?= $h(tgl_indo($p["sampai"])) ?><?= $st === "berakhir" ? " &middot; Berakhir" : "" ?></small>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

<script>
document.querySelectorAll(".chip").forEach(function (c) {
  c.addEventListener("click", function () {
    document.querySelectorAll(".chip").forEach(function (x) { x.classList.toggle("on", x === c); });
    var kat = c.dataset.kat;
    document.querySelectorAll(".promo-kisi .kartu").forEach(function (k) {
      k.style.display = (kat === "semua" || k.dataset.kat === kat) ? "" : "none";
    });
  });
});
</script>
<?php endif; ?>
  </div>

<?php include __DIR__ . "/layout_bawah.php"; ?>