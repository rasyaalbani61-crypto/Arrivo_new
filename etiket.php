<?php
// E-ticket: hanya tampil untuk pesanan milik sendiri yang sudah lunas.
require __DIR__ . "/auth.php";
wajib_login();
require __DIR__ . "/koneksi.php";

$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
$q = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ? AND user_id = ? AND status = 'berhasil'");
$q->execute([trim($_GET["kode"] ?? ""), (int)$_SESSION["user_id"]]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) { header("Location: tiket.php"); exit; }

$penumpang = array_column(json_decode($row["penumpang"] ?? "[]", true) ?: [], "nama");
$data = [
    "kode" => $row["kode"], "asal" => $row["asal"], "tujuan" => $row["tujuan"],
    "tanggal" => date("d M Y", strtotime($row["tanggal_berangkat"])),
    "kelas" => $row["kelas"] ?? "Antar Kota",
    "total" => "Rp" . number_format((int)$row["total"], 0, ",", "."),
    "metode" => strtoupper(str_replace("_", " ", $row["metode"] ?? "-")),
    "penumpang" => $penumpang,
];

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);
$login = true;
$judulHalaman = "E-Ticket - Arrivo"; $menuAktif = "tiket";
$sapaKecil = "Pembayaran lunas";
$sapaBesar = "E-Ticket";
include __DIR__ . "/layout_atas.php";
?>
  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <canvas id="tiket" style="width:100%;height:auto;display:block;border-radius:20px;box-shadow:0 10px 30px rgba(20,30,70,.12)"></canvas>
      <button type="button" class="tombol penuh" style="margin-top:16px" id="btnUnduh">Unduh E-Ticket</button>
      <a class="tombol penuh" style="display:block;text-align:center;margin-top:12px" href="tiket.php">Ke Tiket Saya</a>
    </div>
  </div>

<script>
var T = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var c = document.getElementById("tiket"), g = c.getContext("2d");
var L = 1000, P = 660 + T.penumpang.length * 44;
c.width = L; c.height = P;
function tulis(teks, x, y, ukuran, warna, tebal, rata, maks) {
  g.font = (tebal || 500) + " " + ukuran + "px Figtree, Arial, sans-serif";
  g.fillStyle = warna; g.textAlign = rata || "left";
  g.fillText(teks, x, y, maks);
}
function gambar() {
  var navy = "#0f1c3f", abu = "#6b7590";
  g.fillStyle = "#fff"; g.fillRect(0, 0, L, P);
  g.fillStyle = "#ea580c"; g.fillRect(0, 0, L, 130);
  tulis("Arrivo", 50, 82, 48, "#fff", 800);
  tulis(T.kode, L - 50, 82, 36, "#fff", 800, "right");

  // tanda centang lunas
  g.fillStyle = "#16a34a"; g.beginPath(); g.arc(L / 2, 215, 46, 0, 7); g.fill();
  g.strokeStyle = "#fff"; g.lineWidth = 10; g.lineCap = "round"; g.lineJoin = "round";
  g.beginPath(); g.moveTo(L / 2 - 22, 216); g.lineTo(L / 2 - 6, 232); g.lineTo(L / 2 + 24, 200); g.stroke();
  tulis("PEMBAYARAN BERHASIL", L / 2, 305, 28, "#16a34a", 800, "center");

  tulis("Asal", 50, 375, 22, abu);
  tulis(T.asal, 50, 415, 34, navy, 800, "left", 420);
  tulis("Tujuan", L - 50, 375, 22, abu, 500, "right");
  tulis(T.tujuan, L - 50, 415, 34, navy, 800, "right", 420);

  g.strokeStyle = "#d5dbe8"; g.lineWidth = 3; g.setLineDash([12, 10]);
  g.beginPath(); g.moveTo(50, 455); g.lineTo(L - 50, 455); g.stroke(); g.setLineDash([]);

  tulis("Berangkat", 50, 500, 22, abu);      tulis(T.tanggal, 50, 535, 28, navy, 800);
  tulis("Kelas", 400, 500, 22, abu);         tulis(T.kelas, 400, 535, 28, navy, 800);
  tulis("Total · " + T.metode, L - 50, 500, 22, abu, 500, "right");
  tulis(T.total, L - 50, 535, 28, "#ea580c", 800, "right");

  tulis("Penumpang", 50, 605, 22, abu);
  T.penumpang.forEach(function (n, i) { tulis((i + 1) + ". " + n, 50, 648 + i * 44, 28, navy, 800, "left", 900); });
}
gambar();
if (document.fonts) document.fonts.load("800 30px Figtree").then(gambar, gambar);
document.getElementById("btnUnduh").addEventListener("click", function () {
  var a = document.createElement("a");
  a.href = c.toDataURL("image/png");
  a.download = "eticket-" + T.kode + ".png";
  document.body.appendChild(a); a.click(); a.remove();
});
</script>

<?php include __DIR__ . "/layout_bawah.php"; ?>