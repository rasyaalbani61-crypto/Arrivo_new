<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi Admin - Arrivo</title>
<link rel="stylesheet" href="/css/style.css?v=3">
</head>
<body>
<div class="box">
  <img src="/img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Verifikasi admin</h1>
  <p class="sub">Kode 6 digit dikirim ke <b>{{ $tampilKe }}</b></p>

  @if ($pesan)<div class="pesan {{ $tipe }}">{{ $pesan }}</div>@endif

  <form method="POST" action="/admin/otp">
    @csrf
    <input type="hidden" name="aksi" value="verifikasi">
    <label>Kode OTP</label>
    <input type="text" name="otp" maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="123456"
           autocomplete="one-time-code" autofocus style="text-align:center;letter-spacing:8px;font-size:20px" required>
    <button class="btn">Verifikasi</button>
  </form>

  <form method="POST" action="/admin/otp" style="margin-top:6px">
    @csrf
    <input type="hidden" name="aksi" value="kirim_ulang">
    <p class="foot" style="margin-top:12px"><button style="background:none;border:0;color:#ffd0a8;cursor:pointer;font:inherit;text-decoration:underline">Kirim ulang kode</button></p>
  </form>
  <p class="foot"><a href="/admin/otp?batal=1">&larr; Batal, kembali ke halaman masuk</a></p>
</div>
</body>
</html>
