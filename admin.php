<?php
// Panel Admin Arrivo: tugasnya hanya satu, yaitu ACC / tolak tiket penumpang.
require __DIR__ . "/auth.php";
wajib_admin();
tanpa_cache();
date_default_timezone_set("Asia/Jakarta");
require __DIR__ . "/koneksi.php";
if (is_file(__DIR__ . "/dompet.php")) require_once __DIR__ . "/dompet.php";   // untuk menarik poin tiket yang ditolak

$h = function ($s) { return htmlspecialchars((string)($s ?? ""), ENT_QUOTES, "UTF-8"); };
$namaAdmin = $_SESSION["admin_nama"] ?? "Admin";
$adminId   = $_SESSION["admin_id"] ?? 0;
if (empty($_SESSION["admin_csrf"])) $_SESSION["admin_csrf"] = bin2hex(random_bytes(16));

// ---- Kolom status ACC: dibuat otomatis kalau belum ada ----
$migrasiGagal = false;
try {
    $pdo->query("SELECT status_acc, acc_pada, acc_oleh FROM pemesanan LIMIT 1");
} catch (PDOException $e) {
    try {
        $pdo->exec("ALTER TABLE pemesanan
            ADD COLUMN status_acc ENUM('menunggu','acc','ditolak') NOT NULL DEFAULT 'menunggu',
            ADD COLUMN acc_pada DATETIME NULL,
            ADD COLUMN acc_oleh VARCHAR(100) NULL");
    } catch (PDOException $e2) { $migrasiGagal = true; }
}

if (!isset($_SESSION["admin_log"])) $_SESSION["admin_log"] = [];
$TAB = ["menunggu" => "Menunggu ACC", "acc" => "Ter-ACC", "ditolak" => "Ditolak", "semua" => "Semua"];
$tab = $_GET["tab"] ?? "menunggu";
if (!isset($TAB[$tab])) $tab = "menunggu";
$cari = trim($_GET["q"] ?? "");

// ---- Aksi ACC / Tolak ----
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$migrasiGagal) {
    $tabBalik = $_POST["tab"] ?? "menunggu";
    if (!isset($TAB[$tabBalik])) $tabBalik = "menunggu";
    $balik = "admin.php?tab=" . urlencode($tabBalik) . (($_POST["q"] ?? "") !== "" ? "&q=" . urlencode($_POST["q"]) : "") . "#acc";

    if (!hash_equals($_SESSION["admin_csrf"], $_POST["csrf"] ?? "")) {
        $_SESSION["admin_flash"] = ["error", "Sesi tidak valid. Muat ulang halaman."];
        header("Location: $balik"); exit;
    }
    $aksi = $_POST["aksi"] ?? "";
    $id   = (int)($_POST["id"] ?? 0);
    try {
        $q = $pdo->prepare("SELECT id, user_id, kode FROM pemesanan WHERE id = ? AND status = 'berhasil' AND status_acc = 'menunggu'");
        $q->execute([$id]);
        $t = $q->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            $_SESSION["admin_flash"] = ["error", "Tiket tidak ditemukan atau sudah diproses."];
        } elseif ($aksi === "acc") {
            $u = $pdo->prepare("UPDATE pemesanan SET status_acc = 'acc', acc_pada = ?, acc_oleh = ? WHERE id = ? AND status = 'berhasil' AND status_acc = 'menunggu'");
            $u->execute([date("Y-m-d H:i:s"), $namaAdmin, $id]);
            if ($u->rowCount() === 1) {
                $_SESSION["admin_flash"] = ["sukses", "Tiket " . $t["kode"] . " di-ACC."];
                array_unshift($_SESSION["admin_log"], [date("H.i"), "ACC", $t["kode"]]);
            }
        } elseif ($aksi === "tolak") {
            $u = $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan', status_acc = 'ditolak', acc_pada = ?, acc_oleh = ? WHERE id = ? AND status = 'berhasil' AND status_acc = 'menunggu'");
            $u->execute([date("Y-m-d H:i:s"), $namaAdmin, $id]);
            if ($u->rowCount() === 1) {
                if (function_exists("poin_cabut_pemesanan")) {
                    try { poin_cabut_pemesanan($pdo, $id, (int)$t["user_id"]); } catch (Throwable $e) { /* poin gagal ditarik, tiket tetap ditolak */ }
                }
                $_SESSION["admin_flash"] = ["sukses", "Tiket " . $t["kode"] . " ditolak."];
                array_unshift($_SESSION["admin_log"], [date("H.i"), "Tolak", $t["kode"]]);
            }
        }
        $_SESSION["admin_log"] = array_slice($_SESSION["admin_log"] ?? [], 0, 10);
    } catch (PDOException $e) {
        $_SESSION["admin_flash"] = ["error", "Gagal memproses tiket."];
    }
    header("Location: $balik"); exit;
}
$flash = $_SESSION["admin_flash"] ?? null;
unset($_SESSION["admin_flash"]);

