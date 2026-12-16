@extends('layouts.app', [
    'judulHalaman' => 'Admin - Arrivo',
    'menuAktif'    => 'beranda',
    'cssHalaman'   => 'beranda',
    'heroSendiri'  => true,
    'fontTambahan' => true,
    'login'        => true,
    'nama'         => $namaAdmin,
])

@section('content')
@php
$h = fn ($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$pilStatus = function ($r) {
    if ($r['status'] !== 'berhasil' && ($r['status_acc'] ?? '') !== 'ditolak') {
        return ['Batal', 'merah'];
    }
    if (($r['status_acc'] ?? 'menunggu') === 'acc') return ['Ter-ACC', 'hijau'];
    if (($r['status_acc'] ?? 'menunggu') === 'ditolak') return ['Ditolak', 'merah'];
    return ['Menunggu ACC', 'kuning'];
};
$namaPenumpang = function ($r) {
    $p = json_decode($r['penumpang'] ?? '[]', true);
    if (is_array($p) && !empty($p[0]['nama'])) {
        return $p[0]['nama'] . (count($p) > 1 ? ' (+' . (count($p) - 1) . ')' : '');
    }
    return $r['nama_pemesan'] ?: ($r['akun_nama'] ?: '-');
};
$qs = fn ($t) => '/admin?tab=' . urlencode($t) . ($cari !== '' ? '&q=' . urlencode($cari) : '') . '#acc';
$STASIUN_HERO = [
    ['nama' => 'Gambir', 'kota' => 'Jakarta', 'foto' => '/img/stasiun_gambir.jpeg',
     'ket' => 'Pintu gerbang kereta jarak jauh ibu kota. Stasiun pertama dibuka tahun 1871; gedung yang sekarang dibangun 1988 sampai 1992 dengan atap bergaya joglo dan berdiri di atas jalur layang.',
     'fakta' => ['+16 m dpl', 'Dibuka 1871', '4 jalur']],
    ['nama' => 'Bandung', 'kota' => 'Jawa Barat', 'foto' => '/img/stasiun_bandung.jpeg',
     'ket' => 'Stasiun terbesar di Kota Bandung. Dibuka 17 Mei 1884 dan dirombak pada 1927 sampai 1928, sehingga nuansa kolonialnya masih terasa. Tercatat sebagai stasiun pertama di Indonesia dengan sinyal listrik.',
     'fakta' => ['+709 m dpl', 'Dibuka 1884', '7 peron']],
    ['nama' => 'Yogyakarta', 'kota' => 'DI Yogyakarta', 'foto' => '/img/stasiun_jogja.jpeg',
     'ket' => 'Dikenal sebagai Stasiun Tugu, tepat di ujung Jalan Malioboro. Dibuka 20 Juli 1887 bersama jalur Cilacap sampai Yogyakarta dan kini berstatus cagar budaya. Tugu sendiri berarti monumen.',
     'fakta' => ['+113 m dpl', 'Dibuka 1887', 'Cagar budaya']],
    ['nama' => 'Surabaya Gubeng', 'kota' => 'Jawa Timur', 'foto' => '/img/stasiun_gubeng.jpeg',
     'ket' => 'Stasiun terbesar di Surabaya dan Jawa Timur. Dibuka 16 Mei 1878. Bangunan lama bergaya chalet di sisi barat dilindungi sebagai cagar budaya, sedangkan gedung baru di sisi timur selesai tahun 1996.',
     'fakta' => ['+5 m dpl', 'Dibuka 1878', '6 jalur']],
];
@endphp

  <section class="sh" id="heroStasiun" aria-label="Stasiun ternama Indonesia">
    <img class="sh-bg intro on" src="/img/halaman_utama.png" alt="" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
    @foreach ($STASIUN_HERO as $s)
      <img class="sh-bg" src="{{ $s['foto'] }}" alt="Stasiun {{ $s['nama'] }}" decoding="async" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
    @endforeach

    <div class="sh-teks-wrap">
      <div class="sh-teks on">
        <div class="sh-kicker">Panel Admin</div>
        <h1>{{ $namaAdmin }}</h1>
        <p>Ketuk salah satu stasiun ternama untuk mengenalnya lebih dekat.</p>
      </div>
      @foreach ($STASIUN_HERO as $s)
        <div class="sh-teks">
          <div class="sh-kicker">Stasiun &middot; {{ $s['kota'] }}</div>
          <h2>{{ $s['nama'] }}</h2>
          <p>{{ $s['ket'] }}</p>
          <div class="sh-chips">@foreach ($s['fakta'] as $f)<span class="sh-chip">{{ $f }}</span>@endforeach</div>
        </div>
      @endforeach
    </div>

    <div class="sh-thumbs">
      <div class="sh-label">Jelajahi stasiun</div>
      <div class="sh-row" role="group" aria-label="Pilih stasiun">
        @foreach ($STASIUN_HERO as $s)
          <button type="button" class="sh-thumb" aria-pressed="false" aria-label="Stasiun {{ $s['nama'] }}">
            <img src="{{ $s['foto'] }}" alt="" decoding="async" onerror="this.onerror=null;this.src='/img/kereta.jpg'">
            <span>{{ $s['nama'] }}<small>{{ $s['kota'] }}</small></span>
          </button>
        @endforeach
      </div>
    </div>
    <a class="sh-scroll" href="#isiBeranda" aria-label="Geser ke bawah">Geser<i></i></a>
  </section>

  <div class="isi" id="isiBeranda">
    <link rel="stylesheet" href="/css/admin.css?v=8">

    <section class="adm" id="acc">
      <div class="adm-atas">
        <div class="adm-kepala">
          <div>
            <span class="adm-kecil">Panel Admin</span>
            <h2>Persetujuan tiket</h2>
            <p>Setujui atau tolak tiket penumpang yang masuk.</p>
          </div>
          <a class="adm-scan" href="/admin/scan"><i>📷</i> Scan / Cek Tiket</a>
        </div>
        <div class="adm-stat">
          <div><small>Menunggu ACC</small><strong>{{ $hit['menunggu'] }}</strong></div>
          <div><small>Tiket Ter-ACC</small><strong>{{ $hit['acc'] }}</strong></div>
          <div><small>Ditolak / Batal</small><strong>{{ $hit['batal'] }}</strong></div>
          <div><small>Total Tiket Masuk</small><strong>{{ $hit['total'] }}</strong></div>
        </div>
      </div>

      @if ($flash)<div class="adm-alert {{ $flash[0] }}">{{ $flash[1] }}</div>@endif

      <div class="adm-kartu adm-utama">
        <div class="adm-alat">
          <nav class="adm-tab">
            @foreach ($TAB as $k => $label)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ $qs($k) }}">{{ $label }}</a>@endforeach
          </nav>
          <form class="adm-cari" method="GET" action="/admin#acc">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="q" value="{{ $cari }}" placeholder="Cari kode booking, nama, rute...">
            <button class="adm-btn">Cari</button>
          </form>
        </div>
        <div class="adm-gulir">
          <table class="adm-tabel">
            <thead><tr><th>ID</th><th>Kode</th><th>Penumpang</th><th>Rute / Kereta</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($baris as $r)
              @php $p = $pilStatus($r); $menunggu = $r['status'] === 'berhasil' && ($r['status_acc'] ?? 'menunggu') === 'menunggu'; @endphp
              <tr>
                <td>#{{ (int) $r['id'] }}</td>
                <td class="kode">{{ $r['kode'] }}</td>
                <td>{{ $namaPenumpang($r) }}</td>
                <td>{{ $r['asal'] }} &rarr; {{ $r['tujuan'] }}</td>
                <td>{{ $r['tanggal_berangkat'] }}</td>
                <td><span class="adm-pil {{ $p[1] }}">{{ $p[0] }}</span></td>
                <td><div class="adm-aksi">
                  @if ($menunggu)
                    <form method="POST" action="/admin">@csrf<input type="hidden" name="id" value="{{ (int) $r['id'] }}"><input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="q" value="{{ $cari }}"><input type="hidden" name="aksi" value="acc"><button class="adm-btn hijau">ACC</button></form>
                    <form method="POST" action="/admin" onsubmit="return confirm('Tolak tiket {{ $r['kode'] }}? Tiket akan dibatalkan.')">@csrf<input type="hidden" name="id" value="{{ (int) $r['id'] }}"><input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="q" value="{{ $cari }}"><input type="hidden" name="aksi" value="tolak"><button class="adm-btn merah">Tolak</button></form>
                  @endif
                </div></td>
              </tr>
            @empty
              <tr><td colspan="7" class="adm-kosong">Tidak ada tiket di sini.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="adm-dua">
        <div class="adm-kartu">
          <h3>Aktivitas Admin Terakhir</h3>
          <p class="adm-sub">Catatan aksi sesi ini.</p>
          @if (empty($log))<p class="adm-sub">Belum ada aksi ACC atau Tolak pada sesi ini.</p>
          @else<ul class="adm-log">@foreach ($log as $l)<li><span><b>{{ $l[1] }}</b> &middot; {{ $l[2] }}</span><span class="adm-sub">{{ $l[0] }}</span></li>@endforeach</ul>@endif
        </div>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
<script>
(function () {
  var hero = document.getElementById("heroStasiun");
  if (!hero) return;
  var bgs = hero.querySelectorAll(".sh-bg"), teks = hero.querySelectorAll(".sh-teks"), thumbs = hero.querySelectorAll(".sh-thumb");
  function pilih(i) {
    [].forEach.call(bgs, function (b, k) { b.classList.toggle("on", k === i + 1); });
    [].forEach.call(teks, function (t, k) { t.classList.toggle("on", k === i + 1); });
    [].forEach.call(thumbs, function (t, k) { t.classList.toggle("aktif", k === i); t.setAttribute("aria-pressed", k === i); });
  }
  [].forEach.call(thumbs, function (t, k) {
    t.addEventListener("click", function () { pilih(t.classList.contains("aktif") ? -1 : k); });
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") pilih(-1); });
})();
</script>
@endpush
