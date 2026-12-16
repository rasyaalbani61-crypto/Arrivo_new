@extends('layouts.app', [
    'judulHalaman' => 'Top Up - Arrivo',
    'menuAktif'    => 'beranda',
    'cssHalaman'   => '',
    'temaBeranda'  => true,
    'heroSendiri'  => false,
    'login'        => true,
    'nama'         => ($nama ?? session("user_nama", "")),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
$PRESET = [20000, 50000, 100000, 200000, 500000, 1000000];
?>

<style>
  .saldo-kartu{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
  .saldo-kartu small{display:block;font-size:13px;font-weight:700;color:var(--oranye-tua)}
  .saldo-kartu strong{font-size:32px;font-weight:800;color:var(--navy)}
  .saldo-kartu .poin{font-weight:800;background:#fff4cc;color:#a16207;padding:10px 18px;border-radius:999px}
  .chip-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:6px}
  .kotak .chip{position:relative;margin:0;font-size:inherit}
  .chip input{position:absolute;opacity:0;inset:0;width:100%;height:100%;cursor:pointer;margin:0}
  .chip span{display:block;text-align:center;padding:16px 8px;border:2px solid #d6ddee;border-radius:18px;font-weight:800;color:var(--navy);transition:.15s;background:#fff}
  .chip input:checked + span{border-color:var(--oranye);background:#fff4ea;color:var(--oranye-tua);box-shadow:0 0 0 4px rgba(255,122,26,.15)}
  .chip input:focus-visible + span{outline:3px solid var(--oranye);outline-offset:2px}
  .info-poin{margin-top:14px;padding:12px 16px;border-radius:16px;background:#fff8e6;color:#8a5a00;font-size:14px;font-weight:700}
  .trx-baris{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 0;border-top:1px solid #eef1f8}
  .trx-baris:first-of-type{border-top:0}
  .trx-baris b{display:block}.trx-baris small{color:var(--abu)}
  .trx-baris .kn{text-align:right;font-weight:800}
  .stat{display:inline-block;font-size:12px;font-weight:800;padding:3px 10px;border-radius:10px;margin-top:4px}
  .stat.berhasil{background:#ebfbee;color:#2b8a3e}.stat.dibatalkan{background:#fff1f0;color:#c92a2a}
  .stat.menunggu{background:#fff4cc;color:#a16207}.stat.kedaluwarsa{background:#f1f3f5;color:#667085}
  @media(max-width:520px){.chip-grid{grid-template-columns:repeat(2,1fr)}}
</style>

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

      <div class="kotak isi-penuh saldo-kartu">
        <div><small>Saldo ArrivoPay</small><strong><?= $h(\App\Services\DompetService::fmtRp($saldo)) ?></strong></div>
        <span class="poin">🪙 <?= number_format($poin, 0, ",", ".") ?> Poin</span>
      </div>

      <?php foreach ($menunggu as $m): ?>
        <div class="kotak isi-penuh" style="border-left:6px solid #f59e0b">
          <div class="trx-baris" style="padding-top:0">
            <div><b>Top up <?= $h(\App\Services\DompetService::fmtRp((int)$m["total"])) ?></b><small><?= $h($m["kode"]) ?> &middot; belum dibayar</small></div>
            <div class="kn"><a class="tombol" style="padding:10px 18px" href="/topup_bayar?kode=<?= urlencode($m["kode"]) ?>&auto=1">Bayar</a></div>
          </div>
          <form method="POST" action="/topup_bayar" style="display:flex;gap:10px;flex-wrap:wrap" onsubmit="return confirm('Ganti metode? QR / nomor VA yang lama jangan dibayar lagi.')">
@csrf
            <input type="hidden" name="aksi" value="ganti"><input type="hidden" name="kode" value="<?= $h($m["kode"]) ?>">
            <button class="tombol" style="flex:1;min-width:180px">Ganti Metode Pembayaran</button>
          </form>
          <form method="POST" action="/topup_bayar" style="margin-top:10px" onsubmit="return confirm('Batalkan top up ini?')">
@csrf
            <input type="hidden" name="aksi" value="batal"><input type="hidden" name="kode" value="<?= $h($m["kode"]) ?>">
            <button class="batal">Batalkan Top Up</button>
          </form>
        </div>
      <?php endforeach; ?>

      <form class="kotak isi-penuh" method="POST" id="formTopup">
@csrf
        <input type="hidden" name="aksi" value="buat">
        <h3>Pilih nominal</h3>
        <div class="chip-grid">
          <?php foreach ($PRESET as $n): ?>
            <label class="chip"><input type="radio" name="preset" value="<?= $n ?>"><span><?= $h(\App\Services\DompetService::fmtRp($n)) ?></span></label>
          <?php endforeach; ?>
        </div>
        <label for="jumlah">Atau ketik nominal sendiri</label>
        <input id="jumlah" name="jumlah" inputmode="numeric" autocomplete="off" placeholder="Rp <?= number_format(\App\Services\DompetService::TOPUP_MIN, 0, ",", ".") ?> - <?= number_format(\App\Services\DompetService::TOPUP_MAX, 0, ",", ".") ?>">
        <div class="info-poin" id="infoPoin">🪙 Setiap top up Rp<?= number_format(\App\Services\DompetService::POIN_TOPUP_PER_RP, 0, ",", ".") ?> dapat 1 poin. Pesan tiket juga dapat poin (1 poin tiap Rp<?= number_format(\App\Services\DompetService::POIN_TIKET_PER_RP, 0, ",", ".") ?>).</div>
        <p style="margin:14px 0 0;color:var(--abu);font-size:14px">Bayar pakai QRIS, e-wallet, Virtual Account atau kartu, sama seperti saat beli tiket. Metode bisa diganti sebelum dibayar.</p>
        <button class="tombol penuh" style="margin-top:16px" <?= $tabelAda ? "" : "disabled" ?>>Lanjut ke Pembayaran</button>
      </form>

      <?php if ($riwayat): ?>
      <div class="kotak isi-penuh">
        <h3>Riwayat top up</h3>
        <?php foreach ($riwayat as $r): ?>
          <div class="trx-baris">
            <div><b><?= $h($r["kode"]) ?></b><small><?= $h(date("d M Y, H:i", strtotime($r["dibuat_pada"]))) ?><?= $r["metode"] ? " &middot; " . $h(strtoupper(str_replace("_", " ", $r["metode"]))) : "" ?></small></div>
            <div class="kn"><?= $h(\App\Services\DompetService::fmtRp((int)$r["total"])) ?><br><span class="stat <?= $h($r["status"]) ?>"><?= $h(ucfirst($r["status"])) ?></span></div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

<script>
(function () {
  var radios = document.querySelectorAll('input[name=preset]'), jml = document.getElementById("jumlah"), info = document.getElementById("infoPoin");
  var PER = <?= (int)\App\Services\DompetService::POIN_TOPUP_PER_RP ?>, awal = info.innerHTML;
  function tampil() {
    var n = parseInt((jml.value || "").replace(/\D/g, ""), 10);
    if (isNaN(n)) { var r = document.querySelector('input[name=preset]:checked'); n = r ? parseInt(r.value, 10) : 0; }
    info.innerHTML = n >= PER ? "🪙 Top up ini memberi kamu <b>" + Math.floor(n / PER) + " poin</b> setelah pembayaran berhasil." : awal;
  }
  [].forEach.call(radios, function (r) { r.addEventListener("change", function () { jml.value = ""; tampil(); }); });
  jml.addEventListener("input", function () {
    var d = jml.value.replace(/\D/g, "");
    jml.value = d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, ".") : "";    // 50000 -> 50.000
    if (d) [].forEach.call(radios, function (r) { r.checked = false; });
    tampil();
  });
})();
</script>


@endsection