// ---- Data ----
$hit = ["menunggu" => 0, "acc" => 0, "batal" => 0, "total" => 0];
$baris = []; $hasilCek = null; $kodeCek = ""; $errCek = "";
if (!$migrasiGagal) {
    try {
        $s = $pdo->query("SELECT
            SUM(CASE WHEN status = 'berhasil' AND status_acc = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN status = 'berhasil' AND status_acc = 'acc' THEN 1 ELSE 0 END) AS acc,
            SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) AS batal,
            SUM(CASE WHEN status IN ('berhasil','dibatalkan') THEN 1 ELSE 0 END) AS total
            FROM pemesanan")->fetch(PDO::FETCH_ASSOC);
        foreach ($hit as $k => $_) $hit[$k] = (int)($s[$k] ?? 0);

        $kondisi = [
            "menunggu" => "status = 'berhasil' AND status_acc = 'menunggu'",
            "acc"      => "status = 'berhasil' AND status_acc = 'acc'",
            "ditolak"  => "status = 'dibatalkan'",
            "semua"    => "status IN ('berhasil','dibatalkan')",
        ][$tab];
        $param = [];
        if ($cari !== "") {
            $kondisi .= " AND (kode LIKE ? OR asal LIKE ? OR tujuan LIKE ? OR nama_pemesan LIKE ? OR penumpang LIKE ?)";
            $param = array_fill(0, 5, "%" . $cari . "%");
        }
        $r = $pdo->prepare("SELECT id, kode, asal, tujuan, kelas, tanggal_berangkat, status, status_acc, penumpang, nama_pemesan FROM pemesanan WHERE $kondisi ORDER BY id DESC LIMIT 200");
        $r->execute($param);
        $baris = $r->fetchAll(PDO::FETCH_ASSOC);

        if (isset($_GET["cek"])) {
            $kodeCek = strtoupper(trim($_GET["cek"]));
            if (!preg_match('/^[A-Z0-9]{4,12}$/', $kodeCek)) { $errCek = "Format kode booking tidak dikenali."; }
            else {
                $c = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ?");
                $c->execute([$kodeCek]);
                $hasilCek = $c->fetch(PDO::FETCH_ASSOC);
                if (!$hasilCek) $errCek = "Tiket $kodeCek tidak ditemukan.";
            }
        }
    } catch (PDOException $e) { $migrasiGagal = true; }
}

function nama_penumpang($r) {
    $n = array_column(json_decode($r["penumpang"] ?? "[]", true) ?: [], "nama");
    if ($n) return implode(", ", $n);
    return trim((string)($r["nama_pemesan"] ?? "")) ?: "-";
}
// [teks, kelas css]
function pil_status($r) {
    if (($r["status_acc"] ?? "") === "acc") return ["ter-ACC", "hijau"];
    if (($r["status_acc"] ?? "") === "ditolak") return ["ditolak", "merah"];
    if (($r["status"] ?? "") === "dibatalkan") return ["dibatalkan", "abu"];
    return [$r["status"] ?? "-", "kuning"];
}
$qs = function ($tabBaru) use ($cari) { return "admin.php?tab=" . urlencode($tabBaru) . ($cari !== "" ? "&q=" . urlencode($cari) : "") . "#acc"; };

