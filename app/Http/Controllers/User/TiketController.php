<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\DompetService;
use App\Services\MidtransService;
use App\Services\PromoDataService;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class TiketController extends Controller
{
    private function pdo(): PDO
    {
        return DB::connection()->getPdo();
    }

    private function layananConfig(): array
    {
        return [
            'antar-kota' => [
                'label' => 'Antar Kota', 'ikon' => '🚄', 'min' => 50000, 'kecepatan' => 85,
                'kereta' => ['Argo Bromo Anggrek', 'Argo Parahyangan', 'Taksaka', 'Gajayana', 'Turangga'],
                'kelas' => ['Ekonomi' => 450, 'Bisnis' => 650, 'Eksekutif' => 900],
                'stasiun' => [
                    'Jakarta Gambir' => ['km' => 0, 'lat' => -6.1767, 'lng' => 106.8306],
                    'Bandung' => ['km' => 150, 'lat' => -6.9126, 'lng' => 107.6024],
                    'Cirebon' => ['km' => 220, 'lat' => -6.7056, 'lng' => 108.5556],
                    'Purwokerto' => ['km' => 390, 'lat' => -7.4193, 'lng' => 109.2223],
                    'Semarang Tawang' => ['km' => 440, 'lat' => -6.9647, 'lng' => 110.4282],
                    'Yogyakarta' => ['km' => 510, 'lat' => -7.7892, 'lng' => 110.3635],
                    'Solo Balapan' => ['km' => 560, 'lat' => -7.5567, 'lng' => 110.8214],
                    'Madiun' => ['km' => 690, 'lat' => -7.6194, 'lng' => 111.5244],
                    'Surabaya Gubeng' => ['km' => 790, 'lat' => -7.2655, 'lng' => 112.7520],
                    'Surabaya Pasar Turi' => ['km' => 800, 'lat' => -7.2484, 'lng' => 112.7311],
                    'Malang' => ['km' => 880, 'lat' => -7.9776, 'lng' => 112.6370],
                    'Banyuwangi Baru' => ['km' => 1000, 'lat' => -8.1419, 'lng' => 114.3986],
                ],
            ],
            'lokal' => [
                'label' => 'Lokal', 'ikon' => '🚆', 'min' => 12000, 'kecepatan' => 55,
                'kereta' => ['KA Penataran', 'KA Dhoho', 'KA Tumapel', 'KA Pandanwangi', 'KA Jenggala'],
                'kelas' => ['Ekonomi Lokal' => 200, 'Ekonomi AC' => 280],
                'stasiun' => [
                    'Surabaya Gubeng' => ['km' => 0, 'lat' => -7.2655, 'lng' => 112.7520],
                    'Sidoarjo' => ['km' => 25, 'lat' => -7.4478, 'lng' => 112.7183],
                    'Mojokerto' => ['km' => 55, 'lat' => -7.4722, 'lng' => 112.4336],
                    'Jombang' => ['km' => 78, 'lat' => -7.5558, 'lng' => 112.2336],
                    'Kertosono' => ['km' => 96, 'lat' => -7.5919, 'lng' => 112.1003],
                    'Kediri' => ['km' => 124, 'lat' => -7.8174, 'lng' => 112.0155],
                    'Tulungagung' => ['km' => 155, 'lat' => -8.0631, 'lng' => 111.9022],
                    'Blitar' => ['km' => 185, 'lat' => -8.1006, 'lng' => 112.1636],
                    'Malang' => ['km' => 250, 'lat' => -7.9776, 'lng' => 112.6370],
                    'Pasuruan' => ['km' => 305, 'lat' => -7.6414, 'lng' => 112.9064],
                    'Probolinggo' => ['km' => 345, 'lat' => -7.7447, 'lng' => 113.2156],
                    'Jember' => ['km' => 440, 'lat' => -8.1653, 'lng' => 113.7025],
                ],
            ],
            'komuter' => [
                'label' => 'Komuter', 'ikon' => '🚈', 'min' => 5000, 'kecepatan' => 48,
                'kereta' => ['KRL Commuter Bogor', 'KRL Commuter Cikarang', 'KRL Commuter Serpong', 'KRL Commuter Tangerang'],
                'kelas' => ['Komuter Reguler' => 180],
                'stasiun' => [
                    'Jakarta Kota' => ['km' => 0, 'lat' => -6.1376, 'lng' => 106.8147],
                    'Manggarai' => ['km' => 10, 'lat' => -6.2099, 'lng' => 106.8502],
                    'Tanah Abang' => ['km' => 13, 'lat' => -6.1858, 'lng' => 106.8108],
                    'Sudirman' => ['km' => 14, 'lat' => -6.2024, 'lng' => 106.8235],
                    'Tangerang' => ['km' => 27, 'lat' => -6.1767, 'lng' => 106.6328],
                    'Bekasi' => ['km' => 28, 'lat' => -6.2361, 'lng' => 106.9994],
                    'Depok' => ['km' => 32, 'lat' => -6.4049, 'lng' => 106.8172],
                    'Serpong' => ['km' => 34, 'lat' => -6.3204, 'lng' => 106.6656],
                    'Cikarang' => ['km' => 44, 'lat' => -6.2553, 'lng' => 107.1453],
                    'Bogor' => ['km' => 55, 'lat' => -6.5950, 'lng' => 106.7905],
                ],
            ],
            'lrt' => [
                'label' => 'LRT', 'ikon' => '🚝', 'min' => 10000, 'kecepatan' => 60,
                'kereta' => ['LRT Jabodebek Lin Cibubur', 'LRT Jabodebek Lin Bekasi', 'LRT Jakarta'],
                'kelas' => ['LRT Reguler' => 500],
                'stasiun' => [
                    'Dukuh Atas' => ['km' => 0, 'lat' => -6.2008, 'lng' => 106.8228],
                    'Setiabudi' => ['km' => 2, 'lat' => -6.2091, 'lng' => 106.8295],
                    'Rasuna Said' => ['km' => 4, 'lat' => -6.2215, 'lng' => 106.8323],
                    'Kuningan' => ['km' => 5, 'lat' => -6.2286, 'lng' => 106.8331],
                    'Pancoran' => ['km' => 8, 'lat' => -6.2432, 'lng' => 106.8425],
                    'Cikoko' => ['km' => 10, 'lat' => -6.2434, 'lng' => 106.8562],
                    'Cawang' => ['km' => 12, 'lat' => -6.2461, 'lng' => 106.8732],
                    'TMII' => ['km' => 17, 'lat' => -6.2928, 'lng' => 106.8891],
                    'Kampung Rambutan' => ['km' => 20, 'lat' => -6.3095, 'lng' => 106.8825],
                    'Bekasi Barat' => ['km' => 24, 'lat' => -6.2533, 'lng' => 106.9905],
                    'Harjamukti' => ['km' => 25, 'lat' => -6.3736, 'lng' => 106.8961],
                    'Jatimulya' => ['km' => 28, 'lat' => -6.2618, 'lng' => 107.0185],
                ],
            ],
        ];
    }

    public function kereta(Request $request)
    {
        $pdo = $this->pdo();
        $LAYANAN = $this->layananConfig();

        if ($request->has('cek_kursi')) {
            $a = trim((string) $request->query('asal', ''));
            $t = trim((string) $request->query('tujuan', ''));
            $tgl = trim((string) $request->query('tanggal', date('Y-m-d')));
            $terisi = [];
            try {
                $q = $pdo->prepare("SELECT penumpang FROM pemesanan WHERE asal = ? AND tujuan = ? AND tanggal_berangkat = ? AND status IN ('menunggu','berhasil')");
                $q->execute([$a, $t, $tgl]);
                foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $json) {
                    $arr = json_decode($json ?? '[]', true) ?: [];
                    foreach ($arr as $p) {
                        if (!empty($p['kursi'])) {
                            $terisi[] = $p['kursi'];
                        }
                    }
                }
            } catch (PDOException $e) {
            }
            return response()->json(['terisi' => array_values(array_unique($terisi))]);
        }

        $jenis = (string) ($request->input('jenis') ?? $request->query('jenis') ?? 'antar-kota');
        if (!isset($LAYANAN[$jenis])) {
            $jenis = 'antar-kota';
        }
        $cfg = $LAYANAN[$jenis];
        $STASIUN = $cfg['stasiun'];
        $KELAS = $cfg['kelas'];
        $KERETA = $cfg['kereta'];

        $login = session()->has('user_id');
        $u = ['nama' => '', 'email' => '', 'no_hp' => '', 'created_at' => ''];
        if ($login) {
            $q = $pdo->prepare('SELECT nama, email, no_hp, created_at FROM users WHERE id = ?');
            $q->execute([session('user_id')]);
            $u = $q->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                return redirect('/logout');
            }
        }

        $nama = $u['nama'];
        $flash = session('flash');
        session()->forget(['flash', 'panel']);
        $old = [];

        if ($request->isMethod('post') && $request->input('aksi') === 'pesan') {
            if (!$login) {
                session(['draft' => $request->except('_token')]);
                return redirect('/login?perlu=1');
            }

            $old = $request->all();
            $asal = (string) $request->input('asal', '');
            $tujuan = (string) $request->input('tujuan', '');
            $tgl = (string) $request->input('tanggal', '');
            $kelas = (string) $request->input('kelas', '');
            $jml = (int) $request->input('jumlah', 0);
            $pNama = trim((string) $request->input('nama_pemesan', ''));
            $pHp = trim((string) $request->input('no_hp', ''));
            $pEmail = trim((string) $request->input('email', ''));
            $nm = (array) $request->input('p_nama', []);
            $nk = (array) $request->input('p_nik', []);
            $kr = (array) $request->input('p_kursi', []);
            $err = '';
            $daftar = [];
            $kode = '';

            $d = DateTime::createFromFormat('Y-m-d', $tgl);
            if (!isset($STASIUN[$asal]) || !isset($STASIUN[$tujuan])) {
                $err = 'Pilih stasiun asal dan stasiun tujuan sesuai layanan ' . $cfg['label'] . '.';
            } elseif ($asal === $tujuan) {
                $err = 'Stasiun asal dan tujuan tidak boleh sama.';
            } elseif (!$d || $d->format('Y-m-d') !== $tgl || $tgl < date('Y-m-d') || $tgl > date('Y-m-d', strtotime('+90 days'))) {
                $err = 'Tanggal berangkat tidak valid (paling lambat 90 hari ke depan).';
            } elseif (!isset($KELAS[$kelas])) {
                $err = 'Pilih kelas kereta.';
            } elseif ($jml < 1 || $jml > 4) {
                $err = 'Jumlah penumpang 1 sampai 4 orang.';
            } elseif ($pNama === '') {
                $err = 'Nama pemesan wajib diisi.';
            } elseif (!preg_match('/^08\d{8,12}$/', $pHp)) {
                $err = 'No. HP harus diawali 08 (10-14 digit).';
            } elseif (!filter_var($pEmail, FILTER_VALIDATE_EMAIL)) {
                $err = 'Format email belum benar.';
            } else {
                $pakaiKursi = [];
                for ($i = 0; $i < $jml; $i++) {
                    $n = trim((string) ($nm[$i] ?? ''));
                    $k = trim((string) ($nk[$i] ?? ''));
                    $s = strtoupper(trim((string) ($kr[$i] ?? '')));
                    if ($n === '') { $err = 'Nama penumpang ' . ($i + 1) . ' wajib diisi.'; break; }
                    if (!preg_match('/^\d{16}$/', $k)) { $err = 'NIK penumpang ' . ($i + 1) . ' harus 16 digit angka.'; break; }
                    if (!preg_match('/^G[1-3]-[1-8][A-D]$/', $s)) { $err = 'Pilih kursi untuk penumpang ' . ($i + 1) . '.'; break; }
                    if (isset($pakaiKursi[$s])) { $err = "Kursi $s tidak boleh dipilih ganda."; break; }
                    $pakaiKursi[$s] = true;
                    $daftar[] = ['nama' => $n, 'nik' => $k, 'kursi' => $s];
                }
            }

            if ($err === '') {
                $km = abs($cfg['stasiun'][$tujuan]['km'] - $cfg['stasiun'][$asal]['km']);
                $per = max($cfg['min'], (int) (round($km * $cfg['kelas'][$kelas] / 1000) * 1000));
                $total = $per * $jml;

                $kodePromo = strtoupper(trim((string) $request->input('kode_promo', '')));
                $diskon = 0;
                if ($kodePromo !== '') {
                    $aturanPromo = [
                        'DISKONNATARU20' => ['persen' => 20, 'maks' => 100000, 'min' => 0],
                        'NIGHTTRAIN20'   => ['persen' => 20, 'maks' => 80000,  'min' => 0],
                        'WEEKDAY15'      => ['persen' => 15, 'maks' => 75000,  'min' => 0],
                        'HALOARRIVO'     => ['potongan' => 30000, 'min' => 150000],
                    ];
                    if (isset($aturanPromo[$kodePromo])) {
                        $at = $aturanPromo[$kodePromo];
                        if ($total >= ($at['min'] ?? 0)) {
                            if (isset($at['persen'])) {
                                $diskon = min((int) ($at['maks'] ?? $total), (int) round($total * $at['persen'] / 100));
                            } else {
                                $diskon = (int) ($at['potongan'] ?? 0);
                            }
                        } else {
                            $err = 'Kode promo ' . $kodePromo . ' minimal transaksi ' . DompetService::fmtRp((int) $at['min']) . '.';
                        }
                    } else {
                        $err = 'Kode promo "' . $kodePromo . '" tidak valid atau tidak mendukung potongan langsung.';
                    }
                }
            }

            if ($err === '') {
                $total = max(10000, $total - $diskon);
                $kode = 'ARV' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
                try {
                    $pdo->prepare("INSERT INTO pemesanan (user_id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total, status, nama_pemesan, no_hp, email, penumpang)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?, ?, ?, ?)")
                        ->execute([session('user_id'), $kode, $asal, $tujuan, $kelas, $jml, $tgl, $total, $pNama, $pHp, $pEmail, json_encode($daftar, JSON_UNESCAPED_UNICODE)]);
                    return redirect('/bayar?kode=' . urlencode($kode) . '&auto=1');
                } catch (PDOException $e) {
                    $err = 'Pemesanan gagal disimpan. Pastikan tabel pemesanan sudah diperbarui.';
                }
            }
            $flash = ['error', $err];
        } elseif ($login && session()->has('draft')) {
            $old = session('draft');
            if (!empty($old['jenis']) && isset($LAYANAN[$old['jenis']])) {
                $jenis = $old['jenis'];
                $cfg = $LAYANAN[$jenis];
                $STASIUN = $cfg['stasiun'];
                $KELAS = $cfg['kelas'];
                $KERETA = $cfg['kereta'];
            }
            $flash = ['sukses', 'Kamu sudah masuk. Periksa pesananmu, lalu tekan Lanjut ke Pembayaran.'];
            session()->forget('draft');
        }

        $promoKlaim = [];
        $allPromo = PromoDataService::all()['promo'];
        $kodeAktif = [
            'DISKONNATARU20' => 'Diskon 20% (maks Rp100.000)',
            'NIGHTTRAIN20'   => 'Diskon 20% (maks Rp80.000)',
            'WEEKDAY15'      => 'Diskon 15% (maks Rp75.000)',
            'HALOARRIVO'     => 'Potongan Rp30.000 (min Rp150.000)',
        ];
        if ($login) {
            try {
                $qp = $pdo->prepare('SELECT promo FROM klaim_promo WHERE user_id = ?');
                $qp->execute([session('user_id')]);
                foreach ($qp->fetchAll(PDO::FETCH_COLUMN) as $slug) {
                    $kd = $allPromo[$slug]['kode'] ?? '';
                    if ($kd !== '' && isset($kodeAktif[$kd])) {
                        $promoKlaim[$kd] = $allPromo[$slug]['judul'] . ' (' . $kodeAktif[$kd] . ')';
                    }
                }
            } catch (PDOException $e) {
            }
        }

        return view('user.kereta', compact('LAYANAN', 'jenis', 'cfg', 'STASIUN', 'KELAS', 'KERETA', 'login', 'u', 'nama', 'flash', 'old', 'promoKlaim', 'kodeAktif'));
    }

    public function tiket(Request $request)
    {
        $pdo = $this->pdo();
        $login = session()->has('user_id');
        $u = ['nama' => '', 'email' => '', 'no_hp' => '', 'created_at' => ''];
        if ($login) {
            $q = $pdo->prepare('SELECT nama, email, no_hp, created_at FROM users WHERE id = ?');
            $q->execute([session('user_id')]);
            $u = $q->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                return redirect('/logout');
            }
        }
        $nama = $u['nama'];
        $flash = session('flash');
        session()->forget(['flash', 'panel']);

        if ($login && $request->isMethod('post') && $request->input('aksi') === 'batal') {
            try {
                $idP = (int) $request->input('id', 0);
                $st = $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'berhasil' AND status_acc = 'menunggu' AND status_perjalanan = 'belum_naik' AND tanggal_berangkat >= CURDATE()");
                $st->execute([$idP, session('user_id')]);
                if ($st->rowCount() === 1) {
                    DompetService::poinCabutPemesanan($pdo, $idP, (int) session('user_id'));
                }
                session(['flash' => $st->rowCount() === 1
                    ? ['sukses', 'Pemesanan berhasil dibatalkan.']
                    : ['error', 'Tiket tidak bisa dibatalkan karena sudah diverifikasi petugas.'],
                ]);
            } catch (PDOException $e) {
                session(['flash' => ['error', 'Gagal membatalkan pemesanan.']]);
            }
            return redirect('/tiket');
        }

        $tab = (string) $request->query('tab', 'proses');
        if (!in_array($tab, ['proses', 'berhasil', 'dibatalkan'], true)) {
            $tab = 'proses';
        }

        $menunggu = [];
        $proses = [];
        $berhasil = [];
        $dibatalkan = [];
        if ($login) {
            try {
                MidtransService::sinkron($pdo, (int) session('user_id'));
                $q = $pdo->prepare("SELECT * FROM pemesanan WHERE user_id = ? AND (tanggal_berangkat >= CURDATE() OR status IN ('dibatalkan', 'kedaluwarsa') OR status_acc = 'ditolak') ORDER BY id DESC LIMIT 50");
                $q->execute([session('user_id')]);
                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if ($r['status'] === 'dibatalkan' || $r['status'] === 'kedaluwarsa' || ($r['status_acc'] ?? '') === 'ditolak') {
                        $dibatalkan[] = $r;
                    } elseif ($r['status'] === 'menunggu') {
                        $menunggu[] = $r;
                    } elseif ($r['status'] === 'berhasil' && ($r['status_acc'] ?? 'menunggu') === 'acc') {
                        $berhasil[] = $r;
                    } elseif ($r['status'] === 'berhasil') {
                        $proses[] = $r;
                    }
                }
            } catch (PDOException $e) {
            }
        }

        return view('user.tiket', compact('login', 'nama', 'flash', 'tab', 'menunggu', 'proses', 'berhasil', 'dibatalkan'));
    }

    public function etiket(Request $request)
    {
        $pdo = $this->pdo();
        $q = $pdo->prepare("SELECT * FROM pemesanan WHERE kode = ? AND user_id = ? AND status = 'berhasil'");
        $q->execute([trim((string) $request->query('kode', '')), (int) session('user_id')]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return redirect('/tiket');
        }

        $penumpang = array_map(
            fn ($p) => $p['nama'] . (!empty($p['kursi']) ? ' (Kursi ' . $p['kursi'] . ')' : ''),
            json_decode($row['penumpang'] ?? '[]', true) ?: []
        );
        $data = [
            'kode' => $row['kode'],
            'asal' => $row['asal'],
            'tujuan' => $row['tujuan'],
            'tanggal' => date('d M Y', strtotime($row['tanggal_berangkat'])),
            'kelas' => $row['kelas'] ?? 'Antar Kota',
            'total' => 'Rp' . number_format((int) $row['total'], 0, ',', '.'),
            'metode' => strtoupper(str_replace('_', ' ', $row['metode'] ?? '-')),
            'penumpang' => $penumpang,
            'status' => $row['status_perjalanan'] ?? 'belum_naik',
        ];

        $flash = session('flash');
        session()->forget('flash');

        return view('user.etiket', compact('data', 'flash'));
    }

    public function bayar(Request $request)
    {
        $pdo = $this->pdo();
        $uid = (int) session('user_id');
        $kode = trim((string) ($request->query('kode') ?? $request->input('kode') ?? ''));

        $q = $pdo->prepare('SELECT * FROM pemesanan WHERE kode = ? AND user_id = ?');
        $q->execute([$kode, $uid]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            session(['flash' => ['error', 'Pesanan tidak ditemukan.']]);
            return redirect('/tiket');
        }

        if ($request->isMethod('post') && $request->input('aksi') === 'batal' && $row['status'] === 'menunggu') {
            $d = MidtransService::cari($row);
            if ($d && MidtransService::terapkan($pdo, $row, $d) === 'berhasil') {
                session(['flash' => ['sukses', "Pesanan $kode sudah dibayar. Tiketmu sudah terbit."]]);
                return redirect('/tiket');
            }
            MidtransService::batalkan(MidtransService::orderId($row));
            $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'")->execute([$row['id']]);
            session(['flash' => ['sukses', "Pesanan $kode dibatalkan."]]);
            return redirect('/tiket');
        }

        if ($row['status'] === 'menunggu' && (!empty($row['snap_token']) || $row['percobaan'] > 0)) {
            $d = MidtransService::cari($row);
            if ($d) {
                $row['status'] = MidtransService::terapkan($pdo, $row, $d);
            }
        }
        if ($row['status'] === 'berhasil') {
            session(['flash' => ['sukses', "Pembayaran sudah diterima. Tiketmu sudah terbit. Kode: $kode"]]);
            return redirect('/tiket');
        }

        if ($request->isMethod('post') && $request->input('aksi') === 'saldo' && $row['status'] === 'menunggu') {
            $e = DompetService::bayarPakaiSaldo($pdo, $row);
            if ($e === '') {
                MidtransService::batalkan(MidtransService::orderId($row));
                session(['flash' => ['sukses', "Pembayaran pakai saldo ArrivoPay berhasil! Kode: $kode"]]);
                return redirect('/etiket?kode=' . urlencode($kode));
            }
            session(['flash' => ['error', $e]]);
            return redirect('/bayar?kode=' . urlencode($kode));
        }

        if ($request->isMethod('post') && $request->input('aksi') === 'ganti' && $row['status'] === 'menunggu') {
            if ((int) $row['percobaan'] >= 5) {
                session(['flash' => ['error', 'Sudah terlalu sering ganti metode. Selesaikan pembayaran atau batalkan pesanan.']]);
                return redirect('/bayar?kode=' . urlencode($row['kode']));
            }
            $lama = MidtransService::orderId($row);
            $pdo->prepare('UPDATE pemesanan SET percobaan = percobaan + 1, snap_token = NULL WHERE id = ? AND percobaan = ?')
                ->execute([$row['id'], $row['percobaan']]);
            MidtransService::batalkan($lama);
            return redirect('/bayar?kode=' . urlencode($row['kode']) . '&auto=1');
        }

        $token = '';
        $errBayar = '';
        if ($row['status'] === 'menunggu') {
            $token = (string) ($row['snap_token'] ?? '');
            if ($token === '') {
                [$t, $e] = MidtransService::buatToken($row);
                if ($t) {
                    $token = $t;
                    $pdo->prepare('UPDATE pemesanan SET snap_token = ? WHERE id = ?')->execute([$token, $row['id']]);
                } else {
                    $errBayar = $e;
                }
            }
        }

        [$saldo] = DompetService::dompetAmbil($pdo, $uid);
        $flash = session('flash');
        session()->forget(['flash', 'panel']);

        return view('user.bayar', compact('row', 'kode', 'token', 'errBayar', 'saldo', 'flash'));
    }

    public function bayarSelesai(Request $request)
    {
        $pdo = $this->pdo();
        $kode = trim((string) $request->query('kode', ''));
        $q = $pdo->prepare('SELECT * FROM pemesanan WHERE kode = ? AND user_id = ?');
        $q->execute([$kode, (int) session('user_id')]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return redirect('/tiket');
        }

        $trx = trim((string) $request->query('trx', ''));
        $d = $trx !== '' ? MidtransService::status($trx) : null;
        if (!MidtransService::milik($d, $row)) {
            $d = MidtransService::cari($row);
        }
        $ts = $d['transaction_status'] ?? '';
        if ($d) {
            $row['status'] = MidtransService::terapkan($pdo, $row, $d);
        }

        if ($row['status'] === 'berhasil') {
            session(['flash' => ['sukses', 'Pembayaran berhasil! Tiketmu sudah terbit. Kode: ' . $row['kode']]]);
            return redirect('/etiket?kode=' . urlencode($row['kode']));
        }
        if ($row['status'] === 'menunggu') {
            if ($ts === 'deny' || $ts === 'failure') {
                session(['flash' => ['error', 'Pembayaran ditolak. Coba lagi dengan metode lain.']]);
            } else {
                session(['flash' => ['sukses', 'Pesanan ' . $row['kode'] . ' menunggu pembayaran. Tiket terbit otomatis setelah pembayaran diterima.']]);
            }
            return redirect('/bayar?kode=' . urlencode($row['kode']));
        }
        session(['flash' => ['error', 'Pesanan ' . $row['kode'] . ' berstatus ' . $row['status'] . '.']]);
        return redirect('/tiket');
    }

    public function bayarStatus(Request $request)
    {
        $pdo = $this->pdo();
        $kode = trim((string) $request->query('kode', ''));
        $q = $pdo->prepare('SELECT * FROM pemesanan WHERE kode = ? AND user_id = ?');
        $q->execute([$kode, (int) session('user_id')]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return response()->json(['status' => 'tidak_ada']);
        }

        $status = $row['status'];
        if ($status === 'menunggu') {
            $d = MidtransService::cari($row);
            if ($d) {
                $status = MidtransService::terapkan($pdo, $row, $d);
            }
        }
        return response()->json(['status' => $status]);
    }
}
