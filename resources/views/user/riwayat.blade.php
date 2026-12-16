@extends('layouts.app', [
    'judulHalaman' => 'Riwayat & Member - Arrivo',
    'menuAktif'    => 'beranda',
    'cssHalaman'   => '',
    'temaBeranda'  => true,
    'heroSendiri'  => false,
    'login'        => ($login ?? false),
    'nama'         => ($nama ?? session("user_nama", "")),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
?>

<style>
  .trx-item{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 0;border-top:1px solid rgba(255,255,255,.16)}
  .trx-item:first-of-type{border-top:0}
  .trx-item b{display:block;font-size:15px}
  .trx-item small{color:rgba(255,255,255,.72);font-size:13px}
  .trx-item .kn{text-align:right;font-weight:800;white-space:nowrap}
  .stat-badge{display:inline-block;font-size:11px;font-weight:800;padding:3px 10px;border-radius:999px;margin-top:4px}
  .stat-badge.berhasil{background:rgba(34,197,94,.22);color:#86efac;border:1px solid rgba(74,222,128,.35)}
  .stat-badge.dibatalkan{background:rgba(239,68,68,.22);color:#fca5a5;border:1px solid rgba(248,113,113,.35)}
  .stat-badge.menunggu{background:rgba(245,158,11,.22);color:#fde68a;border:1px solid rgba(251,191,36,.35)}
  .stat-badge.kedaluwarsa{background:rgba(148,163,184,.2);color:#cbd5e1;border:1px solid rgba(148,163,184,.3)}
</style>

  <div class="isi">
    <div class="wadah">
      <?php if (!$login): ?>
        <div class="kotak kosong">
          <i>🧾</i>
          Masuk untuk melihat riwayat transaksi dan cek tingkat member kamu.
          <br><a href="/login" class="tombol">Masuk / Daftar</a>
        </div>
      <?php else: ?>
        <div id="member" class="tier-card t-<?= $h($tier["kode"]) ?>">
          <small>Tingkat member kamu</small>
          <h2><?= $tier["ikon"] ?> <?= $h($tier["nama"]) ?></h2>
          <div class="jml"><?= $jumlah ?> pemesanan berhasil &middot; 🪙 <?= number_format($poin, 0, ",", ".") ?> poin &middot; Saldo <?= $h(\App\Services\DompetService::fmtRp($saldo)) ?></div>
          <div class="tier-bar"><div style="width:<?= $persen ?>%"></div></div>
          <div class="tier-ket">
            <?php if ($berikut): ?>
              <?= $sisa ?> pemesanan lagi untuk naik ke <?= $berikut["ikon"] ?> <b><?= $h($berikut["nama"]) ?></b> (<?= $jumlah ?>/<?= $berikut["min"] ?>)
            <?php else: ?>
              Kamu sudah berada di tingkat member tertinggi 🎉
            <?php endif; ?>
          </div>
          <div class="tier-list">
            <?php foreach ($TIER as $t): ?>
              <div class="tier-item <?= $t["kode"] === $tier["kode"] ? "aktif" : "" ?>">
                <span><?= $t["ikon"] ?></span>
                <b><?= $h($t["nama"]) ?></b>
                <small><?= $t["min"] === 0 ? "Mulai 0 transaksi" : "Min. " . $t["min"] . " transaksi" ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="kotak isi-penuh">
          <h3>Riwayat Pemesanan</h3>
          <?php if (!$riwayat): ?>
            <div class="kosong" style="padding:24px 10px"><i>🧾</i>Belum ada riwayat pemesanan.<br><a href="/kereta" class="tombol">Pesan Tiket</a></div>
          <?php else: foreach ($riwayat as $x): ?>
            <div class="trx-item">
              <div>
                <b><?= $h($x["asal"]) ?> &rarr; <?= $h($x["tujuan"]) ?></b>
                <small><?= $h($x["kode"]) ?> &middot; <?= $h(date("d M Y", strtotime($x["tanggal_berangkat"]))) ?><?= $x["kelas"] ? " &middot; " . $h($x["kelas"]) . " &middot; " . (int)$x["jumlah_penumpang"] . " org" : "" ?></small>
              </div>
              <div class="kn">
                Rp<?= number_format((int)$x["total"], 0, ",", ".") ?><br>
                <span class="stat-badge <?= $h($x["status"]) ?>"><?= $h(ucfirst($x["status"])) ?></span>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <div class="kotak isi-penuh">
          <h3>Riwayat Top Up</h3>
          <?php if (!$riwayatTopup): ?>
            <div class="kosong" style="padding:24px 10px"><i>💳</i>Belum ada top up ArrivoPay.<br><a href="/topup" class="tombol">Top Up Sekarang</a></div>
          <?php else: foreach ($riwayatTopup as $x): ?>
            <div class="trx-item">
              <div>
                <b>Top up ArrivoPay</b>
                <small><?= $h($x["kode"]) ?> &middot; <?= $h(date("d M Y, H:i", strtotime($x["dibuat_pada"]))) ?></small>
              </div>
              <div class="kn">
                <?= $h(\App\Services\DompetService::fmtRp((int)$x["total"])) ?><br>
                <span class="stat-badge <?= $h($x["status"]) ?>"><?= $h(ucfirst($x["status"])) ?></span>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <div class="kotak isi-penuh">
          <h3>Riwayat Poin</h3>
          <a href="/tukar_poin" class="tombol">Tukar Poin</a>
          <?php if (!$riwayatPoin): ?>
            <div class="kosong" style="padding:24px 10px"><i>🪙</i>Belum ada riwayat poin. Top up atau pesan tiket untuk mulai mengumpulkan.</div>
          <?php else: foreach ($riwayatPoin as $x): ?>
            <div class="trx-item">
              <div>
                <b><?= $h($x["keterangan"]) ?></b>
                <small><?= $h(date("d M Y, H:i", strtotime($x["dibuat_pada"]))) ?></small>
              </div>
              <div class="kn" style="color:<?= (int)$x["poin"] >= 0 ? "#86efac" : "#fca5a5" ?>">
                <?= (int)$x["poin"] >= 0 ? "+" : "" ?><?= (int)$x["poin"] ?> poin
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>


@endsection