// ---- Data dasar untuk layout beranda (hero, bar atas, menu) ----
$login = true;
$nama  = $namaAdmin;
$jam   = (int)date("H");
$salam = $jam < 11 ? "Selamat Pagi" : ($jam < 15 ? "Selamat Siang" : ($jam < 19 ? "Selamat Sore" : "Selamat Malam"));
$tier  = ["kode" => "admin", "nama" => "Admin", "ikon" => "🛡️"];
$saldo = 0; $poin = 0;
?>
<?php
$judulHalaman = "Admin - Arrivo"; $menuAktif = "beranda"; $cssHalaman = "beranda";
$sapaKecil = "Panel Admin &middot; " . $salam;
$sapaBesar = $login ? $h($nama) : "Selamat datang di Arrivo";
$heroKanan = $login ? "" : '<div class="aksi"><a class="bulat" style="width:auto;padding:0 20px;font-size:15px;font-weight:700" href="login.php">Masuk</a></div>';
$heroSendiri = true;   // hero layar penuh dibuat di bawah, bukan hero bawaan layout

// ===== BAR ATAS (menempel saat di-scroll): nama, logo, tombol bantuan WhatsApp =====
// GANTI nomor ini dengan nomor WhatsApp admin/CS. Format: 62 + nomor tanpa 0 di depan, tanpa + atau spasi.
$WA_NOMOR = "62XXXXXXXXXX";   // <-- GANTI, contoh: 6281234567890
$namaBar  = $login ? trim($nama) : "Tamu";
$inisial  = mb_strtoupper(mb_substr($namaBar, 0, 1));
$linkBantuan = preg_match('/^62\d{8,13}$/', $WA_NOMOR)
    ? "https://wa.me/" . $WA_NOMOR . "?text=" . rawurlencode("Halo Arrivo, saya " . $namaBar . ". Saya butuh bantuan.")
    : "#";   // nomor belum diisi: tombol belum membuka WhatsApp
$fontTambahan = true;   // font Oswald + Barlow untuk judul hero dan bar atas
ob_start(); ?>
<header class="topbar">
  <div class="tb-kiri">
    <a class="tb-chip tb-nama" href="admin.php" title="<?= $h($namaBar) ?>">
      <b class="tb-avatar"><?= $h($inisial) ?></b><span><?= $h($namaBar) ?></span>
    </a>
    <a class="tb-chip tb-merek" href="beranda.php" aria-label="Arrivo, ke beranda">
      <img src="img/logo.png" alt=""><span>Arrivo</span>
    </a>
  </div>
  <div class="tb-kanan">
    <a class="tb-chip tb-masuk" href="logout.php">Keluar</a>
    <?php if (!$login): ?><a class="tb-chip tb-masuk" href="login.php">Masuk</a><?php endif; ?>
    <a class="tb-wa" href="<?= $h($linkBantuan) ?>" target="_blank" rel="noopener" aria-label="Hubungi kami lewat WhatsApp">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.27-1.38a9.9 9.9 0 0 0 4.72 1.2h.01c5.46 0 9.91-4.45 9.91-9.91A9.85 9.85 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.18-1.14l-.3-.18-3.13.82.83-3.05-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24a8.2 8.2 0 0 1 8.24 8.25c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18-.06-.1-.23-.16-.48-.29Z"/></svg>
      <span>Hubungi kami</span>
    </a>
  </div>
</header>
<?php $topbarHtml = ob_get_clean();

