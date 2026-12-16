<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk / Daftar - Arrivo</title>
<link rel="stylesheet" href="/css/style.css?v=2">
</head>
<body>
<div class="box">
  <img src="/img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Arrivo</h1>
  <p class="sub">Pesan mudah, tiba tepat waktu.</p>

  <div class="tabs">
    <button type="button" class="tab {{ $tab === 'masuk' ? 'on' : '' }}" onclick="ganti('masuk')" id="tab-masuk">Masuk</button>
    <button type="button" class="tab {{ $tab === 'daftar' ? 'on' : '' }}" onclick="ganti('daftar')" id="tab-daftar">Daftar</button>
  </div>

  @if ($pesan)
    <div class="pesan {{ $tipe }}">{{ $pesan }}</div>
  @endif

  <form method="POST" action="/login" id="form-masuk" class="{{ $tab === 'masuk' ? '' : 'hide' }}">
    @csrf
    <input type="hidden" name="aksi" value="login">
    <label>Email</label>
    <input type="email" name="email" placeholder="nama@email.com" required>
    <label>Kata sandi</label>
    <input type="password" name="password" placeholder="Kata sandi" required>
    <button class="btn">Masuk</button>
  </form>

  <form method="POST" action="/login" id="form-daftar" class="{{ $tab === 'daftar' ? '' : 'hide' }}">
    @csrf
    <input type="hidden" name="aksi" value="daftar">
    <label>Nama lengkap</label>
    <input type="text" name="nama" placeholder="Nama sesuai KTP" value="{{ old('nama', request('nama')) }}" required>
    <label>Email</label>
    <input type="email" name="email" placeholder="nama@email.com" value="{{ old('email', request('email')) }}" required>
    <label>No. HP</label>
    <input type="tel" name="no_hp" placeholder="08xxxxxxxxxx" value="{{ old('no_hp', request('no_hp')) }}" required>
    <label>Kata sandi</label>
    <input type="password" name="password" placeholder="Minimal 6 karakter" required>
    <label>Ulangi kata sandi</label>
    <input type="password" name="password2" placeholder="Ulangi kata sandi" required>
    <button class="btn">Buat akun</button>
  </form>

  <p class="foot"><a href="/lupa">Lupa kata sandi?</a></p>
  <p class="foot" style="margin-top:8px"><a href="/">&larr; Masuk ke Halaman Utama</a></p>
</div>

<script>
function ganti(t) {
  document.getElementById("form-masuk").classList.toggle("hide", t !== "masuk");
  document.getElementById("form-daftar").classList.toggle("hide", t !== "daftar");
  document.getElementById("tab-masuk").classList.toggle("on", t === "masuk");
  document.getElementById("tab-daftar").classList.toggle("on", t === "daftar");
}
</script>
</body>
</html>
