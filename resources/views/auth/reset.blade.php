<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atur Ulang Kata Sandi - Arrivo</title>
<link rel="stylesheet" href="/css/style.css?v=3">
</head>
<body>
<div class="box">
  <img src="/img/logo.png" alt="Logo Arrivo" class="logo">
  <h1>Atur ulang kata sandi</h1>
  <p class="sub">Buat kata sandi baru untuk <b>{{ $email }}</b></p>

  @if ($pesan)<div class="pesan {{ $tipe }}">{{ $pesan }}</div>@endif

  <form method="POST" action="/reset">
    @csrf
    <label>Kata sandi baru</label>
    <input type="password" name="password" placeholder="Minimal 6 karakter" required>
    <label>Konfirmasi kata sandi</label>
    <input type="password" name="konfirmasi" placeholder="Ulangi kata sandi" required>
    <button class="btn">Simpan kata sandi</button>
  </form>
  <p class="foot"><a href="/login">&larr; Kembali ke halaman masuk</a></p>
</div>
</body>
</html>
