@extends('layouts.app', [
    'judulHalaman' => 'Promo - Arrivo',
    'menuAktif'    => 'promo',
    'cssHalaman'   => 'promo',
    'temaBeranda'  => true,
    'heroSendiri'  => false,
    'login'        => ($login ?? false),
    'nama'         => ($nama ?? session("user_nama", "")),
])

@section('content')
<?php
$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
$kat = $_GET['kat'] ?? 'semua'; $daftarPromo = array_filter($PROMO, fn($p) => $kat === 'semua' || $p['kategori'] === $kat);
?>


  <div class="isi">
<?php if ($detail):
    $st = (fn($p) => date("Y-m-d") > $p["sampai"] ? "berakhir" : (date("Y-m-d") < $p["mulai"] ? "segera" : "aktif"))($detail);
    $sudah = isset($klaim[$id]);
    $target = (int)($detail["target"] ?? 0);
    $jumlah = ($sudah && $target) ? min($target, $progresKlaim ?? 0) : 0;
?>
    <div class="wadah lebar">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <a class="balik" href="/promo">&larr; Semua promo</a>

      <article class="detail kotak">
        <img class="detail-gbr" src="<?= $h($detail["gambar"]) ?>" alt="<?= $h($detail["judul"]) ?>" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
        <div class="detail-isi">
          <div class="lencana-baris">
            <span class="lencana <?= $h($detail["kategori"]) ?>"><?= $h($detail["label"]) ?></span>
            <?php if ($st === "berakhir"): ?><span class="lencana habis">Berakhir</span>
            <?php elseif ($st === "belum"): ?><span class="lencana segera">Segera hadir</span><?php endif; ?>
          </div>
          <h2><?= $h($detail["judul"]) ?></h2>
          <p class="isi-teks"><?= $h($detail["deskripsi"]) ?></p>

          <div class="info">
            <div><small>Hadiah</small><b><?= $h($detail["hadiah"]) ?></b></div>
            <div><small>Periode</small><b><?= $h(\App\Services\PromoDataService::tglIndo($detail["mulai"])) ?> - <?= $h(\App\Services\PromoDataService::tglIndo($detail["sampai"])) ?></b></div>
            <div><small>Kode promo</small><b class="kode"><?= $h($detail["kode"]) ?></b></div>
          </div>

          <?php if ($sudah && $target): ?>
            <div class="progres">
              <div class="progres-atas"><b>Progres pembelianmu</b><span><?= $jumlah ?> / <?= $target ?> tiket</span></div>
              <div class="bar"><i style="width:<?= (int)round($jumlah / $target * 100) ?>%"></i></div>
              <small><?= $jumlah >= $target
                    ? "Target tercapai! Cashback diproses ke DANA dengan nomor " . $h($u["no_hp"]) . "."
                    : "Pesan " . ($target - $jumlah) . " tiket lagi untuk mendapatkan " . $h($detail["hadiah"]) . "." ?></small>
            </div>
          <?php endif; ?>

          <div class="aksi-klaim">
            <?php if ($st === "berakhir"): ?>
              <button class="tombol nonaktif" disabled>Promo telah berakhir</button>
            <?php elseif ($st === "belum"): ?>
              <button class="tombol nonaktif" disabled>Promo belum dimulai</button>
            <?php elseif (!$login): ?>
              <a class="tombol penuh" href="/promo?id=<?= urlencode($id) ?>&amp;klaim=1">Klaim Promo</a>
            <?php elseif ($sudah): ?>
              <button class="tombol sukses" disabled>&#10003; Promo sudah diklaim</button>
              <a class="tombol-garis" href="/kereta">Pesan tiket sekarang</a>
            <?php else: ?>
              <form method="POST">
@csrf
                <input type="hidden" name="aksi" value="klaim">
                <input type="hidden" name="id" value="<?= $h($id) ?>">
                <input type="hidden" name="csrf" value="<?= $h(csrf_token()) ?>">
                <button class="tombol penuh">Klaim Promo</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>

      <section class="kotak isi-penuh syarat">
        <h3>Syarat &amp; ketentuan</h3>
        <ol class="daftar">
          <?php foreach (array_merge($detail["syarat"], $SYARAT_UMUM) as $s): ?><li><?= $h($s) ?></li><?php endforeach; ?>
        </ol>
      </section>

      <div class="seksi-kecil">Promo lainnya</div>
      <div class="kisi kecil">
        <?php $n = 0; foreach ($PROMO as $k => $p): if ($k === $id) continue; if (++$n > 3) break; ?>
          <a class="kartu" href="/promo?id=<?= urlencode($k) ?>">
            <img class="gbr" src="<?= $h($p["gambar"]) ?>" alt="" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
            <p><?= $h($p["judul"]) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

