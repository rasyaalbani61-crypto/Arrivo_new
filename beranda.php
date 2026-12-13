<?php
require __DIR__ . "/auth.php";
wajib_login();   // halaman ini hanya untuk yang sudah login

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
    ["Tiket KAI untuk Nataru terjual 1,56 juta", "Data 13 Desember pukul 07.00: sekitar 43% dari 3,6 juta kursi sudah terjual.", "SINDOnews, 13 Des 2026",
     "https://daerah.sindonews.com/read/1782913/174/h-4-nataru-156-juta-tiket-kereta-api-ludes-jakarta-jogja-rute-paling-favorit-1797153128"],
    ["Diskon 30% kereta ekonomi komersial", "Berlaku untuk perjalanan 22 Desember 2026 sampai 4 Januari 2027.", "Beritasatu, 13 Des 2026",
     "https://beritasatu.com/dki-jakarta/3047985/tiket-kereta-api-nataru-daop-1-jakarta-masih-tersisa-415850-kursi"],
    ["Daop 6 Yogyakarta masih punya kursi Nataru", "Tersedia 245.091 tempat duduk, sebagian besar untuk kereta jarak jauh.", "ANTARA, 13 Des 2026",
     "https://megapolitan.antaranews.com/berita/569311/245091-tiket-kereta-api-daop-6-yogyakarta-masih-tersedia-untuk-periode-libur-nataru"],
    ["KAI Sumut jual 32.726 tiket Nataru", "Angka per 8 Desember untuk berbagai tujuan di Sumatera Utara.", "VIVA Medan, 9 Des 2026",
     "https://medan.viva.co.id/sumut/16094-kai-sumut-catat-32726-tiket-kereta-api-nataru-20262027-ludes-terjual"],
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
$jam   = (int)date("H");
$salam = $jam < 11 ? "Selamat Pagi" : ($jam < 15 ? "Selamat Siang" : ($jam < 19 ? "Selamat Sore" : "Selamat Malam"));
// ---------- Proses form: pesan tiket & batalkan tiket ----------
$flash = null; $panelAwal = "beranda"; $old = [];
$panelBoleh = ["beranda", "kereta", "tiket", "promo", "riwayat", "artikel"];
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
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'berhasil', ?, ?, ?, ?)")
                    ->execute([$_SESSION["user_id"], $kode, $asal, $tujuan, $kelas, $jml, $tgl, $total, $pNama, $pHp, $pEmail,
                               json_encode($daftar, JSON_UNESCAPED_UNICODE)]);
            } catch (PDOException $e) {
                $err = "Pemesanan gagal disimpan. Pastikan tabel pemesanan sudah diperbarui (jalankan pemesanan_update.sql).";
            }
        }

        if ($err === "") {
            $_SESSION["flash"] = ["sukses", "Pemesanan berhasil! Kode pemesanan: $kode"];
            $_SESSION["panel"] = "tiket";
            header("Location: beranda.php"); exit;
        }
        $flash = ["error", $err];

    } elseif ($aksi === "batal") {
        try {
            $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'berhasil' AND tanggal_berangkat >= CURDATE()")
                ->execute([(int)($_POST["id"] ?? 0), $_SESSION["user_id"]]);
            $_SESSION["flash"] = ["sukses", "Pemesanan berhasil dibatalkan."];
        } catch (PDOException $e) {
            $_SESSION["flash"] = ["error", "Gagal membatalkan pemesanan."];
        }
        $_SESSION["panel"] = "tiket";
        header("Location: beranda.php"); exit;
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda - Arrivo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --navy:#0a2260; --biru:#2450e0; --oranye:#ff7a1a; --oranye-tua:#e8590c;
    --tinta:#0f1b3d; --abu:#5f6b85; --bg:#eaf0fb; --putih:#fff;
    --tinggi-bawah:64px; --lebar:min(270px,calc(100vw - 90px));
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html,body{overflow-x:hidden}
  body{font-family:Figtree,system-ui,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--tinta);min-height:100vh}
  a{text-decoration:none;color:inherit}
  :focus-visible{outline:3px solid var(--oranye);outline-offset:3px;border-radius:10px}

  /* ============ SIDEBAR MELAYANG ============ */
  .side{position:fixed;top:16px;left:16px;bottom:16px;width:var(--lebar);z-index:40;
    background:rgba(255,255,255,.92);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);
    border-radius:30px;padding:24px 14px 16px;display:flex;flex-direction:column;
    box-shadow:0 24px 60px rgba(10,34,96,.35);
    transform:translateX(-115%) scale(.96);opacity:0;visibility:hidden;
    transition:transform .5s cubic-bezier(.2,.9,.25,1.12),opacity .3s,visibility 0s .5s}
  .side.buka{transform:none;opacity:1;visibility:visible;
    transition:transform .5s cubic-bezier(.2,.9,.25,1.12),opacity .3s,visibility 0s}
  .side.buka .menu a{animation:geser .45s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--n)*70ms + 160ms)}
  @keyframes geser{from{opacity:0;transform:translateX(-18px)}to{opacity:1;transform:none}}

  /* tombol garis tiga */
  .burger{position:fixed;top:16px;left:16px;z-index:30;width:50px;height:50px;border-radius:16px;border:1px solid rgba(255,255,255,.45);
    background:rgba(10,34,96,.45);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);cursor:pointer;
    display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;transition:background .2s,transform .2s,left .55s cubic-bezier(.2,.9,.25,1)}
  .burger:hover{background:rgba(10,34,96,.75);transform:scale(1.06)}
  .burger i{display:block;width:22px;height:2.5px;border-radius:2px;background:#fff;transition:transform .35s,opacity .2s}
  body.buka .burger{left:calc(var(--lebar) + 48px)}
  body.buka .burger i:nth-child(1){transform:translateY(7.5px) rotate(45deg)}
  body.buka .burger i:nth-child(2){opacity:0}
  body.buka .burger i:nth-child(3){transform:translateY(-7.5px) rotate(-45deg)}
  .merek{display:flex;align-items:center;gap:12px;padding:0 10px 22px;font-size:24px;font-weight:800;color:var(--navy)}
  .merek img{width:46px;height:46px;object-fit:contain}
  .menu{display:flex;flex-direction:column;gap:6px}
  .menu a{position:relative;display:flex;align-items:center;gap:14px;padding:13px 16px;border-radius:18px;
    font-weight:500;color:var(--abu);transition:background .2s,color .2s,padding .2s}
  .menu a span{font-size:22px;width:28px;text-align:center}
  .menu a:hover{background:#f0f4ff;color:var(--navy);padding-left:22px}
  .menu a.aktif{background:linear-gradient(120deg,#e4ecff,#f1f5ff);color:var(--biru);font-weight:700}
  /* lampu sinyal oranye di menu aktif */
  .menu a.aktif::before{content:"";position:absolute;left:-14px;top:50%;width:6px;height:26px;margin-top:-13px;
    border-radius:0 6px 6px 0;background:var(--oranye)}
  .bantuan{margin-top:auto;padding:16px;border-radius:22px;color:#fff;font-size:13px;line-height:1.45;
    background:linear-gradient(150deg,var(--navy),var(--biru))}
  .bantuan b{display:block;font-size:15px;margin-bottom:4px}
  .bantuan a{display:inline-block;margin-top:10px;background:var(--oranye);color:#fff;font-weight:700;padding:8px 14px;border-radius:12px}

  /* ============ KONTEN UTAMA ============ */
  .utama{margin-left:0;padding-bottom:40px;transition:transform .55s cubic-bezier(.2,.9,.25,1)}
  body.buka .utama{transform:translateX(calc(var(--lebar) + 32px))}
  .hero{position:relative;overflow:hidden;color:#fff;padding:64px 44px 150px 96px;min-height:340px;
    background:linear-gradient(90deg,rgba(6,20,60,.62),rgba(6,20,60,.18) 55%,rgba(6,20,60,0) 100%),
      url("img/halaman_utama.png") center/cover no-repeat,url("img/kereta.jpg") center/cover no-repeat,
      linear-gradient(135deg,var(--navy),#1a3fc4 70%,#3b4fe0);
    border-radius:0 0 56px 56px;display:flex;justify-content:space-between;align-items:flex-start;gap:20px}
  .rel{position:absolute;left:0;right:0;bottom:0;width:100%;height:150px;pointer-events:none}
  .rel path{fill:none;vector-effect:non-scaling-stroke}
  .hero>*:not(.rel){position:relative;z-index:1}
  .sapa small{display:block;font-size:15px;text-shadow:0 2px 8px rgba(0,0,0,.5)}
  .sapa h1{font-size:clamp(22px,3vw,34px);font-weight:800;margin-top:4px;text-transform:uppercase;letter-spacing:.01em;line-height:1.15;text-shadow:0 3px 14px rgba(0,0,0,.55)}
  .aksi{display:flex;gap:10px}
  .bulat{width:44px;height:44px;border-radius:16px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.28);
    display:flex;align-items:center;justify-content:center;font-size:19px;transition:background .2s}
  .bulat:hover{background:rgba(255,255,255,.3)}

  .isi{padding:0 44px}

  /* Kartu ArrivoPay bergaya tiket */
  .tiket-bungkus{margin-top:-84px;position:relative;z-index:2;filter:drop-shadow(0 18px 30px rgba(10,34,96,.2));animation:naik .6s cubic-bezier(.2,.8,.2,1) both}
  @keyframes naik{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
  .tiket{background:var(--putih);border-radius:28px;
    -webkit-mask:radial-gradient(circle 13px at 0 calc(100% - var(--tinggi-bawah)),#0000 98%,#000) left/51% 100% no-repeat,
                 radial-gradient(circle 13px at 100% calc(100% - var(--tinggi-bawah)),#0000 98%,#000) right/51% 100% no-repeat;
            mask:radial-gradient(circle 13px at 0 calc(100% - var(--tinggi-bawah)),#0000 98%,#000) left/51% 100% no-repeat,
                 radial-gradient(circle 13px at 100% calc(100% - var(--tinggi-bawah)),#0000 98%,#000) right/51% 100% no-repeat}
  .tiket-atas{display:flex;align-items:center;padding:26px 32px}
  .saldo{flex:1}
  .saldo small{font-size:14px;font-weight:700;color:var(--oranye-tua)}
  .saldo strong{display:block;font-size:34px;font-weight:800;margin-top:2px}
  .tiga{display:flex;gap:10px;flex:1.4;justify-content:flex-end}
  .tiga a{flex:0 1 130px;text-align:center;padding:12px 8px;border-radius:18px;font-weight:700;font-size:14px;transition:background .2s,transform .2s}
  .tiga a:hover{background:#eef3ff;transform:translateY(-3px)}
  .tiga i{display:block;font-style:normal;font-size:26px;margin-bottom:4px}
  .tiket-bawah{height:var(--tinggi-bawah);margin:0 28px;border-top:2px dashed #d6ddee;display:flex;align-items:center;justify-content:space-between;color:var(--abu);font-size:14px}
  .level{background:#e6f6ff;color:#0369a1;font-weight:700;padding:9px 18px;border-radius:999px}

  /* Layanan */
.layanan i {
  width: 64px; height: 64px;
  border-radius: 20px;
  display: grid; place-items: center;
  font-size: 30px;          /* ukuran ikon */
  color: #fff;
  box-shadow: 0 8px 20px -6px var(--c1);
  transition: transform .25s cubic-bezier(.34,1.56,.64,1), box-shadow .25s;
}
.layanan a:hover i { transform: translateY(-4px) scale(1.08); }

.c1 { --c1:#3b5bff; --c2:#7c4dff; background: linear-gradient(135deg, var(--c1), var(--c2)); }
.c2 { --c1:#ff8a00; --c2:#ffc837; background: linear-gradient(135deg, var(--c1), var(--c2)); }
.c3 { --c1:#ff3d3d; --c2:#ff7a45; background: linear-gradient(135deg, var(--c1), var(--c2)); }
.c4 { --c1:#c63cff; --c2:#ff6ad5; background: linear-gradient(135deg, var(--c1), var(--c2)); }
.c5 { --c1:#00b4ff; --c2:#38e1ff; background: linear-gradient(135deg, var(--c1), var(--c2)); }

/* menu yang belum aktif: latar pucat, ikon berwarna */
.lain i { background: #e8f0ff; color: #2f5bff; box-shadow: none; }
  /* Banner */
  .baris{display:grid;grid-template-columns:1.6fr 1fr;gap:20px;margin-top:28px}
  .live{position:relative;overflow:hidden;border-radius:30px;padding:32px;color:#fff;
    background:linear-gradient(120deg,#1e3fd0,#6d3df0 65%,#c43fb5)}
  .live h2{font-size:28px;font-weight:800}
  .live h2 em{font-style:normal;font-size:12px;background:#fff;color:#be123c;padding:3px 10px;border-radius:8px;margin-left:8px;vertical-align:middle}
  .live p{margin:8px 0 18px;max-width:340px;opacity:.95;line-height:1.5}
  .live .btn{display:inline-block;background:#fff;color:var(--biru);font-weight:800;padding:12px 26px;border-radius:14px;transition:transform .2s}
  .live .btn:hover{transform:translateY(-2px)}
  /* jalur stasiun dekoratif */
  .jalur{position:absolute;right:28px;top:30px;display:flex;align-items:center;gap:0;opacity:.9}
  .jalur b{width:14px;height:14px;border-radius:50%;background:#fff;box-shadow:0 0 0 5px rgba(255,255,255,.25)}
  .jalur s{width:46px;height:0;border-top:3px dotted rgba(255,255,255,.7)}
  .jalur b.hot{background:var(--oranye);box-shadow:0 0 0 5px rgba(255,122,26,.35)}
  .iklan{border-radius:30px;padding:28px;display:flex;align-items:center;justify-content:space-between;gap:12px;
    background:linear-gradient(135deg,#fff3c4,#fde08a);color:#1e3a8a}
  .iklan b{font-size:56px;font-weight:800;line-height:1}
  .iklan sup{font-size:18px}
  .iklan span{font-weight:800;color:#b45309;text-align:right;line-height:1.3}

  /* Seksi geser */
  .seksi{display:flex;justify-content:space-between;align-items:center;margin:38px 0 14px}
  .seksi h2{font-size:24px;font-weight:800}
  .seksi a{background:#fff;color:var(--biru);font-weight:700;font-size:14px;padding:9px 18px;border-radius:999px;transition:background .2s}
  .seksi a:hover{background:#dfe8ff}
  .geser{display:flex;gap:18px;overflow-x:auto;padding:4px 2px 12px;scroll-snap-type:x mandatory;scrollbar-width:none}
  .geser::-webkit-scrollbar{display:none}
  .kartu{flex:0 0 min(340px,80%);scroll-snap-align:start}
  .kartu .gbr{height:150px;border-radius:26px;margin-bottom:10px;transition:transform .25s}
  .kartu:hover .gbr{transform:translateY(-4px)}
  .kartu p{font-weight:700;line-height:1.4;padding:0 4px}
  .g1{background:linear-gradient(120deg,#064e3b,#16a34a)}.g2{background:linear-gradient(120deg,#1e1b4b,#4338ca)}
  .g3{background:linear-gradient(120deg,#0f766e,#14b8a6)}.g4{background:linear-gradient(120deg,#9a3412,#f97316)}

  /* ============ HP / LAYAR KECIL ============ */
  @media (max-width:980px){
    .layanan{grid-template-columns:repeat(5,1fr)}
    .baris{grid-template-columns:1fr}
  }
  @media (max-width:860px){
    .hero{padding:64px 20px 120px 80px;border-radius:0 0 40px 40px}
    .isi{padding:0 16px}
    .tiket-atas{flex-direction:column;align-items:stretch;gap:12px;padding:20px}
    .tiga{justify-content:space-around}
    .saldo strong{font-size:28px}
    .tiket-bawah{margin:0 20px}
  }
  @media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
  /* ============ PANEL (Kereta, Tiket, Promo, Riwayat, Artikel) ============ */
  .hide{display:none!important}
  .burger{background:rgba(10,34,96,.9)}
  .judul{padding:34px 44px 30px 96px;font-size:clamp(20px,2.4vw,28px);font-weight:800;background:#fff;
    border-radius:0 0 40px 40px;box-shadow:0 10px 30px rgba(10,34,96,.08);color:var(--navy)}
  .back{display:inline-block;margin-right:10px;font-size:28px;line-height:1;vertical-align:-3px;color:var(--biru);cursor:pointer}
  .panel>.isi{padding-top:26px}
  #p-kereta .isi,#p-tiket .isi,#p-riwayat .isi,#p-artikel .isi{max-width:820px;margin:0 auto}
  .kosong{text-align:center;color:var(--abu);padding:50px 20px;font-size:15px}
  .kosong i{display:block;font-style:normal;font-size:46px;margin-bottom:10px}
  .tombol{display:inline-block;margin-top:14px;background:var(--oranye);color:#fff;font-weight:700;padding:12px 24px;border-radius:14px;border:0;cursor:pointer;font-family:inherit;font-size:15px}
  .alert{border-radius:16px;padding:14px 16px;font-size:14px;margin-bottom:16px}
  .alert.error{background:#fff1f0;color:#c92a2a;border:1px solid #ffc9c9}
  .alert.sukses{background:#ebfbee;color:#2b8a3e;border:1px solid #b2f2bb}

  /* Form pesan tiket */
  .kf{background:#fff;border-radius:26px;padding:22px;margin-bottom:16px;box-shadow:0 8px 24px rgba(10,34,96,.07)}
  .kf h3{font-size:18px;font-weight:800}
  .kf label{display:block;font-size:13px;font-weight:700;margin:14px 0 6px;color:var(--abu)}
  .kf input,.kf select{width:100%;padding:13px 15px;border:1.5px solid #d6ddee;border-radius:14px;font-size:15px;background:#fff;font-family:inherit;color:var(--tinta)}
  .kf input:focus,.kf select:focus{outline:none;border-color:var(--oranye);box-shadow:0 0 0 3px rgba(255,122,26,.18)}
  .dua{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .pnp{border-top:1px dashed #d0d5dd;margin-top:16px;padding-top:6px}.pnp:first-child{border-top:0;margin-top:0;padding-top:0}
  .totalbar{display:flex;justify-content:space-between;align-items:center;background:#fff;border-radius:26px;padding:20px 22px;margin-bottom:16px;box-shadow:0 8px 24px rgba(10,34,96,.07)}
  .totalbar b{font-size:26px;font-weight:800;color:var(--oranye-tua)}
  .btnpesan{width:100%;border:0;border-radius:18px;background:var(--oranye);color:#fff;font-size:17px;font-weight:800;padding:16px;cursor:pointer;font-family:inherit;transition:background .2s,transform .2s}
  .btnpesan:hover{background:var(--oranye-tua);transform:translateY(-2px)}
  @media(max-width:560px){.dua{grid-template-columns:1fr}}

  /* Tiket saya */
  .tkt{background:#fff;border-radius:26px;margin-bottom:18px;box-shadow:0 8px 24px rgba(10,34,96,.09);overflow:hidden}
  .t-kepala{display:flex;justify-content:space-between;padding:14px 22px;background:linear-gradient(120deg,var(--navy),var(--biru));color:#fff;font-size:14px}
  .t-kepala b{letter-spacing:1px}
  .t-rute{display:flex;align-items:center;justify-content:space-between;padding:20px 22px;gap:10px}
  .t-rute small{color:var(--abu);font-size:12px;display:block}.t-rute b{font-size:18px}
  .t-rute .kn{text-align:right}
  .t-info{display:flex;justify-content:space-between;padding:14px 22px;border-top:2px dashed #d6ddee;font-size:12px;color:var(--abu)}
  .t-info b{display:block;font-size:14px;color:var(--tinta);margin-top:2px}
  .t-aksi{padding:0 22px 18px}
  .batal{width:100%;background:#fff1f0;color:#c92a2a;border:1px solid #ffc9c9;border-radius:14px;padding:11px;font-weight:700;cursor:pointer;font-family:inherit}

  /* Promo & artikel */
  #p-promo .isi{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:22px}
  #p-promo .kartu{flex:none}
  a.artikel{display:block}
  .artikel p{font-size:14px;margin-top:6px;color:var(--abu);line-height:1.5}
  .sumber{display:block;color:var(--abu);font-size:12px;margin-top:8px}

  /* Riwayat & tingkat member */
  .tier{border-radius:28px;padding:26px;box-shadow:0 12px 30px rgba(10,34,96,.15)}
  .tier.t-beginner{background:linear-gradient(135deg,#0ea5e9,#2450e0);color:#fff}
  .tier.t-silver{background:linear-gradient(135deg,#94a3b8,#e2e8f0);color:#1e293b}
  .tier.t-gold{background:linear-gradient(135deg,#f59e0b,#fde68a);color:#78350f}
  .tier small{font-size:13px;opacity:.85}
  .tier h3{font-size:30px;font-weight:800;margin:4px 0 2px}
  .tier .jml{font-size:14px;margin-bottom:14px}
  .bar{height:10px;border-radius:6px;background:rgba(255,255,255,.45);overflow:hidden}
  .bar div{height:100%;border-radius:6px;background:currentColor;opacity:.85}
  .tier .ket{font-size:13px;margin-top:10px}
  .subjudul{font-size:20px;font-weight:800;margin:28px 0 14px}
  .trx{background:#fff;border-radius:22px;padding:16px 18px;margin-bottom:12px;box-shadow:0 6px 18px rgba(10,34,96,.06);display:flex;justify-content:space-between;gap:12px;align-items:center}
  .trx b{display:block;font-size:15px}.trx small{color:var(--abu);font-size:12px}
  .trx .kanan{text-align:right;font-weight:800;font-size:15px}
  .stat{display:inline-block;font-size:11px;padding:3px 10px;border-radius:10px;margin-top:4px;font-weight:700}
  .stat.berhasil{background:#ebfbee;color:#2b8a3e}.stat.dibatalkan{background:#fff1f0;color:#c92a2a}
  .level.t-silver{background:#e2e8f0;color:#475569}
  .level.t-gold{background:#fef3c7;color:#a16207}

  @media (max-width:860px){
    .judul{padding:30px 20px 24px 80px;border-radius:0 0 32px 32px}
    .panel>.isi{padding-top:20px}
  }
</style>
<script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
</head>
<body>
  

<button class="burger" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-samping"><i></i><i></i><i></i></button>

<aside class="side" id="menu-samping" aria-label="Menu utama">
  <div class="merek"><img src="img/logo.png" alt="Logo Arrivo">Arrivo</div>
  <nav class="menu">
    <a class="aktif" style="--n:1" href="#" data-p="beranda" onclick="buka('beranda');return false"><span>🏠</span>Beranda</a>
    <a style="--n:2" href="#" data-p="kereta" onclick="buka('kereta');return false"><span>🚆</span>Kereta</a>
    <a style="--n:3" href="#" data-p="tiket" onclick="buka('tiket');return false"><span>🎫</span>Tiket Saya</a>
    <a style="--n:4" href="#" data-p="promo" onclick="buka('promo');return false"><span>🏷️</span>Promo</a>
    <a style="--n:5" href="akun.php"><span>👤</span>Akun</a>
    <a style="--n:6" href="logout.php"><span>🚪</span>Keluar</a>
  </nav>
  <div class="bantuan">
    <b>Butuh bantuan?</b>
    Tim kami siap membantu perjalananmu.
    <a href="#">Hubungi kami</a>
  </div>
</aside>

<main class="utama">

  <!-- ================= BERANDA ================= -->
  <section class="panel" id="p-beranda">
    <header class="hero">
      <div class="sapa">
        <small><?= $salam ?></small>
        <h1><?= $h($nama) ?></h1>
      </div>
      <div class="aksi">
        <a class="bulat" href="#" aria-label="Keranjang">🛒</a>
        <a class="bulat" href="#" aria-label="Pesan">✉️</a>
      </div>
      <svg class="rel" viewBox="0 0 1000 150" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,255,255,.22)" stroke-width="10"/>
        <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,138,61,.75)" stroke-width="3" stroke-dasharray="2 14" stroke-linecap="round"/>
      </svg>
    </header>

    <div class="isi">
      <div class="tiket-bungkus">
        <div class="tiket">
          <div class="tiket-atas">
            <div class="saldo"><small>ArrivoPay</small><strong>Rp0 &rsaquo;</strong></div>
            <div class="tiga">
              <a href="#"><i>📷</i>Scan</a>
              <a href="#"><i>➕</i>Top Up</a>
              <a href="#" onclick="buka('riwayat');return false"><i>🕘</i>Riwayat</a>
            </div>
          </div>
          <div class="tiket-bawah">
            <span>🪙 <b>0</b> Poin</span>
            <a class="level t-<?= $tier["kode"] ?>" href="#" onclick="buka('riwayat');return false"><?= $tier["ikon"] ?> <?= $h($tier["nama"]) ?> &rsaquo;</a>
          </div>
        </div>
      </div>

      <div class="layanan">
        <a href="#" onclick="buka('kereta');return false"><i class="c1">🚆</i>Antar Kota</a>
        <a href="#"><i class="c2">🚊</i>Lokal</a>
        <a href="#"><i class="c3">🚇</i>Komuter</a>
        <a href="#"><i class="c4">🚈</i>LRT</a>
        <a href="#"><i class="c5">✈️</i>Bandara</a>
        <a class="lain" href="#"><i>🏠</i>Hotel</a>
        <a class="lain" href="#"><i>🚗</i>Taksi</a>
        <a class="lain" href="#"><i>💳</i>Kartu Multi Trip</a>
        <a class="lain" href="#"><i>▦</i>Lebih Banyak</a>
      </div>

      <div class="baris">
        <section class="live">
          <div class="jalur" aria-hidden="true"><b></b><s></s><b></b><s></s><b class="hot"></b></div>
          <h2>Live Tracking <em>Baru ✦</em></h2>
          <p>Lihat lokasi dan status perjalanan kereta kamu secara real-time.</p>
          <a class="btn" href="#">Buka Live Tracking</a>
        </section>
        <section class="iklan">
          <b>81<sup>th</sup></b>
          <span>PESAN MUDAH,<br>TIBA TEPAT WAKTU</span>
        </section>
      </div>

      <div class="seksi"><h2>Promo terbaru</h2><a href="#" onclick="buka('promo');return false">Lihat semua</a></div>
      <div class="geser">
        <a class="kartu" href="#" onclick="buka('promo');return false"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></a>
        <a class="kartu" href="#" onclick="buka('promo');return false"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></a>
      </div>

      <div class="seksi"><h2>Artikel pilihan</h2><a href="#" onclick="buka('artikel');return false">Lihat semua</a></div>
      <div class="geser">
        <?php foreach (array_slice($ARTIKEL, 0, 2) as $i => $a): ?>
        <a class="kartu" href="<?= $h($a[3]) ?>" target="_blank" rel="noopener"><div class="gbr g<?= $i + 3 ?>"></div><p><?= $h($a[0]) ?></p></a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ================= KERETA (PESAN TIKET) ================= -->
  <section class="panel hide" id="p-kereta">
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
        <button class="btnpesan">Pesan Tiket</button>
      </form>
    </div>
  </section>

  <!-- ================= TIKET SAYA ================= -->
  <section class="panel hide" id="p-tiket">
    <div class="judul">Tiket Saya</div>
    <div class="isi">
      <?php if ($flash && $panelAwal === "tiket"): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <?php if (!$tiket): ?>
        <div class="kosong"><i>🎫</i>Belum ada tiket aktif.<br><a href="#" class="tombol" onclick="buka('kereta');return false">Pesan Tiket</a></div>
      <?php else: foreach ($tiket as $x): ?>
        <div class="tkt">
          <div class="t-kepala"><span><?= $h($x["kelas"] ?? "Antar Kota") ?></span><b><?= $h($x["kode"]) ?></b></div>
          <div class="t-rute">
            <div><small>Asal</small><b><?= $h($x["asal"]) ?></b></div>
            <div style="font-size:24px">🚆</div>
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
  <section class="panel hide" id="p-artikel">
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
  <section class="panel hide" id="p-promo">
    <div class="judul">Promo</div>
    <div class="isi">
      <div class="kartu"><div class="gbr g1"></div><p>THE NUSANTARA EXPLORER</p></div>
      <div class="kartu"><div class="gbr g2"></div><p>THE NIGHT TRAIN, DISKON 20%</p></div>
      <div class="kartu"><div class="gbr g3"></div><p>PROMO AKHIR TAHUN, TIKET MULAI 99 RIBU</p></div>
    </div>
  </section>

  <!-- ================= RIWAYAT ================= -->
  <section class="panel hide" id="p-riwayat">
    <div class="judul"><span class="back" onclick="buka('beranda')">&lsaquo;</span>Riwayat</div>
    <div class="isi">
      <div class="tier t-<?= $tier["kode"] ?>">
        <small>Tingkat member kamu</small>
        <h3><?= $tier["ikon"] ?> <?= $h($tier["nama"]) ?></h3>
        <div class="jml"><?= $jumlah ?> pemesanan berhasil</div>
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
    </div>
  </section>

</main>

<script>
  var side = document.querySelector(".side"), burger = document.querySelector(".burger");
  function menu(buka){
    side.classList.toggle("buka", buka);
    document.body.classList.toggle("buka", buka);
    burger.setAttribute("aria-expanded", buka);
    burger.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
  }
  burger.onclick = () => menu(!side.classList.contains("buka"));
  document.addEventListener("keydown", e => { if (e.key === "Escape" && side.classList.contains("buka")) menu(false); });

  // Pindah panel tanpa memuat ulang halaman
  function buka(p) {
    document.querySelectorAll(".panel").forEach(function (s) { s.classList.toggle("hide", s.id !== "p-" + p); });
    document.querySelectorAll(".menu a[data-p]").forEach(function (a) { a.classList.toggle("aktif", a.dataset.p === p); });
    menu(false);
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
</script>
</body>
</html>