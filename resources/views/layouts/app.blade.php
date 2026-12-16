@php
$loginMenu = !empty($login);
$isAdmin = session()->has('admin_id');
$temaBeranda = !empty($temaBeranda);
if ($temaBeranda) $fontTambahan = true;
$menuAktif = $menuAktif ?? '';
if ($isAdmin) {
    $menu = [
        'beranda' => ['/admin', '🏠', 'Beranda'],
        'akun'    => ['/akun',  '👤', 'Akun'],
    ];
} else {
    $menu = [
        'beranda' => ['/beranda', '🏠', 'Beranda'],
        'kereta'  => ['/kereta',  '🚆', 'Kereta'],
        'tiket'   => ['/tiket',   '🎫', 'Tiket Saya'],
        'promo'   => ['/promo',   '🏷️', 'Promo'],
        'akun'    => [$loginMenu ? '/akun' : '/login', '👤', 'Akun'],
    ];
}
if ($temaBeranda && !isset($topbarHtml)) {
    $namaBar = $isAdmin
        ? trim($nama ?? (session('admin_nama') ?? 'Admin'))
        : ($loginMenu ? trim($nama ?? (session('user_nama') ?? 'Pengguna')) : 'Tamu');
    if ($namaBar === '') $namaBar = $isAdmin ? 'Admin' : 'Pengguna';
    $inisial = mb_strtoupper(mb_substr($namaBar, 0, 1));
    $linkTopWa = $linkBantuan ?? '/hubungi';
    $linkBerandaTop = $isAdmin ? '/admin' : '/beranda';
    $linkAkunTop = ($loginMenu || $isAdmin) ? '/akun' : '/login';
    ob_start(); ?>
<header class="topbar">
  <div class="tb-kiri">
    <a class="tb-chip tb-nama" href="<?= $linkAkunTop ?>" title="<?= htmlspecialchars($namaBar) ?>">
      <b class="tb-avatar"><?= htmlspecialchars($inisial) ?></b><span><?= htmlspecialchars($namaBar) ?></span>
    </a>
    <a class="tb-chip tb-merek" href="<?= $linkBerandaTop ?>" aria-label="Arrivo, ke beranda">
      <img src="/img/logo.png" alt=""><span>Arrivo</span>
    </a>
  </div>
  <div class="tb-kanan">
    <?php if (!$loginMenu && !$isAdmin): ?><a class="tb-chip tb-masuk" href="/login">Masuk</a><?php endif; ?>
    <a class="tb-wa" href="<?= htmlspecialchars($linkTopWa) ?>"<?= str_starts_with($linkTopWa, 'http') ? ' target="_blank" rel="noopener"' : '' ?> aria-label="Hubungi kami lewat Email">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2Zm0 4-8 5-8-5V6l8 5 8-5v2Z"/></svg>
      <span>Hubungi kami</span>
    </a>
  </div>
</header>
<?php $topbarHtml = ob_get_clean();
}
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $judulHalaman ?? 'Arrivo' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;700;800&display=swap" rel="stylesheet">
@if (!empty($fontTambahan))
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
@endif
<link rel="stylesheet" href="/css/app.css?v={{ @filemtime(public_path('css/app.css')) }}">
@if (!empty($cssHalaman))
<link rel="stylesheet" href="/css/{{ $cssHalaman }}.css?v={{ @filemtime(public_path('css/' . $cssHalaman . '.css')) }}">
@endif
@if ($temaBeranda)
<link rel="stylesheet" href="/css/tema_beranda.css?v={{ @filemtime(public_path('css/tema_beranda.css')) }}">
@endif
{!! $headTambahan ?? '' !!}
</head>
<body{!! $temaBeranda ? ' class="tema-beranda"' : '' !!}>

<button class="burger" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-samping"><i></i><i></i><i></i></button>

{!! $topbarHtml ?? '' !!}

<aside class="side" id="menu-samping" aria-label="Menu utama">
  <div class="merek"><img src="/img/logo.png" alt="Logo Arrivo">Arrivo</div>
  <nav class="menu">
@php $n = 0; @endphp
@foreach ($menu as $kode => $m)
@php $n++; @endphp
    <a{!! $kode === $menuAktif ? ' class="aktif"' : '' !!} style="--n:{{ $n }}" href="{{ $m[0] }}"><span>{{ $m[1] }}</span>{{ $m[2] }}</a>
@endforeach
  </nav>
  <div class="bantuan">
    <b>Butuh bantuan?</b>
    Tim kami siap membantu perjalananmu.
    <a href="{{ $linkBantuan ?? '/hubungi' }}"{!! isset($linkBantuan) && str_starts_with($linkBantuan, 'http') ? ' target="_blank" rel="noopener"' : '' !!}>Hubungi kami</a>
  </div>
</aside>

<main class="utama">

@if (empty($heroSendiri))
  <header class="hero">
    <div class="sapa">
      <small>{!! $sapaKecil ?? '' !!}</small>
      <h1>{!! $sapaBesar ?? '' !!}</h1>
    </div>
    {!! $heroKanan ?? '' !!}
    <svg class="rel" viewBox="0 0 1000 150" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,255,255,.22)" stroke-width="10"/>
      <path d="M0 120 C 250 40, 500 150, 1000 50" stroke="rgba(255,138,61,.75)" stroke-width="3" stroke-dasharray="2 14" stroke-linecap="round"/>
    </svg>
  </header>
@endif

@yield('content')

</main>

<script>
  const side = document.querySelector(".side"), burger = document.querySelector(".burger");
  function menu(buka){
    side.classList.toggle("buka", buka);
    document.body.classList.toggle("buka", buka);
    burger.setAttribute("aria-expanded", buka);
    burger.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
  }
  burger.onclick = () => menu(!side.classList.contains("buka"));
  document.addEventListener("keydown", e => { if (e.key === "Escape" && side.classList.contains("buka")) menu(false); });
</script>
@stack('scripts')
</body>
</html>