<?php else: ?>
    <div class="wadah lebar">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
      <div class="kotak filter" role="tablist" aria-label="Filter promo">
        <button type="button" class="chip on" data-kat="semua">Semua</button>
        <button type="button" class="chip" data-kat="cashback">Cashback</button>
        <button type="button" class="chip" data-kat="diskon">Diskon</button>
        <button type="button" class="chip" data-kat="member">Member &amp; Spesial</button>
        <?php if (!$login): ?><span class="filter-info">&#128274; Login untuk bisa klaim promo</span>
        <?php else: ?><span class="filter-info">Halo, <?= $h(strtok($nama, " ")) ?>! <?= count($klaim) ?> promo sudah kamu klaim</span><?php endif; ?>
      </div>

      <div class="kisi promo-kisi">
        <?php foreach ($PROMO as $k => $p): $st = (fn($p) => date("Y-m-d") > $p["sampai"] ? "berakhir" : (date("Y-m-d") < $p["mulai"] ? "segera" : "aktif"))($p); ?>
          <a class="kartu<?= $st === "berakhir" ? " berakhir" : "" ?>" data-kat="<?= $h($p["kategori"]) ?>" href="/promo?id=<?= urlencode($k) ?>">
            <div class="gbr-wrap">
              <img class="gbr" src="<?= $h($p["gambar"]) ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
              <?php if (isset($klaim[$k])): ?><span class="stempel">&#10003; Diklaim</span><?php endif; ?>
            </div>
            <p><?= $h($p["judul"]) ?></p>
            <small class="ringkas"><?= $h($p["ringkas"]) ?></small>
            <small class="periode">&#128197; s.d. <?= $h(\App\Services\PromoDataService::tglIndo($p["sampai"])) ?><?= $st === "berakhir" ? " &middot; Berakhir" : "" ?></small>
          </a>
        <?php endforeach; ?>
      </div>

      <section id="tukar-poin" class="kotak isi-penuh" style="margin-top:28px;padding:24px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
          <div>
            <h3 style="margin:0;font-size:20px">🪙 Tukar Poin Arrivo ke Saldo ArrivoPay</h3>
            <p style="margin:4px 0 0;color:var(--abu);font-size:14px">Kurs standar: <b>1 poin = <?= $h(\App\Services\DompetService::fmtRp(\App\Services\DompetService::POIN_NILAI_RP)) ?></b> &middot; Minimal penukaran <b><?= number_format(\App\Services\DompetService::TUKAR_MIN, 0, ",", ".") ?> poin</b>.</p>
          </div>
          <?php if ($login): ?>
            <div style="text-align:right">
              <div style="font-size:13px;color:var(--abu)">Poin kamu</div>
              <b style="font-size:20px;color:#b45309">🪙 <?= number_format($poin, 0, ",", ".") ?> poin</b>
              <div style="font-size:12px;color:var(--abu)">Saldo: <?= $h(\App\Services\DompetService::fmtRp($saldo)) ?></div>
            </div>
          <?php else: ?>
            <a class="tombol" href="/login?perlu=1">Masuk untuk Tukar Poin</a>
          <?php endif; ?>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-top:14px">
          <?php foreach ($PRICELIST_POIN as $pk): $cukup = $login && $poin >= $pk['poin']; ?>
            <div style="border:1.5px solid #d6ddee;border-radius:18px;padding:16px;background:rgba(255,255,255,.72);display:flex;flex-direction:column;justify-content:space-between;gap:10px">
              <div>
                <small style="display:inline-block;padding:3px 10px;border-radius:999px;background:#fff4cc;color:#a16207;font-weight:700;font-size:11px"><?= $h($pk['label']) ?></small>
                <div style="font-size:20px;font-weight:800;color:var(--navy);margin-top:8px"><?= $h(\App\Services\DompetService::fmtRp($pk['saldo'])) ?></div>
                <div style="font-size:13px;color:var(--abu);margin-top:2px">Tukar <b><?= number_format($pk['poin'], 0, ",", ".") ?> poin</b></div>
              </div>
              <?php if (!$login): ?>
                <a class="tombol" style="text-align:center;padding:10px 12px;font-size:13px" href="/login?perlu=1">Masuk &amp; Tukar</a>
              <?php elseif ($cukup): ?>
                <form method="POST" action="/promo" onsubmit="return confirm('Tukar <?= number_format($pk['poin'], 0, ',', '.') ?> poin menjadi saldo ArrivoPay <?= $h(\App\Services\DompetService::fmtRp($pk['saldo'])) ?>?')">
                  @csrf
                  <input type="hidden" name="aksi" value="tukar_poin">
                  <input type="hidden" name="poin" value="<?= (int)$pk['poin'] ?>">
                  <button class="tombol penuh" style="padding:10px 12px;font-size:13px">Tukar Sekarang</button>
                </form>
              <?php else: ?>
                <button type="button" class="tombol nonaktif" style="width:100%;padding:10px 12px;font-size:13px;opacity:.6;cursor:not-allowed" disabled>Poin Belum Cukup</button>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($login && $poin >= \App\Services\DompetService::TUKAR_MIN): ?>
          <form method="POST" action="/promo" style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            @csrf
            <input type="hidden" name="aksi" value="tukar_poin">
            <input type="number" name="poin" min="<?= \App\Services\DompetService::TUKAR_MIN ?>" max="<?= $poin ?>" value="<?= \App\Services\DompetService::TUKAR_MIN ?>" style="flex:1;min-width:180px;margin:0" placeholder="Jumlah poin custom">
            <button class="tombol">Tukar Nominal Custom</button>
          </form>
        <?php endif; ?>
      </section>
    </div>

<script>
document.querySelectorAll(".chip").forEach(function (c) {
  c.addEventListener("click", function () {
    document.querySelectorAll(".chip").forEach(function (x) { x.classList.toggle("on", x === c); });
    var kat = c.dataset.kat;
    document.querySelectorAll(".promo-kisi .kartu").forEach(function (k) {
      k.style.display = (kat === "semua" || k.dataset.kat === kat) ? "" : "none";
    });
  });
});
</script>
<?php endif; ?>
  </div>


@endsection
