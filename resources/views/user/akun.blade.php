@extends('layouts.app', [
    'judulHalaman' => 'Akun - Arrivo',
    'menuAktif'    => 'akun',
    'cssHalaman'   => 'akun',
    'login'        => true,
    'nama'         => $namaTampil,
    'sapaKecil'    => 'Pengaturan',
    'sapaBesar'    => 'Akun saya',
    'temaBeranda'  => true,
])

@section('content')
  <div class="isi">
    <section class="profil">
      <div class="avatar">{{ $inisial }}</div>
      <div>
        <h2>{{ $namaTampil }}</h2>
        <small>{{ $user['email'] ?? '' }}</small>
      </div>
    </section>

    <section class="kotak">
      <h3>Data diri</h3>
      <div class="data"><span>Nama lengkap</span><b>{{ $namaTampil }}</b></div>
      <div class="data"><span>Email</span><b>{{ $user['email'] ?? '-' }}</b></div>
      @if (!$isAdmin)
      <div class="data"><span>No. HP</span><b>{{ ($user['no_hp'] ?? '') ?: '-' }}</b></div>
      @endif
      <div class="data"><span>Bergabung sejak</span><b>{{ $gabung }}</b></div>
    </section>

    <section class="kotak">
      @if ($isAdmin)
      <a class="pilih" href="/admin"><i>🛡️</i>Panel Persetujuan Tiket<em>&rsaquo;</em></a>
      <a class="pilih" href="/admin/scan"><i>📷</i>Scan / Cek Tiket<em>&rsaquo;</em></a>
      @else
      <a class="pilih" href="/riwayat#member"><i>🏅</i>Riwayat &amp; Tingkat Member<em>&rsaquo;</em></a>
      <a class="pilih" href="/tiket"><i>🎫</i>Tiket saya<em>&rsaquo;</em></a>
      <a class="pilih" href="/lupa"><i>🔒</i>Ubah kata sandi<em>&rsaquo;</em></a>
      <a class="pilih" href="/hubungi"><i>✉️</i>Pusat bantuan<em>&rsaquo;</em></a>
      @endif
    </section>

    <form class="keluar" method="post" action="/akun" onsubmit="return confirm('Yakin ingin keluar dari akun?')">
      @csrf
      <button type="submit" name="keluar" value="1">Keluar</button>
    </form>
  </div>
@endsection
