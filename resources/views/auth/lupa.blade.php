<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lupa Kata Sandi - Arrivo</title>
<link rel="stylesheet" href="/css/style.css?v=3">
</head>
<body>
<div class="box">
  <img src="/img/logo.png" alt="Logo Arrivo" class="logo">

  @if ($step === 1)
    <h1>Lupa kata sandi</h1>
    <p class="sub">Masukkan email akunmu, kami kirim kode OTP untuk mengatur ulang kata sandi.</p>
    @if ($pesan)<div class="pesan {{ $tipe }}">{{ $pesan }}</div>@endif
    <form method="POST" action="/lupa">
      @csrf
      <label>Email</label>
      <input type="email" name="email" placeholder="nama@email.com" value="{{ request('email') }}" required>
      <button class="btn" name="kirim" value="1">Kirim kode</button>
    </form>
  @else
    <h1>Masukkan kode OTP</h1>
    <p class="sub">Kode 6 digit dikirim ke <b>{{ session('reset_email') }}</b></p>
    @if ($pesan)<div class="pesan {{ $tipe }}">{{ $pesan }}</div>@endif
    <form method="POST" action="/lupa">
      @csrf
      <label>Kode OTP</label>
      <input type="text" name="otp" maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="123456" style="text-align:center;letter-spacing:8px;font-size:20px" required>
      <button class="btn" name="verifikasi" value="1">Verifikasi</button>
    </form>
    <p class="foot"><a href="/lupa?ulang=1">Ganti email / kirim ulang</a></p>
  @endif

  <p class="foot"><a href="/login">&larr; Kembali ke halaman masuk</a></p>
</div>
</body>
</html>
