@extends('layouts.app', [
    'judulHalaman' => 'Tukar Poin - Arrivo',
    'menuAktif'    => 'promo',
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
      <?php if ($pesan): ?><div class="kotak isi-penuh"><b><?= $h($pesan) ?></b></div><?php endif; ?>
      <div class="kotak isi-penuh">
        <h3>🪙 <?= number_format($poin, 0, ",", ".") ?> poin &middot; Saldo <?= $h(\App\Services\DompetService::fmtRp($saldo)) ?></h3>
        <p>1 poin = <?= $h(\App\Services\DompetService::fmtRp(\App\Services\DompetService::POIN_NILAI_RP)) ?></p>
        <?php if ($poin >= \App\Services\DompetService::TUKAR_MIN): ?>
          <form method="post">
@csrf
            <input type="hidden" name="token" value="<?= $h($token ?? csrf_token()) ?>">
            <input type="hidden" name="aksi" value="saldo">
            <input type="number" name="poin" min="<?= \App\Services\DompetService::TUKAR_MIN ?>" max="<?= $poin ?>" value="<?= \App\Services\DompetService::TUKAR_MIN ?>" required>
            <button class="tombol">Tukar ke ArrivoPay</button>
          </form>
        <?php else: ?>
          <p>Kumpulkan <?= number_format(\App\Services\DompetService::TUKAR_MIN - $poin, 0, ",", ".") ?> poin lagi untuk menukar ke ArrivoPay.</p>
        <?php endif; ?>
      </div>
      <div class="kotak isi-penuh">
        <h3>Bayar tiket pakai poin</h3>
        <?php if (!$pesanan): ?><p>Belum ada tiket yang menunggu pembayaran.</p><?php endif; ?>
        <?php foreach ($pesanan as $x): $butuh = \App\Services\DompetService::poinDibutuhkan((int)$x["total"]); ?>
          <form method="post" style="margin-bottom:16px">
@csrf
            <input type="hidden" name="token" value="<?= $h($token ?? csrf_token()) ?>">
            <input type="hidden" name="aksi" value="tiket">
            <input type="hidden" name="id" value="<?= (int)$x["id"] ?>">
            <b><?= $h($x["asal"]) ?> &rarr; <?= $h($x["tujuan"]) ?></b> (<?= $h($x["kode"]) ?>)<br>
            <?= $h(\App\Services\DompetService::fmtRp((int)$x["total"])) ?> = <?= number_format($butuh, 0, ",", ".") ?> poin<br>
            <button class="tombol" <?= $poin < $butuh ? "disabled style=\"opacity:.5\"" : "" ?>><?= $poin < $butuh ? "Poin belum cukup" : "Bayar pakai poin" ?></button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

@endsection