// ===== 4 STASIUN UNTUK HERO (ubah teks / foto di sini) =====
// foto = file di folder img/, ket = tentang stasiun, fakta = 3 label kecil
$STASIUN_HERO = [
    ["nama" => "Gambir", "kota" => "Jakarta", "foto" => "img/stasiun_gambir.jpeg",
     "ket" => "Pintu gerbang kereta jarak jauh ibu kota. Stasiun pertama dibuka tahun 1871; gedung yang sekarang dibangun 1988 sampai 1992 dengan atap bergaya joglo dan berdiri di atas jalur layang.",
     "fakta" => ["+16 m dpl", "Dibuka 1871", "4 jalur"]],
    ["nama" => "Bandung", "kota" => "Jawa Barat", "foto" => "img/stasiun_bandung.jpeg",
     "ket" => "Stasiun terbesar di Kota Bandung. Dibuka 17 Mei 1884 dan dirombak pada 1927 sampai 1928, sehingga nuansa kolonialnya masih terasa. Tercatat sebagai stasiun pertama di Indonesia dengan sinyal listrik.",
     "fakta" => ["+709 m dpl", "Dibuka 1884", "7 peron"]],
    ["nama" => "Yogyakarta", "kota" => "DI Yogyakarta", "foto" => "img/stasiun_jogja.jpeg",
     "ket" => "Dikenal sebagai Stasiun Tugu, tepat di ujung Jalan Malioboro. Dibuka 20 Juli 1887 bersama jalur Cilacap sampai Yogyakarta dan kini berstatus cagar budaya. Tugu sendiri berarti monumen.",
     "fakta" => ["+113 m dpl", "Dibuka 1887", "Cagar budaya"]],
    ["nama" => "Surabaya Gubeng", "kota" => "Jawa Timur", "foto" => "img/stasiun_gubeng.jpeg",
     "ket" => "Stasiun terbesar di Surabaya dan Jawa Timur. Dibuka 16 Mei 1878. Bangunan lama bergaya chalet di sisi barat dilindungi sebagai cagar budaya, sedangkan gedung baru di sisi timur selesai tahun 1996.",
     "fakta" => ["+5 m dpl", "Dibuka 1878", "6 jalur"]],
];
include __DIR__ . "/layout_atas.php";
?>

  <!-- ================= HERO LAYAR PENUH: 4 STASIUN ================= -->
  <section class="sh" id="heroStasiun" aria-label="Stasiun ternama Indonesia">
    <img class="sh-bg intro on" src="img/halaman_utama.png" alt="" onerror="this.onerror=null;this.src='img/kereta.jpg'">
<?php foreach ($STASIUN_HERO as $s): ?>
    <img class="sh-bg" src="<?= $h($s["foto"]) ?>" alt="Stasiun <?= $h($s["nama"]) ?>" decoding="async" onerror="this.onerror=null;this.src='img/kereta.jpg'">
<?php endforeach; ?>

    <div class="sh-teks-wrap">
      <div class="sh-teks on">
        <div class="sh-kicker"><?= $sapaKecil ?></div>
        <h1><?= $sapaBesar ?></h1>
        <p>Ketuk salah satu stasiun ternama untuk mengenalnya lebih dekat.</p>
      </div>
<?php foreach ($STASIUN_HERO as $s): ?>
      <div class="sh-teks">
        <div class="sh-kicker">Stasiun &middot; <?= $h($s["kota"]) ?></div>
        <h2><?= $h($s["nama"]) ?></h2>
        <p><?= $h($s["ket"]) ?></p>
        <div class="sh-chips"><?php foreach ($s["fakta"] as $f): ?><span class="sh-chip"><?= $h($f) ?></span><?php endforeach; ?></div>
        <a class="sh-cta" href="kereta.php">Pesan tiket &rarr;</a>
      </div>
<?php endforeach; ?>
    </div>

    <div class="sh-thumbs">
      <div class="sh-label">Jelajahi stasiun</div>
      <div class="sh-row" role="group" aria-label="Pilih stasiun">
<?php foreach ($STASIUN_HERO as $s): ?>
        <button type="button" class="sh-thumb" aria-pressed="false" aria-label="Stasiun <?= $h($s["nama"]) ?>">
          <img src="<?= $h($s["foto"]) ?>" alt="" decoding="async" onerror="this.onerror=null;this.src='img/kereta.jpg'">
          <span><?= $h($s["nama"]) ?><small><?= $h($s["kota"]) ?></small></span>
        </button>
