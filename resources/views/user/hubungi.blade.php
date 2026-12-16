@extends('layouts.app', [
    'judulHalaman' => 'Hubungi Kami - Arrivo',
    'menuAktif'    => '',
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

  <div class="isi">
    <div class="wadah">
      <?php if ($flash): ?><div class="alert <?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

      <div class="kotak isi-penuh" style="margin-bottom:18px">
        <h3>✉️ Kirim Pesan / Laporan ke Arrivo</h3>
        <p style="color:var(--abu);margin-top:4px;font-size:14px">
          Pesan kamu akan langsung dikirim ke email resmi <b>arrivo.789@gmail.com</b>.
        </p>

        <form method="POST" action="/hubungi" style="margin-top:16px">
          @csrf
          <label for="nama">Nama lengkap</label>
          <input id="nama" name="nama" value="<?= $h($old['nama'] ?? '') ?>" placeholder="Nama kamu" required>

          <label for="email">Email balasan</label>
          <input id="email" type="email" name="email" value="<?= $h($old['email'] ?? '') ?>" placeholder="nama@email.com" required>

          <label for="subjek">Subjek</label>
          <input id="subjek" name="subjek" value="<?= $h($old['subjek'] ?? 'Laporan / Bantuan Arrivo') ?>" placeholder="Judul laporan atau pertanyaan" required>

          <label for="pesan">Pesan / Laporan</label>
          <textarea id="pesan" name="pesan" rows="5" placeholder="Ceritakan kendala atau laporanmu di sini..." required style="width:100%;padding:14px 16px;border-radius:16px;border:2px solid #d6ddee;font:inherit;resize:vertical"><?= $h($old['pesan'] ?? '') ?></textarea>

          <button class="tombol penuh" style="margin-top:16px">Kirim ke arrivo.789@gmail.com</button>
        </form>
      </div>

      <div class="kotak isi-penuh" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <div>
          <b>Ingin kirim lewat aplikasi Gmail langsung?</b>
          <div style="font-size:13px;color:var(--abu);margin-top:2px">Jika browser kamu sudah login Gmail, bisa langsung buka Compose.</div>
        </div>
        <a class="tombol" href="https://mail.google.com/mail/?view=cm&to=arrivo.789@gmail.com&su=Laporan%20/%20Bantuan%20Arrivo" target="_blank" rel="noopener">Buka Gmail</a>
      </div>
    </div>
  </div>

@endsection
