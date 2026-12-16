@extends('layouts.app', [
    'judulHalaman' => 'Top Up Berhasil - Arrivo',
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
?>

<style>
  .sukses{text-align:center;padding:36px 28px 30px}
  .centang{width:96px;height:96px;margin:0 auto 18px;border-radius:50%;background:linear-gradient(135deg,#12b886,#20c997);display:flex;align-items:center;justify-content:center;
    box-shadow:0 0 0 0 rgba(18,184,134,.45);animation:denyut 1.8s ease-out 1, muncul .5s cubic-bezier(.2,.9,.3,1.4) both}
  .centang svg{width:50px;height:50px;stroke:#fff;stroke-width:5;fill:none;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:50;stroke-dashoffset:50;animation:gambar .5s .35s ease forwards}
  @keyframes muncul{from{transform:scale(.3);opacity:0}to{transform:none;opacity:1}}
  @keyframes gambar{to{stroke-dashoffset:0}}
  @keyframes denyut{0%{box-shadow:0 0 0 0 rgba(18,184,134,.45)}100%{box-shadow:0 0 0 34px rgba(18,184,134,0)}}
  .sukses h2{font-size:24px;font-weight:800;color:var(--navy)}
  .sukses .nominal{font-size:38px;font-weight:800;color:#0ca678;margin:8px 0 2px}
  .sukses .sub{color:var(--abu);font-size:14px}
  .rincian{margin-top:24px;text-align:left;border-top:2px dashed #d6ddee;padding-top:8px}
  .rincian div{display:flex;justify-content:space-between;gap:12px;padding:11px 0;font-size:15px}
  .rincian div span{color:var(--abu)}.rincian div b{text-align:right}
  .rincian .poin b{color:#a16207}
  .tombol-baris{display:grid;gap:12px;margin-top:22px}
  .utama .tombol.putih{background:#fff;color:var(--biru);border:2px solid #d6ddee}
  @media(prefers-reduced-motion:reduce){.centang svg{stroke-dashoffset:0}}
</style>

  <div class="isi">
    <div class="wadah">
      <div class="kotak isi-penuh sukses">
        <div class="centang"><svg viewBox="0 0 52 52"><path d="M14 27 l8 8 l16 -18"/></svg></div>
        <h2>Top up berhasil!</h2>
        <div class="nominal">+<?= $h(\App\Services\DompetService::fmtRp((int)$row["total"])) ?></div>
        <div class="sub">Saldo ArrivoPay kamu sudah bertambah</div>

        <div class="rincian">
          <div><span>Saldo sekarang</span><b><?= $h(\App\Services\DompetService::fmtRp($saldo)) ?></b></div>
          <div class="poin"><span>Poin didapat</span><b>🪙 +<?= number_format($poinDapat, 0, ",", ".") ?> poin</b></div>
          <div><span>Total poin</span><b><?= number_format($poinTotal, 0, ",", ".") ?> poin</b></div>
          <div><span>Metode</span><b><?= $h($metode) ?></b></div>
          <div><span>Waktu</span><b><?= $h($waktu) ?></b></div>
          <div><span>Kode transaksi</span><b><?= $h($row["kode"]) ?></b></div>
        </div>

        <div class="tombol-baris">
          <a class="tombol" href="/beranda">Kembali ke Beranda</a>
          <a class="tombol putih" href="/kereta">Pesan Tiket</a>
          <a class="tombol putih" href="/topup">Top Up Lagi</a>
        </div>
      </div>
    </div>
  </div>


@endsection
