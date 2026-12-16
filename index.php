<?php
session_start();

// ============ PENGATURAN TINGKAT MEMBER (ubah angka "min" sesuai kebutuhan) ============
// min = jumlah pemesanan berhasil yang dibutuhkan untuk masuk ke tingkat itu
$TIER = [
    ["kode" => "beginner", "nama" => "Beginner", "ikon" => "🌱", "min" => 0],
    ["kode" => "silver",   "nama" => "Silver",   "ikon" => "🥈", "min" => 20],
    ["kode" => "gold",     "nama" => "Gold",     "ikon" => "🥇", "min" => 50],
];
// =======================================================================================

// ============ ARTIKEL PILIHAN: berita KAI (ringkasan sendiri, klik untuk baca sumbernya) ============
// Untuk menambah artikel: [judul, ringkasan, sumber dan tanggal, link]
$ARTIKEL = [
    ["Empat Hari Jelang Nataru, KAI Catat 1,56 Juta Tiket Terjual, Masih Ada 2 Juta Kursi Tersedia", "Masyarakat yang berencana bepergian menggunakan kereta api pada libur Natal 2026 dan Tahun Baru 2027 (Nataru) masih memiliki banyak pilihan jadwal keberangkatan", "ArtikelKAI, 13 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/empat-hari-jelang-nataru-kai-catat-156-juta-tiket-terjual-masih-ada-2-juta-kursi-tersedia"],
    ["Whoosh Layani Lebih dari 1 Juta Pelanggan Mancanegara, Jumlah Penumpang Terus Tumbuh", "Kereta Cepat Whoosh semakin menarik minat masyarakat, termasuk pelanggan dari berbagai negara.", "ArtikelKAI, 13 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/whoosh-layani-lebih-dari-1-juta-pelanggan-mancanegara-jumlah-penumpang-terus-tumbuh"],
    ["KAI dan Krakatau Steel Perkuat Sinergi, Kembangkan Material Kereta dan Integrasi Logistik Nasional", "PT Kereta Api Indonesia (Persero) (KAI) dan PT Krakatau Steel (Persero) Tbk memperkuat sinergi antara industri perkeretaapian dan industri baja melalui kerja sama strategis dalam penyediaan serta pengembangan material perkeretaapian dan bisnis terintegrasi.", "ArtikelKAI, 12 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/kai-dan-krakatau-steel-perkuat-sinergi-kembangkan-material-kereta-dan-integrasi-logistik-nasional"],
    ["Mau Liburan Nataru Naik Kereta? KAI Tambah Hampir 400 Ribu Kursi, Total Kapasitas Capai 3,62 Juta", "Rencana liburan Natal 2026 dan Tahun Baru 2027 (Nataru) kini punya lebih banyak pilihan perjalanan dengan kereta api. PT Kereta Api Indonesia (Persero) (KAI) menambah kapasitas angkut sebanyak 397.806 tempat duduk atau 12,34 persen.", "ArtikelKAI, 10 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/mau-liburan-nataru-naik-kereta-kai-tambah-hampir-400-ribu-kursi-total-kapasitas-capai-362-juta"],
];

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

require "koneksi.php";
require_once __DIR__ . "/dompet.php";

$login = isset($_SESSION["user_id"]);
$u = ["nama" => "", "email" => "", "no_hp" => ""];
if ($login) {
    // Data user untuk halaman Akun
    $q = $pdo->prepare("SELECT nama, email, no_hp FROM users WHERE id = ?");
    $q->execute([$_SESSION["user_id"]]);
    $u = $q->fetch(PDO::FETCH_ASSOC);
    if (!$u) { header("Location: logout.php"); exit; }
}