<?php endforeach; ?>
      </div>
    </div>
    <a class="sh-scroll" href="#isiBeranda" aria-label="Geser ke bawah">Geser<i></i></a>
  </section>

  <div class="isi" id="isiBeranda">
    <link rel="stylesheet" href="css/admin.css?v=8">

    <section class="adm" id="acc">

      <div class="adm-atas">
        <div class="adm-kepala">
          <div>
            <span class="adm-kecil">Panel Admin</span>
            <h2>Persetujuan tiket</h2>
            <p>Setujui atau tolak tiket penumpang yang masuk.</p>
          </div>
          <a class="adm-scan" href="admin_scan.php"><i>📷</i> Scan / Cek Tiket</a>
        </div>
        <div class="adm-stat">
          <div><small>Menunggu ACC</small><strong><?= $hit["menunggu"] ?></strong></div>
          <div><small>Tiket Ter-ACC</small><strong><?= $hit["acc"] ?></strong></div>
          <div><small>Ditolak / Batal</small><strong><?= $hit["batal"] ?></strong></div>
          <div><small>Total Tiket Masuk</small><strong><?= $hit["total"] ?></strong></div>
        </div>
      </div>

      <?php if ($migrasiGagal): ?><div class="adm-alert error">Kolom status ACC belum bisa dibuat otomatis. Jalankan di phpMyAdmin: <code>ALTER TABLE pemesanan ADD COLUMN status_acc ENUM('menunggu','acc','ditolak') NOT NULL DEFAULT 'menunggu', ADD COLUMN acc_pada DATETIME NULL, ADD COLUMN acc_oleh VARCHAR(100) NULL;</code></div><?php endif; ?>
      <?php if ($flash): ?><div class="adm-alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

      <div class="adm-kartu adm-utama">
        <div class="adm-alat">
          <nav class="adm-tab">
            <?php foreach ($TAB as $k => $label): ?><a class="<?= $tab === $k ? "on" : "" ?>" href="<?= $h($qs($k)) ?>"><?= $h($label) ?></a><?php endforeach; ?>
          </nav>
          <form class="adm-cari" method="GET" action="admin.php#acc">
            <input type="hidden" name="tab" value="<?= $h($tab) ?>">
            <input type="text" name="q" value="<?= $h($cari) ?>" placeholder="Cari kode booking, nama, rute...">
            <button class="adm-btn">Cari</button>
          </form>
        </div>
        <div class="adm-gulir">
          <table class="adm-tabel">
            <thead><tr><th>ID</th><th>Kode</th><th>Penumpang</th><th>Rute / Kereta</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($baris as $r): $p = pil_status($r); $menunggu = $r["status"] === "berhasil" && $r["status_acc"] === "menunggu"; ?>
              <tr>
                <td>#<?= (int)$r["id"] ?></td>
                <td class="kode"><?= $h($r["kode"]) ?></td>
                <td><?= $h(nama_penumpang($r)) ?></td>
                <td><?= $h($r["asal"]) ?> &rarr; <?= $h($r["tujuan"]) ?></td>
                <td><?= $h($r["tanggal_berangkat"]) ?></td>
                <td><span class="adm-pil <?= $p[1] ?>"><?= $h($p[0]) ?></span></td>
                <td><div class="adm-aksi">
                  <?php if ($menunggu): ?>
                    <form method="POST" action="admin.php"><input type="hidden" name="csrf" value="<?= $h($_SESSION["admin_csrf"]) ?>"><input type="hidden" name="id" value="<?= (int)$r["id"] ?>"><input type="hidden" name="tab" value="<?= $h($tab) ?>"><input type="hidden" name="q" value="<?= $h($cari) ?>"><input type="hidden" name="aksi" value="acc"><button class="adm-btn hijau">ACC</button></form>
                    <form method="POST" action="admin.php" onsubmit="return confirm('Tolak tiket <?= $h($r["kode"]) ?>? Tiket akan dibatalkan.')"><input type="hidden" name="csrf" value="<?= $h($_SESSION["admin_csrf"]) ?>"><input type="hidden" name="id" value="<?= (int)$r["id"] ?>"><input type="hidden" name="tab" value="<?= $h($tab) ?>"><input type="hidden" name="q" value="<?= $h($cari) ?>"><input type="hidden" name="aksi" value="tolak"><button class="adm-btn merah">Tolak</button></form>
                  <?php endif; ?>
                  <a class="adm-btn putih" target="_blank" href="etiket.php?kode=<?= urlencode($r["kode"]) ?>">E-Tiket</a>
                </div></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$baris): ?><tr><td colspan="7" class="adm-kosong">Tidak ada tiket di sini.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="adm-dua">
        <div class="adm-kartu">
          <h3>Cek Cepat Kode Tiket</h3>
          <p class="adm-sub">Periksa status tiket penumpang langsung dari kode booking.</p>
          <form class="adm-cari" method="GET" action="admin.php#acc">
            <input type="hidden" name="tab" value="<?= $h($tab) ?>">
            <input type="text" name="cek" value="<?= $h($kodeCek) ?>" placeholder="Masukkan kode booking" maxlength="12">
            <button class="adm-btn">Cek Tiket</button>
          </form>
          <?php if ($errCek): ?><div class="adm-hasil" style="color:#b42318"><?= $h($errCek) ?></div>
          <?php elseif ($hasilCek): $pc = pil_status($hasilCek); ?>
            <div class="adm-hasil">
              <b><?= $h($hasilCek["kode"]) ?></b> <span class="adm-pil <?= $pc[1] ?>"><?= $h($pc[0]) ?></span><br>
              <?= $h($hasilCek["asal"]) ?> &rarr; <?= $h($hasilCek["tujuan"]) ?><br>
              <span class="adm-sub"><?= $h($hasilCek["tanggal_berangkat"]) ?> &middot; <?= $h(nama_penumpang($hasilCek)) ?></span>
            </div>
          <?php endif; ?>
        </div>
        <div class="adm-kartu">
          <h3>Aktivitas Admin Terakhir</h3>
          <p class="adm-sub">Catatan aksi sesi ini.</p>
          <?php if (!$_SESSION["admin_log"]): ?><p class="adm-sub">Belum ada aksi ACC atau Tolak pada sesi ini.</p>
          <?php else: ?><ul class="adm-log"><?php foreach ($_SESSION["admin_log"] as $l): ?><li><span><b><?= $h($l[1]) ?></b> &middot; <?= $h($l[2]) ?></span><span class="adm-sub"><?= $h($l[0]) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
      </div>

    </section>
  </div>

<script>
// Hero stasiun: klik foto kecil, foto besar memudar masuk dan teks tentang stasiun muncul di kiri.
// Klik foto yang sama lagi (atau tekan Esc) untuk kembali ke tampilan awal.
(function () {
  var hero = document.getElementById("heroStasiun");
  if (!hero) return;
  var bgs = hero.querySelectorAll(".sh-bg"), teks = hero.querySelectorAll(".sh-teks"), thumbs = hero.querySelectorAll(".sh-thumb");
  function pilih(i) {                       // i = -1 : tampilan awal, 0..3 : stasiun
    [].forEach.call(bgs, function (b, k) { b.classList.toggle("on", k === i + 1); });
    [].forEach.call(teks, function (t, k) { t.classList.toggle("on", k === i + 1); });
    [].forEach.call(thumbs, function (t, k) { t.classList.toggle("aktif", k === i); t.setAttribute("aria-pressed", k === i); });
  }
  [].forEach.call(thumbs, function (t, k) {
    t.addEventListener("click", function () { pilih(t.classList.contains("aktif") ? -1 : k); });
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") pilih(-1); });
})();
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>