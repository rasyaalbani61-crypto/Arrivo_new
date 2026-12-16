@extends('layouts.app', [
    'judulHalaman' => 'Tiket Saya - Arrivo',
    'menuAktif'    => 'tiket',
    'cssHalaman'   => '',
    'temaBeranda'  => true,
    'heroSendiri'  => false,
    'login'        => ($login ?? false),
    'nama'         => ($nama ?? session("user_nama", "")),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
$STATUS_JALAN = ['menunggu_acc'=>['Menunggu verifikasi petugas','#fff8e1','#8a5a00'],'acc'=>['Tiket berhasil diverifikasi oleh petugas','#ebfbee','#1f7a34'],'belum_naik'=>['Belum naik','#e8eefc','#2450e0'],'dalam_perjalanan'=>['Sedang dalam perjalanan','#fff3e6','#e8590c'],'selesai'=>['Perjalanan selesai','#ebfbee','#1f7a34']];
if (!function_exists('kunci_status')) { function kunci_status($x){ $sp=$x['status_perjalanan']??'belum_naik'; if($sp!=='belum_naik') return $sp; return (($x['status_acc']??'menunggu')==='acc')?'acc':'menunggu_acc'; } }
if (!function_exists('catatan_jalan')) { function catatan_jalan($x){ $k=kunci_status($x); if($k==='acc') return 'Selamat dan take care di perjalanan! 🚆'; if($k==='menunggu_acc') return 'Tiketmu sedang diperiksa petugas. Cek lagi sebentar lagi.'; if(($x['status_perjalanan']??'belum_naik')==='dalam_perjalanan') return 'Terverifikasi petugas, '.date('d M H.i',strtotime($x['diverifikasi_pada'])); if(($x['status_perjalanan']??'')==='selesai') return 'Tiba '.date('d M H.i',strtotime($x['selesai_pada'])); return 'Tunjukkan QR di e-ticket ke petugas saat naik.'; } }
$jmlProses = count($menunggu) + count($proses);
$jmlBerhasil = count($berhasil);
$jmlDibatalkan = count($dibatalkan);
?>

<style>
  .tiket-tabs{display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap}
  .tiket-tab{flex:1;min-width:110px;display:flex;align-items:center;justify-content:center;gap:8px;padding:12px 16px;border-radius:16px;font-weight:700;font-size:14px;color:rgba(255,255,255,.82);background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);transition:.2s}
  .tiket-tab:hover{background:rgba(255,255,255,.2);color:#fff}
  .tiket-tab.aktif{background:linear-gradient(120deg,#ff7a1a,#ffb347);border-color:transparent;color:#fff;box-shadow:0 10px 22px -8px rgba(255,122,26,.7)}
  .tiket-tab span{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;font-size:12px;background:rgba(0,0,0,.22);color:#fff}
</style>

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

      <?php if (!$login): ?>
        <div class="kotak kosong"><i>🎫</i>Masuk untuk melihat tiketmu.<br><a class="tombol" href="/login">Masuk / Daftar</a></div>
      <?php else: ?>
        <nav class="tiket-tabs" aria-label="Kategori tiket">
          <a class="tiket-tab <?= $tab === 'proses' ? 'aktif' : '' ?>" href="/tiket?tab=proses">⏳ Proses <span><?= $jmlProses ?></span></a>
          <a class="tiket-tab <?= $tab === 'berhasil' ? 'aktif' : '' ?>" href="/tiket?tab=berhasil">✅ Berhasil <span><?= $jmlBerhasil ?></span></a>
          <a class="tiket-tab <?= $tab === 'dibatalkan' ? 'aktif' : '' ?>" href="/tiket?tab=dibatalkan">❌ Dibatalkan <span><?= $jmlDibatalkan ?></span></a>
        </nav>

        <?php if ($tab === 'proses'): ?>
          <?php if ($jmlProses === 0): ?>
            <div class="kotak kosong"><i>⏳</i>Tidak ada tiket yang sedang diproses.<br><a class="tombol" href="/kereta">Pesan Tiket</a></div>
          <?php else: ?>
            <?php foreach ($menunggu as $m): ?>
              <div class="etiket">
                <div class="kepala" style="background:linear-gradient(120deg,#b45309,#f59e0b)"><span>Menunggu pembayaran</span><b><?= $h($m["kode"]) ?></b></div>
                <div class="rute">
                  <div><small>Asal</small><?= $h($m["asal"]) ?></div>
                  <div>🚆</div>
                  <div style="text-align:right"><small>Tujuan</small><?= $h($m["tujuan"]) ?></div>
                </div>
                <div class="rinci">
                  <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($m["tanggal_berangkat"]))) ?></div>
                  <div><small>Penumpang</small><?= (int)$m["jumlah_penumpang"] ?> orang</div>
                  <div style="text-align:right"><small>Total</small>Rp<?= number_format((int)$m["total"], 0, ",", ".") ?></div>
                </div>
                <div style="padding:0 24px 12px"><a class="tombol penuh" style="text-align:center" href="/bayar?kode=<?= urlencode($m["kode"]) ?>&auto=1">Bayar Sekarang</a></div>
                <form method="POST" action="/bayar" style="padding:0 24px 12px" onsubmit="return confirm('Ganti metode? QR / nomor VA yang lama jangan dibayar lagi.')">
@csrf
                  <input type="hidden" name="aksi" value="ganti">
                  <input type="hidden" name="kode" value="<?= $h($m["kode"]) ?>">
                  <button class="tombol penuh">Ganti Metode Pembayaran</button>
                </form>
                <form method="POST" action="/bayar" onsubmit="return confirm('Batalkan pesanan ini?')">
@csrf
                  <input type="hidden" name="aksi" value="batal">
                  <input type="hidden" name="kode" value="<?= $h($m["kode"]) ?>">
                  <button class="batal">Batalkan Pesanan</button>
                </form>
              </div>
            <?php endforeach; ?>

            <?php foreach ($proses as $x): ?>
              <div class="etiket">
                <div class="kepala"><span><?= $h($x["kelas"] ?? "Antar Kota") ?></span><b><?= $h($x["kode"]) ?></b></div>
                <div class="rute">
                  <div><small>Asal</small><?= $h($x["asal"]) ?></div>
                  <div>🚆</div>
                  <div style="text-align:right"><small>Tujuan</small><?= $h($x["tujuan"]) ?></div>
                </div>
                <div class="rinci">
                  <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($x["tanggal_berangkat"]))) ?></div>
                  <div><small>Penumpang</small><?= (int)$x["jumlah_penumpang"] ?> orang</div>
                  <div style="text-align:right"><small>Total</small>Rp<?= number_format((int)$x["total"], 0, ",", ".") ?></div>
                </div>
                <?php $kunci = kunci_status($x); $st = $STATUS_JALAN[$kunci] ?? $STATUS_JALAN["menunggu_acc"]; ?>
                <div style="margin:0 24px 14px;padding:12px 16px;border-radius:16px;font-weight:800;background:<?= $st[1] ?>;color:<?= $st[2] ?>">
                  <?= $h($st[0]) ?>
                  <small style="color:inherit;opacity:.85"><?= $h(catatan_jalan($x)) ?></small>
                </div>
                <div style="padding:0 24px 12px"><a class="tombol penuh" style="display:block;text-align:center" href="/etiket?kode=<?= urlencode($x["kode"]) ?>">Lihat &amp; Unduh E-Ticket</a></div>
                <form method="POST" onsubmit="return confirm('Batalkan pemesanan ini?')">
@csrf
                  <input type="hidden" name="aksi" value="batal">
                  <input type="hidden" name="id" value="<?= (int)$x["id"] ?>">
                  <button class="batal">Batalkan Pemesanan</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

        <?php elseif ($tab === 'berhasil'): ?>
          <?php if ($jmlBerhasil === 0): ?>
            <div class="kotak kosong"><i>✅</i>Belum ada tiket yang di-ACC petugas.<br><a class="tombol" href="/kereta">Pesan Tiket</a></div>
          <?php else: ?>
            <?php foreach ($berhasil as $x): ?>
              <div class="etiket">
                <div class="kepala" style="background:linear-gradient(120deg,#15803d,#22c55e)"><span><?= $h($x["kelas"] ?? "Antar Kota") ?></span><b><?= $h($x["kode"]) ?></b></div>
                <div class="rute">
                  <div><small>Asal</small><?= $h($x["asal"]) ?></div>
                  <div>🚆</div>
                  <div style="text-align:right"><small>Tujuan</small><?= $h($x["tujuan"]) ?></div>
                </div>
                <div class="rinci">
                  <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($x["tanggal_berangkat"]))) ?></div>
                  <div><small>Penumpang</small><?= (int)$x["jumlah_penumpang"] ?> orang</div>
                  <div style="text-align:right"><small>Total</small>Rp<?= number_format((int)$x["total"], 0, ",", ".") ?></div>
                </div>
                <?php $kunci = kunci_status($x); $st = $STATUS_JALAN[$kunci] ?? $STATUS_JALAN["acc"]; ?>
                <div style="margin:0 24px 14px;padding:12px 16px;border-radius:16px;font-weight:800;background:<?= $st[1] ?>;color:<?= $st[2] ?>">
                  <?= $h($st[0]) ?>
                  <small style="color:inherit;opacity:.85"><?= $h(catatan_jalan($x)) ?></small>
                </div>
                <div style="padding:0 24px 20px"><a class="tombol penuh" style="display:block;text-align:center" href="/etiket?kode=<?= urlencode($x["kode"]) ?>">Lihat &amp; Unduh E-Ticket</a></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

        <?php else: ?>
          <?php if ($jmlDibatalkan === 0): ?>
            <div class="kotak kosong"><i>❌</i>Tidak ada tiket yang dibatalkan atau ditolak.<br><a class="tombol" href="/kereta">Pesan Tiket</a></div>
          <?php else: ?>
            <?php foreach ($dibatalkan as $d): ?>
              <?php
                $ditolakPetugas = ($d["status_acc"] ?? "") === "ditolak";
                $labelJudul = $ditolakPetugas ? "Tiket ditolak" : ($d["status"] === "kedaluwarsa" ? "Kedaluwarsa" : "Dibatalkan");
                $labelKet = $ditolakPetugas ? "Tiket ditolak oleh petugas" : ($d["status"] === "kedaluwarsa" ? "Batas waktu pembayaran habis" : "Pemesanan telah dibatalkan");
              ?>
              <div class="etiket">
                <div class="kepala" style="background:linear-gradient(120deg,#b91c1c,#ef4444)"><span><?= $h($labelJudul) ?></span><b><?= $h($d["kode"]) ?></b></div>
                <div class="rute">
                  <div><small>Asal</small><?= $h($d["asal"]) ?></div>
                  <div>🚆</div>
                  <div style="text-align:right"><small>Tujuan</small><?= $h($d["tujuan"]) ?></div>
                </div>
                <div class="rinci">
                  <div><small>Berangkat</small><?= $h(date("d M Y", strtotime($d["tanggal_berangkat"]))) ?></div>
                  <div><small>Penumpang</small><?= (int)$d["jumlah_penumpang"] ?> orang</div>
                  <div style="text-align:right"><small>Total</small>Rp<?= number_format((int)$d["total"], 0, ",", ".") ?></div>
                </div>
                <div style="margin:0 24px 14px;padding:12px 16px;border-radius:16px;font-weight:800;background:#fff1f0;color:#c92a2a">
                  <?= $h($labelKet) ?>
                  <small style="color:inherit;opacity:.85">Silakan reservasi kembali.</small>
                </div>
                <div style="padding:0 24px 20px"><a class="tombol penuh" style="display:block;text-align:center" href="/kereta">Reservasi Kembali</a></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

@endsection