$nama  = $u["nama"];
list($saldo, $poin) = $login ? dompet_ambil($pdo, (int)$_SESSION["user_id"]) : [0, 0];   // saldo ArrivoPay + poin
$jam   = (int)date("H");
$salam = $jam < 11 ? "Selamat Pagi" : ($jam < 15 ? "Selamat Siang" : ($jam < 19 ? "Selamat Sore" : "Selamat Malam"));
// ---------- Proses form: pesan tiket & batalkan tiket ----------
$flash = null; $panelAwal = "beranda"; $old = [];
$panelBoleh = ["beranda", "kereta", "tiket", "promo", "riwayat", "akun", "artikel"];
if (in_array($_GET["panel"] ?? "", $panelBoleh, true)) $panelAwal = $_GET["panel"];
// Isian tiket yang dibuat sebelum login dikembalikan setelah login
if ($login && isset($_SESSION["draft"])) {
    $old = $_SESSION["draft"]; $panelAwal = "kereta";
    $flash = ["sukses", "Kamu sudah masuk. Periksa pesananmu, lalu tekan Pesan Tiket."];
    unset($_SESSION["draft"]);
}
if (isset($_SESSION["flash"])) {
    $flash = $_SESSION["flash"];
    $panelAwal = $_SESSION["panel"] ?? "beranda";
    unset($_SESSION["flash"], $_SESSION["panel"]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if (!$login) {
        // Tamu menekan Pesan Tiket: simpan isian, lalu ke halaman login
        if ($aksi === "pesan") $_SESSION["draft"] = $_POST;
        header("Location: login.php?perlu=1"); exit;

    } elseif ($aksi === "pesan") {
        $old = $_POST; $panelAwal = "kereta";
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
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?, ?, ?, ?)")
                    ->execute([$_SESSION["user_id"], $kode, $asal, $tujuan, $kelas, $jml, $tgl, $total, $pNama, $pHp, $pEmail,
                               json_encode($daftar, JSON_UNESCAPED_UNICODE)]);
            } catch (PDOException $e) {
                $err = "Pemesanan gagal disimpan. Pastikan tabel pemesanan sudah diperbarui (jalankan pembayaran_update.sql).";
            }
        }

        if ($err === "") {
            header("Location: bayar.php?kode=" . urlencode($kode) . "&auto=1"); exit;   // lanjut ke pembayaran
        }
        $flash = ["error", $err];

    } elseif ($aksi === "batal") {
        try {
            $st = $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'berhasil' AND tanggal_berangkat >= CURDATE()");
            $st->execute([(int)($_POST["id"] ?? 0), $_SESSION["user_id"]]);
            if ($st->rowCount() === 1) poin_cabut_pemesanan($pdo, (int)$_POST["id"], (int)$_SESSION["user_id"]);   // poin tiket ikut ditarik
            $_SESSION["flash"] = ["sukses", "Pemesanan berhasil dibatalkan."];
        } catch (PDOException $e) {
            $_SESSION["flash"] = ["error", "Gagal membatalkan pemesanan."];
        }
        $_SESSION["panel"] = "tiket";
        header("Location: index.php"); exit;
    }
}

