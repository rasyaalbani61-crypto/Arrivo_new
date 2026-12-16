@extends('layouts.app', [
    'judulHalaman' => 'Pembayaran Tiket - Arrivo',
    'menuAktif'    => 'tiket',
    'cssHalaman'   => '',
    'temaBeranda'  => true,
    'heroSendiri'  => false,
    'login'        => true,
    'nama'         => ($nama ?? session("user_nama", "")),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
?>


  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <?php if ($errBayar): ?><div class="alert error"><?= $h($errBayar) ?></div><?php endif; ?>

      <?php if ($row["status"] !== "menunggu"): ?>
        <div class="kotak kosong"><i>⌛</i>Pesanan ini sudah <?= $h($row["status"]) ?>.<br><a class="tombol" href="/kereta">Pesan Tiket Baru</a></div>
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
          <div><small style="color:var(--abu);font-weight:700">Saldo ArrivoPay</small><br><b style="font-size:22px"><?= $h(\App\Services\DompetService::fmtRp($saldo)) ?></b></div>
          <?php if ($saldo >= (int)$row["total"]): ?>
            <form method="POST" onsubmit="return confirm('Bayar <?= $h(\App\Services\DompetService::fmtRp((int)$row["total"])) ?> pakai saldo ArrivoPay?')">
@csrf
              <input type="hidden" name="aksi" value="saldo"><input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
              <button class="tombol">Bayar Pakai Saldo</button>
            </form>
          <?php else: ?>
            <a class="tombol" href="/topup">Saldo kurang &middot; Top Up</a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($token): ?>
        <div class="kotak isi-penuh" style="margin-top:16px;padding:16px">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px">
            <span style="font-weight:800;font-size:15px">🔒 Pilih Metode Pembayaran</span>
            <small style="padding:4px 10px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);font-size:12px">DANA &middot; QRIS &middot; VA &middot; Kartu</small>
          </div>
          <div id="snapKotak" style="width:100%;min-height:600px;border-radius:16px;overflow:hidden;border:1px solid rgba(255,255,255,.2);box-shadow:0 14px 30px rgba(4,10,36,.45)"></div>
        </div>
        <a class="tombol penuh" style="display:block;text-align:center;margin-top:12px" href="/bayar_selesai?kode=<?= urlencode($row["kode"]) ?>">Sudah Bayar? Lihat Tiket Saya</a>
        <form method="POST" style="margin-top:12px" onsubmit="return confirm('Ganti metode? QR / nomor VA yang lama jangan dibayar lagi.')">
@csrf
          <input type="hidden" name="aksi" value="ganti">
          <input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
          <button class="tombol penuh">Ganti Metode Pembayaran</button>
        </form>
      <?php endif; ?>

      <?php if (!config('arrivo.midtrans.production')): ?>
        <div class="kotak isi-penuh" style="margin-top:20px;font-size:14px;line-height:1.6">
          <b>Mode uji coba (sandbox)</b> &mdash; tidak ada uang sungguhan.<br>
          Kartu uji: <b>4811 1111 1111 1114</b> &middot; CVV <b>123</b> &middot; Exp bulan/tahun bebas (masa depan) &middot; OTP <b>112233</b>
        </div>
      <?php endif; ?>

      <form method="POST" style="margin-top:16px" onsubmit="return confirm('Batalkan pesanan ini?')">
@csrf
        <input type="hidden" name="aksi" value="batal">
        <input type="hidden" name="kode" value="<?= $h($row["kode"]) ?>">
        <button class="batal">Batalkan Pesanan</button>
      </form>

      <?php endif; ?>
    </div>
  </div>

<?php if ($token): ?>
<script src="<?= $h(\App\Services\MidtransService::snapJs()) ?>" data-client-key="<?= $h(config('arrivo.midtrans.client_key')) ?>"></script>
<script>
var TOKEN = <?= json_encode($token) ?>, KODE = <?= json_encode($kode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
function selesai(hasil) {
  var url = "/bayar_selesai?kode=" + encodeURIComponent(KODE);
  if (hasil && hasil.transaction_id) url += "&trx=" + encodeURIComponent(hasil.transaction_id);
  location.href = url;
}
// Cek status ke server tiap 3 detik: begitu pembayaran masuk, otomatis pindah ke e-ticket
var cek = setInterval(function () {
  fetch("/bayar_status?kode=" + encodeURIComponent(KODE), { cache: "no-store" })
    .then(function (r) { return r.json(); })
    .then(function (j) {
      if (j.status === "berhasil") { clearInterval(cek); location.href = "/bayar_selesai?kode=" + encodeURIComponent(KODE); }
      else if (j.status === "dibatalkan" || j.status === "kedaluwarsa") { clearInterval(cek); location.href = "/tiket"; }
    }).catch(function () {});
}, 3000);
setTimeout(function () { clearInterval(cek); }, 15 * 60 * 1000);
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


@endsection