// Hitung pemesanan berhasil + ambil riwayat (aman kalau tabel pemesanan belum dibuat)
$jumlah = 0;
$riwayat = [];
if ($login) {
try {
    $c = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE user_id = ? AND status = 'berhasil'");
    $c->execute([$_SESSION["user_id"]]);
    $jumlah = (int)$c->fetchColumn();

    $r = $pdo->prepare("SELECT id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total, status FROM pemesanan WHERE user_id = ? ORDER BY dibuat_pada DESC LIMIT 50");
    $r->execute([$_SESSION["user_id"]]);
    $riwayat = $r->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { /* tabel belum ada: dianggap 0 pemesanan */ }
}

// Tiket aktif = berhasil & belum lewat tanggal berangkat (urut paling dekat)
// Riwayat top up dan poin (kosong saja kalau tabelnya belum dibuat)
$riwayatTopup = []; $riwayatPoin = [];
if ($login) {
    try {
        $t = $pdo->prepare("SELECT kode, total, status, dibuat_pada FROM topup WHERE user_id = ? ORDER BY dibuat_pada DESC LIMIT 20");
        $t->execute([$_SESSION["user_id"]]);
        $riwayatTopup = $t->fetchAll(PDO::FETCH_ASSOC);
        $t = $pdo->prepare("SELECT poin, keterangan, dibuat_pada FROM poin_log WHERE user_id = ? ORDER BY id DESC LIMIT 20");
        $t->execute([$_SESSION["user_id"]]);
        $riwayatPoin = $t->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { }
}

$tiket = array_values(array_filter($riwayat, function ($x) {
    return $x["status"] === "berhasil" && $x["tanggal_berangkat"] >= date("Y-m-d");
}));
usort($tiket, function ($a, $b) { return strcmp($a["tanggal_berangkat"], $b["tanggal_berangkat"]); });

// Tentukan tingkat sekarang & tingkat berikutnya
$tier = $TIER[0]; $berikut = null;
foreach ($TIER as $i => $t) {
    if ($jumlah >= $t["min"]) { $tier = $t; $berikut = $TIER[$i + 1] ?? null; }
}
$persen = 100; $sisa = 0;
if ($berikut) {
    $rentang = $berikut["min"] - $tier["min"];
    $persen  = (int)min(100, floor(($jumlah - $tier["min"]) / $rentang * 100));
    $sisa    = $berikut["min"] - $jumlah;
}

$h = function ($s) { return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8"); };
if ($panelAwal === "beranda") { require "beranda.php"; exit; }
if ($panelAwal === "riwayat") { header("Location: riwayat.php"); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda - Arrivo</title>
<style>
  :root{--biru:#2563eb;--tua:#0b3d91;--oranye:#e8590c;--abu:#667085;--bg:#f5f6fb}
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#e4e7f0;color:#101828}
  .app{background:var(--bg);min-height:100vh;padding-bottom:90px}
  a{text-decoration:none;color:inherit}
  .hide{display:none}

  /* Header */
  .head{background:linear-gradient(150deg,#0b3d91,#2563eb 55%,#7c3aed);color:#fff;padding:20px 16px 88px;display:flex;align-items:center;gap:12px}
  .logo{width:46px;height:46px;border-radius:12px;background:#fff;padding:4px;object-fit:contain;flex:none}
  .sapa{flex:1;min-width:0}
  .sapa small{opacity:.85;font-size:13px}
  .sapa b{display:block;font-size:16px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .bulat{width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:17px;flex:none}

  /* Kartu saldo */
  .dompet{background:#fff;margin:-68px 14px 0;border-radius:18px;box-shadow:0 4px 18px rgba(16,24,40,.12);overflow:hidden}
  .atas{display:flex;align-items:center;padding:16px 14px}
  .saldo{flex:1.1;border-right:1px solid #eaecf0}
  .saldo span{font-size:13px;font-weight:700;color:var(--oranye)}
  .saldo strong{display:block;font-size:20px;margin-top:4px}
  .mini{flex:1.6;display:flex;justify-content:space-around}
  .mini a{text-align:center;font-size:12px;color:#344054;font-weight:700}
  .mini i,.nav i,.layanan i{font-style:normal}
  .mini i{display:block;font-size:22px;margin-bottom:4px}
  .bawah{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-top:1px solid #eaecf0;font-size:13px;color:var(--abu)}
  .premium{background:#fff4cc;color:#a16207;font-weight:700;padding:8px 16px;border-radius:20px}

  /* Layanan */
  .layanan{display:grid;grid-template-columns:repeat(5,1fr);gap:14px 4px;padding:20px 10px 4px;text-align:center;font-size:12px}
  .layanan.empat{grid-template-columns:repeat(4,1fr);padding-top:10px}
  .layanan i{display:flex;width:56px;height:56px;margin:0 auto 6px;border-radius:50%;align-items:center;justify-content:center;font-size:24px;color:#fff}
  .layanan .l2 i{background:#e8f0ff;color:var(--biru)}
  .c1{background:linear-gradient(135deg,#1d4ed8,#6366f1)}.c2{background:linear-gradient(135deg,#f97316,#fbbf24)}
  .c3{background:linear-gradient(135deg,#dc2626,#f97316)}.c4{background:linear-gradient(135deg,#c026d3,#e879f9)}
  .c5{background:linear-gradient(135deg,#0ea5e9,#38bdf8)}

  /* Banner */
  .banner{margin:18px 14px 0;border-radius:16px;padding:18px;color:#fff;background:linear-gradient(120deg,#2563eb,#7c3aed 60%,#ec4899)}
  .banner h3{font-size:19px}
  .banner em{font-style:normal;font-size:11px;background:#fff;color:#be123c;padding:2px 8px;border-radius:6px;margin-left:6px;vertical-align:middle}
  .banner p{font-size:13px;margin:6px 0 12px;max-width:270px}
  .banner a{display:inline-block;background:#fff;color:var(--biru);font-weight:700;font-size:14px;padding:10px 26px;border-radius:10px}
  .iklan{margin:14px 14px 0;border-radius:16px;min-height:120px;background:linear-gradient(120deg,#fef3c7,#fde68a);display:flex;align-items:center;justify-content:space-between;padding:0 22px;border:1px solid #e5e7eb}
  .iklan b{font-size:34px;color:var(--tua)}.iklan span{font-size:15px;font-weight:700;color:#b45309;text-align:right}

  /* Seksi geser */
  .seksi{display:flex;justify-content:space-between;align-items:center;margin:26px 14px 12px}
  .seksi h2{font-size:19px}
  .seksi a{border:1.5px solid var(--biru);color:var(--biru);font-weight:700;font-size:13px;padding:8px 16px;border-radius:12px}
  .geser{display:flex;gap:12px;overflow-x:auto;padding:0 14px;scroll-snap-type:x mandatory}
  .geser::-webkit-scrollbar{display:none}
  .kartu{flex:0 0 78%;scroll-snap-align:start}
  .gbr{height:105px;border-radius:14px;margin-bottom:8px}
  .kartu p{font-size:13px;font-weight:700;line-height:1.4}
  .g1{background:linear-gradient(120deg,#064e3b,#16a34a)}.g2{background:linear-gradient(120deg,#1e1b4b,#4338ca)}
  .g3{background:linear-gradient(120deg,#0f766e,#14b8a6)}.g4{background:linear-gradient(120deg,#9a3412,#f97316)}

  /* Halaman lain */
  .judul{background:#fff;padding:18px 16px;font-size:18px;font-weight:700;box-shadow:0 1px 6px rgba(16,24,40,.06)}
  .isi{padding:16px 14px}
  .kosong{text-align:center;color:var(--abu);padding:60px 20px;font-size:14px}
  .kosong i{display:block;font-style:normal;font-size:46px;margin-bottom:10px}
  .profil{background:#fff;border-radius:16px;padding:18px;box-shadow:0 2px 10px rgba(16,24,40,.06)}
  .avatar{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-size:26px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 10px}
  .profil h3{text-align:center;font-size:18px;margin-bottom:14px}
  .baris{display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid #eaecf0;font-size:14px}
  .baris span{color:var(--abu)}.baris b{text-align:right;word-break:break-all}
  .keluar{display:block;text-align:center;margin-top:16px;background:#fff1f0;color:#c92a2a;border:1px solid #ffc9c9;font-weight:700;padding:13px;border-radius:12px}

  /* Navigasi bawah */
  .nav{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;background:#fff;display:flex;justify-content:space-around;padding:10px 0 14px;box-shadow:0 -2px 12px rgba(16,24,40,.1)}
  .nav button{background:none;border:0;text-align:center;font:inherit;font-size:12px;color:var(--abu);cursor:pointer}
  .nav i{display:block;font-size:22px;margin-bottom:2px}
  .nav button.on{color:var(--biru);font-weight:700}

  .premium{display:inline-block}
  .premium.t-beginner{background:#e0f2fe;color:#0369a1}
  .premium.t-silver{background:#e2e8f0;color:#475569}

  /* Tingkat member (halaman Riwayat) */
  .back{display:inline-block;margin-right:8px;font-size:22px;vertical-align:-2px;color:var(--biru);cursor:pointer}
  .tier{border-radius:18px;padding:20px;box-shadow:0 4px 16px rgba(16,24,40,.12)}
  .tier.t-beginner{background:linear-gradient(135deg,#0ea5e9,#2563eb);color:#fff}
  .tier.t-silver{background:linear-gradient(135deg,#94a3b8,#e2e8f0);color:#1e293b}
  .tier.t-gold{background:linear-gradient(135deg,#f59e0b,#fde68a);color:#78350f}
  .tier small{font-size:13px;opacity:.85}
  .tier h3{font-size:26px;margin:4px 0 2px}
  .tier .jml{font-size:14px;margin-bottom:14px}
  .bar{height:10px;border-radius:6px;background:rgba(255,255,255,.45);overflow:hidden}
  .bar div{height:100%;border-radius:6px;background:currentColor;opacity:.85}
  .tier .ket{font-size:13px;margin-top:8px}
  .subjudul{font-size:17px;margin:24px 0 12px}
  .trx{background:#fff;border-radius:14px;padding:14px;margin-bottom:10px;box-shadow:0 2px 8px rgba(16,24,40,.06);display:flex;justify-content:space-between;gap:10px;align-items:center}
  .trx b{display:block;font-size:14px}.trx small{color:var(--abu);font-size:12px}
  .trx .kanan{text-align:right;font-weight:700;font-size:14px}
  .stat{display:inline-block;font-size:11px;padding:3px 8px;border-radius:10px;margin-top:4px}
  .stat.berhasil{background:#ebfbee;color:#2b8a3e}.stat.dibatalkan{background:#fff1f0;color:#c92a2a}
  .stat.menunggu{background:#fff4cc;color:#a16207}.stat.kedaluwarsa{background:#f1f3f5;color:#667085}
  .alert{border-radius:12px;padding:12px 14px;font-size:14px;margin-bottom:14px}
  .alert.error{background:#fff1f0;color:#c92a2a;border:1px solid #ffc9c9}
  .alert.sukses{background:#ebfbee;color:#2b8a3e;border:1px solid #b2f2bb}
  .kf{background:#fff;border-radius:16px;padding:16px;margin-bottom:14px;box-shadow:0 2px 10px rgba(16,24,40,.06)}
  .kf h3{font-size:16px}
  .kf label{display:block;font-size:13px;font-weight:600;margin:12px 0 6px}
  .kf input,.kf select{width:100%;padding:12px 14px;border:1px solid #d0d5dd;border-radius:10px;font-size:15px;background:#fff;font-family:inherit}
  .kf input:focus,.kf select:focus{outline:none;border-color:var(--oranye);box-shadow:0 0 0 3px rgba(232,89,12,.15)}
  .dua{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .pnp{border-top:1px dashed #d0d5dd;margin-top:14px;padding-top:12px}.pnp:first-child{border-top:0;margin-top:0;padding-top:0}
  .totalbar{display:flex;justify-content:space-between;align-items:center;background:#fff;border-radius:16px;padding:16px;margin-bottom:14px;box-shadow:0 2px 10px rgba(16,24,40,.06);font-size:14px}
  .totalbar b{font-size:22px;color:var(--oranye)}
  .btnpesan{width:100%;border:0;border-radius:12px;background:var(--oranye);color:#fff;font-size:16px;font-weight:700;padding:15px;cursor:pointer}
  .btnpesan:hover{background:#d24e08}
  .tiket{background:#fff;border-radius:16px;margin-bottom:14px;box-shadow:0 2px 12px rgba(16,24,40,.08);overflow:hidden}
  .t-kepala{display:flex;justify-content:space-between;padding:12px 16px;background:linear-gradient(120deg,#0b3d91,#2563eb);color:#fff;font-size:13px}
  .t-kepala b{letter-spacing:1px}
  .t-rute{display:flex;align-items:center;justify-content:space-between;padding:16px;gap:8px}
  .t-rute small{color:var(--abu);font-size:12px;display:block}.t-rute b{font-size:16px}
  .t-rute .kn{text-align:right}
  .t-info{display:flex;justify-content:space-between;padding:12px 16px;border-top:2px dashed #e4e7ec;font-size:12px;color:var(--abu)}
  .t-info b{display:block;font-size:14px;color:#101828;margin-top:2px}
  .t-aksi{padding:0 16px 14px}
  .batal{width:100%;background:#fff1f0;color:#c92a2a;border:1px solid #ffc9c9;border-radius:10px;padding:10px;font-weight:700;cursor:pointer;font-family:inherit}
  .tombol{display:inline-block;margin-top:14px;background:var(--oranye);color:#fff;font-weight:700;padding:12px 24px;border-radius:12px;border:0;cursor:pointer;font-family:inherit;font-size:15px}
  @media(max-width:520px){.dua{grid-template-columns:1fr}}
  .brand{display:none}
  #p-promo .kartu{margin-bottom:18px}

  /* ============ LAYAR LEBAR (laptop / desktop) ============ */
  @media(min-width:900px){
    .app{margin-left:230px;padding-bottom:50px}
    .nav{top:0;bottom:auto;left:0;transform:none;width:230px;height:100vh;flex-direction:column;justify-content:flex-start;gap:6px;padding:22px 14px;box-shadow:2px 0 14px rgba(16,24,40,.08)}
    .brand{display:flex;align-items:center;gap:10px;padding:4px 8px 22px;font-size:22px;font-weight:700;color:var(--tua)}
    .brand img{width:46px;height:46px;object-fit:contain}
    .nav button{display:flex;align-items:center;gap:12px;font-size:15px;padding:13px 14px;border-radius:12px;text-align:left}
    .nav button:hover{background:#f2f4f7}
    .nav button.on{background:#e8f0ff}
    .nav i{margin:0;font-size:22px}

    .head{padding:34px max(24px,calc((100% - 1100px)/2)) 110px}
    .logo{width:56px;height:56px}
    .sapa small{font-size:14px}.sapa b{font-size:22px}
    .judul{padding:24px max(24px,calc((100% - 1100px)/2));font-size:22px}
    .app section>*:not(.head):not(.judul){width:min(1100px,calc(100% - 48px));margin-left:auto;margin-right:auto}

    .dompet{margin-top:-80px}
    .atas{padding:24px 28px}.bawah{padding:14px 28px}
    .saldo strong{font-size:28px}
    .mini i{font-size:28px}.mini a{font-size:14px}

    .lw{display:grid;grid-template-columns:repeat(9,1fr);gap:18px 4px;padding:28px 0 4px}
    .lw .layanan{display:contents}
    .layanan{font-size:13px}
    .layanan i{width:64px;height:64px;font-size:28px}

    .duo{display:grid;grid-template-columns:1.5fr 1fr;gap:20px;margin-top:30px}
    .duo .banner,.duo .iklan{margin:0}
    .banner{padding:30px}.banner h3{font-size:24px}.banner p{font-size:15px;max-width:380px}
    .iklan b{font-size:44px}.iklan span{font-size:17px}

    .seksi{margin-top:34px;margin-bottom:16px}.seksi h2{font-size:22px}
    .geser{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;overflow:visible;padding:0}
    .gbr{height:150px}
    .kartu p{font-size:14px}

    #p-promo .isi{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;padding:28px 0}
    #p-promo .kartu{margin-bottom:0}
    #p-kereta .isi,#p-tiket .isi{width:min(760px,calc(100% - 48px));padding:28px 0}
    #p-riwayat .isi{width:min(760px,calc(100% - 48px));padding:28px 0}
    #p-akun .isi{width:min(560px,calc(100% - 48px));padding:28px 0}
  }

  .masuk-atas{display:inline-block;border:0;border-radius:20px;background:#fff;color:var(--tua);font:inherit;font-weight:700;font-size:14px;padding:10px 20px;cursor:pointer;flex:none}
  .sumber{display:block;color:var(--abu);font-size:12px;margin-top:4px}
  .artikel{display:block}.artikel p{font-size:14px;margin-top:6px}
  @media(min-width:900px){#p-artikel .isi{width:min(760px,calc(100% - 48px));padding:28px 0}}
</style>
</head>
<body>
<div class="app">

  <!-- ================= BERANDA ================= -->
  <section id="p-beranda">
    <div class="head">
      <img src="img/logo.png" alt="Arrivo" class="logo">
      <div class="sapa"><small><?= $salam ?></small><b><?= $login ? $h(strtoupper($nama)) : "Selamat datang di Arrivo" ?></b></div>
      <?php if ($login): ?>
        <div class="bulat">🛒</div><div class="bulat">✉️</div>
      <?php else: ?>
        <a href="login.php" class="masuk-atas">Masuk</a>
      <?php endif; ?>
    </div>

    <div class="dompet">
      <div class="atas">
        <div class="saldo"><span>ArrivoPay</span><strong><a href="topup.php"><?= $h(fmt_rp($saldo)) ?> &rsaquo;</a></strong></div>
        <div class="mini">
          <a href="#"><i>📷</i>Scan</a>
          <a href="topup.php"><i>➕</i>Top Up</a>
          <a href="#" onclick="buka('riwayat');return false"><i>🕘</i>Riwayat</a>
        </div>
      </div>
      <div class="bawah"><span>🪙 <a href="tukar_poin.php"><b><?= number_format($poin, 0, ",", ".") ?></b> Poin &rsaquo;</a></span><?php if ($login): ?><a href="#" class="premium t-<?= $tier["kode"] ?>" onclick="buka('riwayat');return false"><?= $tier["ikon"] ?> <?= $h($tier["nama"]) ?> &rsaquo;</a><?php else: ?><a href="login.php" class="premium t-beginner">Masuk / Daftar &rsaquo;</a><?php endif; ?></div>
    </div>

    <div class="lw">
    <div class="layanan">
      <a href="#" onclick="buka('kereta');return false"><i class="c1">🚆</i>Antar Kota</a>
      <a href="#"><i class="c2">🚊</i>Lokal</a>
      <a href="#"><i class="c3">🚇</i>Komuter</a>
      <a href="#"><i class="c4">🚈</i>LRT</a>
      <a href="#"><i class="c5">✈️</i>Bandara</a>
    </div>
    <div class="layanan empat">
      <a class="l2" href="#"><i>🏠</i>Hotel</a>
      <a class="l2" href="#"><i>🚗</i>Taksi</a>
      <a class="l2" href="#"><i>💳</i>Kartu Multi Trip</a>
      <a class="l2" href="#"><i>▦</i>Lebih Banyak</a>
    </div>
    </div>

    <div class="duo">
    <div class="banner">
      <h3>Live Tracking <em>Baru ✦</em></h3>
      <p>Lihat lokasi dan status perjalanan kereta kamu secara real-time.</p>
      <a href="#">Buka Live Tracking</a>
    </div>
    <div class="iklan"><b>Arrivo</b><span>PESAN MUDAH,<br>TIBA TEPAT WAKTU</span></div>
    </div>

    <div class="seksi"><h2>Promo Terbaru</h2><a href="#" onclick="buka('promo');return false">Lihat Semua</a></div>
    <div class="geser">
      <div class="kartu"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></div>
      <div class="kartu"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></div>
      <div class="kartu"><div class="gbr g3"></div><p>PROMO AKHIR TAHUN, TIKET MULAI 99 RIBU</p></div>
      <div class="kartu"><div class="gbr g4"></div><p>CASHBACK ARRIVOPAY 15%</p></div>
    </div>

    <div class="seksi"><h2>Artikel Pilihan</h2><a href="#" onclick="buka('artikel');return false">Lihat Semua</a></div>
    <div class="geser">
      <?php foreach ($ARTIKEL as $i => $a): ?>
        <a class="kartu" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener">
          <div class="gbr g<?= $i % 4 + 1 ?>"></div><p><?= $h($a[0]) ?></p><small class="sumber"><?= $h($a[2]) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ================= KERETA (PESAN TIKET) ================= -->
  <section id="p-kereta" class="hide">
    <div class="judul"><span class="back" onclick="buka('beranda')">&lsaquo;</span>Pesan Tiket Antar Kota</div>
    <div class="isi">
      <?php if ($flash && $panelAwal === "kereta"): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <form method="POST" id="fPesan" autocomplete="off">
        <input type="hidden" name="aksi" value="pesan">

        <div class="kf">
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

        <div class="kf">
          <h3>Data pemesan</h3>
          <label>Nama lengkap</label>
          <input type="text" name="nama_pemesan" value="<?= $h($old["nama_pemesan"] ?? $nama) ?>" required>
          <label>No. HP</label>
          <input type="tel" name="no_hp" placeholder="08xxxxxxxxxx" value="<?= $h($old["no_hp"] ?? $u["no_hp"]) ?>" required>
          <label>Email</label>
          <input type="email" name="email" value="<?= $h($old["email"] ?? $u["email"]) ?>" required>
        </div>

        <div class="kf">
          <h3>Data penumpang</h3>
          <div id="boxP"></div>
        </div>

        <div class="totalbar"><span>Estimasi total</span><b id="tot">Rp0</b></div>
        <button class="btnpesan">Lanjut ke Pembayaran</button>
      </form>
    </div>
  </section>

  <!-- ================= TIKET SAYA ================= -->
  <section id="p-tiket" class="hide">
    <div class="judul">Tiket Saya</div>
    <div class="isi">
      <?php if ($flash && $panelAwal === "tiket"): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <?php if (!$login): ?>
        <div class="kosong" style="padding:40px 10px"><i>🎫</i>Masuk untuk melihat tiketmu.<br><a href="login.php" class="tombol">Masuk / Daftar</a></div>
      <?php elseif (!$tiket): ?>
        <div class="kosong" style="padding:40px 10px"><i>🎫</i>Belum ada tiket aktif.<br><a href="#" class="tombol" onclick="buka('kereta');return false">Pesan Tiket</a></div>
      <?php else: foreach ($tiket as $x): ?>
        <div class="tiket">
          <div class="t-kepala"><span><?= $h($x["kelas"] ?? "Antar Kota") ?></span><b><?= $h($x["kode"]) ?></b></div>
          <div class="t-rute">
            <div><small>Asal</small><b><?= $h($x["asal"]) ?></b></div>
            <div style="font-size:22px">🚆</div>
            <div class="kn"><small>Tujuan</small><b><?= $h($x["tujuan"]) ?></b></div>
          </div>
          <div class="t-info">
            <div>Berangkat<b><?= $h(date("d M Y", strtotime($x["tanggal_berangkat"]))) ?></b></div>
            <div>Penumpang<b><?= (int)$x["jumlah_penumpang"] ?> orang</b></div>
            <div style="text-align:right">Total<b>Rp<?= number_format((int)$x["total"], 0, ",", ".") ?></b></div>
          </div>
          <form method="POST" class="t-aksi" onsubmit="return confirm('Batalkan pemesanan ini?')">
            <input type="hidden" name="aksi" value="batal">
            <input type="hidden" name="id" value="<?= (int)$x["id"] ?>">
            <button class="batal">Batalkan Pemesanan</button>
          </form>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </section>

  <!-- ================= ARTIKEL ================= -->
  <section id="p-artikel" class="hide">
    <div class="judul"><span class="back" onclick="buka('beranda')">&lsaquo;</span>Artikel Pilihan</div>
    <div class="isi">
      <?php foreach ($ARTIKEL as $a): ?>
        <a class="kf artikel" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener">
          <h3><?= $h($a[0]) ?></h3><p><?= $h($a[1]) ?></p><small class="sumber"><?= $h($a[2]) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ================= PROMO ================= -->
  <section id="p-promo" class="hide">
    <div class="judul">Promo</div>
    <div class="isi">
      <div class="kartu"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></div>
      <div class="kartu"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></div>
      <div class="kartu"><div class="gbr g3"></div><p>PROMO AKHIR TAHUN, TIKET MULAI 99 RIBU</p></div>
    </div>
  </section>

  <!-- ================= RIWAYAT ================= -->
  <section id="p-riwayat" class="hide">
    <div class="judul"><span class="back" onclick="buka('beranda')">&lsaquo;</span>Riwayat</div>
    <div class="isi">
      <?php if (!$login): ?>
        <div class="kosong" style="padding:40px 10px"><i>🧾</i>Masuk untuk melihat riwayat dan tingkat member.<br><a href="login.php" class="tombol">Masuk / Daftar</a></div>
      <?php else: ?>
      <div class="tier t-<?= $tier["kode"] ?>">
        <small>Tingkat member kamu</small>
        <h3><?= $tier["ikon"] ?> <?= $h($tier["nama"]) ?></h3>
        <div class="jml"><?= $jumlah ?> pemesanan berhasil &middot; 🪙 <?= number_format($poin, 0, ",", ".") ?> poin</div>
        <div class="bar"><div style="width:<?= $persen ?>%"></div></div>
        <div class="ket">
          <?php if ($berikut): ?>
            <?= $sisa ?> pemesanan lagi untuk naik ke <?= $berikut["ikon"] ?> <b><?= $h($berikut["nama"]) ?></b> (<?= $jumlah ?>/<?= $berikut["min"] ?>)
          <?php else: ?>
            Kamu sudah di tingkat tertinggi 🎉
          <?php endif; ?>
        </div>
      </div>

      <h2 class="subjudul">Riwayat Pemesanan</h2>
      <?php if (!$riwayat): ?>
        <div class="kosong" style="padding:30px 10px"><i>🧾</i>Belum ada pemesanan.</div>
      <?php else: foreach ($riwayat as $x): ?>
        <div class="trx">
          <div>
            <b><?= $h($x["asal"]) ?> &rarr; <?= $h($x["tujuan"]) ?></b>
            <small><?= $h($x["kode"]) ?> &middot; <?= $h(date("d M Y", strtotime($x["tanggal_berangkat"]))) ?><?= $x["kelas"] ? " &middot; " . $h($x["kelas"]) . " &middot; " . (int)$x["jumlah_penumpang"] . " org" : "" ?></small>
          </div>
          <div class="kanan">Rp<?= number_format((int)$x["total"], 0, ",", ".") ?><br><span class="stat <?= $h($x["status"]) ?>"><?= $h(ucfirst($x["status"])) ?></span></div>
        </div>
      <?php endforeach; endif; ?>

      <h2 class="subjudul">Riwayat Top Up</h2>
      <?php if (!$riwayatTopup): ?>
        <div class="kosong" style="padding:30px 10px"><i>💳</i>Belum ada top up.<br><a href="topup.php" class="tombol">Top Up Sekarang</a></div>
      <?php else: foreach ($riwayatTopup as $x): ?>
        <div class="trx">
          <div><b>Top up ArrivoPay</b><small><?= $h($x["kode"]) ?> &middot; <?= $h(date("d M Y, H:i", strtotime($x["dibuat_pada"]))) ?></small></div>
          <div class="kanan"><?= $h(fmt_rp((int)$x["total"])) ?><br><span class="stat <?= $h($x["status"]) ?>"><?= $h(ucfirst($x["status"])) ?></span></div>
        </div>
      <?php endforeach; endif; ?>

      <h2 class="subjudul">Riwayat Poin</h2>
      <?php if (!$riwayatPoin): ?>
        <div class="kosong" style="padding:30px 10px"><i>🪙</i>Belum ada poin. Top up atau pesan tiket untuk mulai mengumpulkan.</div>
      <?php else: foreach ($riwayatPoin as $x): ?>
        <div class="trx">
          <div><b><?= $h($x["keterangan"]) ?></b><small><?= $h(date("d M Y, H:i", strtotime($x["dibuat_pada"]))) ?></small></div>
          <div class="kanan" style="color:<?= (int)$x["poin"] >= 0 ? "#2b8a3e" : "#c92a2a" ?>"><?= (int)$x["poin"] >= 0 ? "+" : "" ?><?= (int)$x["poin"] ?> poin</div>
        </div>
      <?php endforeach; endif; ?>
      <?php endif; ?>
    </div>
  </section>

  <!-- ================= AKUN ================= -->
  <section id="p-akun" class="hide">
    <div class="judul">Akun</div>
    <div class="isi">
      <?php if ($login): ?>
      <div class="profil">
        <div class="avatar"><?= $h(strtoupper(mb_substr($nama, 0, 1))) ?></div>
        <h3><?= $h($nama) ?></h3>
        <div class="baris"><span>Email</span><b><?= $h($u["email"]) ?></b></div>
        <div class="baris"><span>No. HP</span><b><?= $h($u["no_hp"]) ?></b></div>
      </div>
      <a class="keluar" href="logout.php">Keluar</a>
      <?php endif; ?>
    </div>
  </section>

  <nav class="nav">
    <div class="brand"><img src="img/logo.png" alt="">Arrivo</div>
    <button class="on" data-p="beranda"><i>🏠</i>Beranda</button>
    <button data-p="kereta"><i>🚆</i>Kereta</button>
    <button data-p="tiket"><i>🎫</i>Tiket Saya</button>
    <button data-p="promo"><i>🏷️</i>Promo</button>
    <button data-p="akun"><i>👤</i>Akun</button>
  </nav>
</div>

<script>
var tombol = document.querySelectorAll(".nav button");
var LOGIN = <?= json_encode($login) ?>;
function buka(p) {
  if (p === "kereta" || p === "tiket" || p === "promo") { location.href = p + ".php"; return; }
  if (p === "beranda") { location.href = "beranda.php"; return; }
  if (p === "akun" && LOGIN) { location.href = "akun.php"; return; }
  // Tamu yang membuka Akun diarahkan ke halaman login
  if (p === "akun" && !LOGIN) { location.href = "login.php"; return; }
  document.querySelectorAll("section").forEach(function (s) { s.classList.toggle("hide", s.id !== "p-" + p); });
  tombol.forEach(function (b) { b.classList.toggle("on", b.dataset.p === p); });
  window.scrollTo(0, 0);
}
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
buka(<?= json_encode($panelAwal) ?>);

tombol.forEach(function (b) { b.addEventListener("click", function () { buka(b.dataset.p); }); });
</script>
</body>
</html>